<?php

declare(strict_types=1);

namespace App\Services\Censor;

use UnexpectedValueException;

/**
 * Read-only Aho–Corasick automaton. The store verifies the digest before parsing.
 * Wire format (little-endian): header, NUL-terminated normalization version,
 * one 12-byte record per BFS state, one incoming label byte per non-root state,
 * then output groups. Each state stores (first child << 9) | child count, its
 * failure state ID, and an absolute output group offset (0 for none).
 * A group stores its suffix group offset and payload length (u32 each), then
 * typed IDs: tag 0 + signed i64, or tag 1 + u32 length + UTF-8 bytes.
 */
final readonly class PackedForbiddenWordMatcher
{
    public const MAX_ARTIFACT_BYTES = 32 * 1024 * 1024;

    private const MAGIC = "FWAC\0\r\n\x1A";

    private const FORMAT_VERSION = 1;

    private const HEADER_BYTES = 28;

    private const STATE_BYTES = 12;

    private const STATE_FORMAT = 'Vchildren/Vfailure/Voutput';

    private const OUTPUT_FIELD = 8;

    private const COUNT_BITS = 9;

    private const COUNT_MASK = (1 << self::COUNT_BITS) - 1;

    private const GROUP_HEADER_BYTES = 8;

    private const MAX_STATES = 1_000_000;

    private const MAX_RULE_IDS = 262_144;

    private const MEMO_LIMIT = 4096;

    /** @param array<int|string, int> $rootEdges */
    private function __construct(
        private string $artifact,
        private int $length,
        private int $states,
        private int $stateOffset,
        private int $labelBase,
        private int $outputBase,
        private array $rootEdges,
    ) {}

    /** @param array<string, mixed> $snapshot Snapshot from ForbiddenWordMatcher::toSnapshot(). */
    public static function compile(array $snapshot, int $ruleVersion): string
    {
        if (PHP_INT_SIZE !== 8 || $ruleVersion < 0
            || ($snapshot['format_version'] ?? null) !== ForbiddenWordMatcher::SNAPSHOT_FORMAT_VERSION
            || ($snapshot['normalization'] ?? null) !== ForbiddenWordMatcher::NORMALIZATION_VERSION) {
            self::invalidArtifact();
        }

        $keys = $snapshot['transition_keys'] ?? null;
        $targets = $snapshot['transition_targets'] ?? null;
        $failures = $snapshot['failures'] ?? null;
        $outputLinks = $snapshot['output_links'] ?? null;
        $outputStates = $snapshot['output_states'] ?? null;
        $outputIds = $snapshot['output_rule_ids'] ?? null;
        foreach ([$keys, $targets, $failures, $outputLinks, $outputStates, $outputIds] as $list) {
            if (! is_array($list) || ! array_is_list($list)) {
                self::invalidArtifact();
            }
        }

        $states = count($failures);
        $edges = count($keys);
        if ($states < 1 || $states > self::MAX_STATES || $failures[0] !== 0
            || count($outputLinks) !== $states || $outputLinks[0] !== 0
            || $edges !== $states - 1 || count($targets) !== $edges
            || count($outputStates) >= $states || count($outputStates) !== count($outputIds)) {
            self::invalidArtifact();
        }

        // Snapshot transition keys arrive sorted by source state and byte.
        $edgeStarts = [0];
        $previousKey = -1;
        foreach ($keys as $index => $key) {
            if (! is_int($key) || $key <= $previousKey || ($source = $key >> 8) >= $states) {
                self::invalidArtifact();
            }
            while (count($edgeStarts) <= $source) {
                $edgeStarts[] = $index;
            }
            $previousKey = $key;
        }
        while (count($edgeStarts) <= $states) {
            $edgeStarts[] = $edges;
        }

        $terminalIds = [];
        $previousState = $totalIds = 0;
        foreach ($outputStates as $index => $state) {
            $ids = $outputIds[$index];
            if (! is_int($state) || $state <= $previousState || $state >= $states
                || ! is_array($ids) || ! array_is_list($ids) || $ids === []
                || ($totalIds += count($ids)) > self::MAX_RULE_IDS) {
                self::invalidArtifact();
            }
            $terminalIds[$state] = $ids;
            $previousState = $state;
        }

        $normalization = ForbiddenWordMatcher::NORMALIZATION_VERSION."\0";
        $outputBase = self::HEADER_BYTES + strlen($normalization) + $states * self::STATE_BYTES + $edges;
        $records = $labels = $outputs = '';
        $queue = [0];
        $newIds = array_fill(0, $states, -1);
        $newIds[0] = 0;
        $depthStart = 0;
        $nextDepthStart = 1;

        for ($state = 0; $state < count($queue); $state++) {
            if ($state === $nextDepthStart) {
                $depthStart = $nextDepthStart;
                $nextDepthStart = count($queue);
            }
            $source = $queue[$state];
            $firstChild = count($queue);
            $edgeEnd = $edgeStarts[$source + 1];
            $childCount = $edgeEnd - $edgeStarts[$source];
            for ($edge = $edgeStarts[$source]; $edge < $edgeEnd; $edge++) {
                $child = $targets[$edge];
                if (! is_int($child) || $child < 1 || $child >= $states || $newIds[$child] !== -1) {
                    self::invalidArtifact();
                }
                $newIds[$child] = count($queue);
                $queue[] = $child;
                $labels .= chr($keys[$edge] & 0xFF);
            }

            $failure = $failures[$source];
            if (! is_int($failure) || ! isset($newIds[$failure]) || $newIds[$failure] < 0
                || ($state !== 0 && $newIds[$failure] >= $depthStart)) {
                self::invalidArtifact();
            }
            if ($outputLinks[$source] !== (isset($terminalIds[$failure]) ? $failure : $outputLinks[$failure])) {
                self::invalidArtifact();
            }
            $failure = $newIds[$failure];
            // A nonterminal shares its failure state's output head. A terminal
            // prepends only its own rule IDs to that same chain.
            $head = $failure === 0 ? 0 : unpack('V', $records, $failure * self::STATE_BYTES + self::OUTPUT_FIELD)[1];
            if (isset($terminalIds[$source])) {
                $groupOffset = $outputBase + strlen($outputs);
                $payload = self::encodeIds($terminalIds[$source], self::MAX_ARTIFACT_BYTES - $groupOffset - self::GROUP_HEADER_BYTES);
                $outputs .= pack('VV', $head, strlen($payload)).$payload;
                $head = $groupOffset;
            } elseif ($state !== 0 && $childCount === 0) {
                self::invalidArtifact();
            }

            $records .= pack('VVV', ($firstChild << self::COUNT_BITS) | $childCount, $failure, $head);
        }

        if (count($queue) !== $states) {
            self::invalidArtifact();
        }

        return pack('a8VPVV', self::MAGIC, self::FORMAT_VERSION, $ruleVersion, $states, strlen($outputs))
            .$normalization.$records.$labels.$outputs;
    }

    /** Open bytes already digest-checked by the store without scanning all states. */
    public static function fromArtifact(string $artifact, int $expectedRuleVersion): self
    {
        $length = strlen($artifact);
        $normalization = ForbiddenWordMatcher::NORMALIZATION_VERSION."\0";
        $stateOffset = self::HEADER_BYTES + strlen($normalization);
        if (PHP_INT_SIZE !== 8 || $expectedRuleVersion < 0
            || $length < $stateOffset + self::STATE_BYTES || $length > self::MAX_ARTIFACT_BYTES) {
            self::invalidArtifact();
        }

        $header = unpack('a8magic/Vformat/PruleVersion/Vstates/VoutputBytes', $artifact);
        $states = $header['states'];
        $outputBytes = $header['outputBytes'];
        if ($header['magic'] !== self::MAGIC || $header['format'] !== self::FORMAT_VERSION
            || $header['ruleVersion'] !== $expectedRuleVersion || $states < 1 || $states > self::MAX_STATES
            || ($states === 1 ? $outputBytes !== 0 : $outputBytes < self::GROUP_HEADER_BYTES + 5)
            || substr_compare($artifact, $normalization, self::HEADER_BYTES, strlen($normalization)) !== 0) {
            self::invalidArtifact();
        }

        // Incoming labels start at state 1, so index directly by adding a state ID.
        $labelBase = $stateOffset + $states * self::STATE_BYTES - 1;
        $outputBase = $labelBase + $states;
        if ($outputBase + $outputBytes !== $length) {
            self::invalidArtifact();
        }

        $root = unpack(self::STATE_FORMAT, $artifact, $stateOffset);
        $childCount = $root['children'] & self::COUNT_MASK;
        if (($root['children'] >> self::COUNT_BITS) !== 1 || $root['failure'] !== 0 || $root['output'] !== 0
            || $childCount >= $states || $childCount > 256 || ($states > 1 && $childCount === 0)) {
            self::invalidArtifact();
        }

        $labels = substr($artifact, $labelBase + 1, $childCount);
        if (count_chars($labels, 3) !== $labels) {
            self::invalidArtifact();
        }
        $rootEdges = [];
        for ($index = 0; $index < $childCount; $index++) {
            $rootEdges[$labels[$index]] = $index + 1;
        }

        return new self($artifact, $length, $states, $stateOffset, $labelBase, $outputBase, $rootEdges);
    }

    public function match(string $text): ForbiddenWordMatchResult
    {
        $text = ForbiddenWordMatcher::normalize($text);
        if ($text === '' || $this->rootEdges === []) {
            return new ForbiddenWordMatchResult([]);
        }

        $artifact = $this->artifact;
        $labelBase = $this->labelBase;
        $state = $totalIds = 0;
        $memo = $seenIntIds = $seenStringIds = $visitedGroups = $matchedIds = [];
        $length = strlen($text);
        for ($offset = 0; $offset < $length; $offset++) {
            $byte = $text[$offset];
            while ($state !== 0) {
                $firstChild = $row['children'] >> self::COUNT_BITS;
                $childCount = $row['children'] & self::COUNT_MASK;
                if ($childCount !== 0) {
                    $start = $labelBase + $firstChild;
                    $index = $childCount === 1
                        ? (int) ($artifact[$start] !== $byte)
                        : strcspn($artifact, $byte, $start, $childCount);
                    if ($index < $childCount) {
                        $state = $firstChild + $index;

                        break;
                    }
                }

                $state = $row['failure'];
                if ($state !== 0) {
                    $row = $this->stateAt($state, $memo);
                }
            }

            if ($state === 0) {
                $state = $this->rootEdges[$byte] ?? 0;
                if ($state === 0) {
                    continue;
                }
            }

            $row = $this->stateAt($state, $memo);
            // A visited group and all its suffixes have already contributed
            // their IDs; skipping the chain cannot hide or reorder new IDs.
            $head = $row['output'];
            while ($head !== 0 && ! isset($visitedGroups[$head])) {
                $visitedGroups[$head] = true;
                $head = $this->collectIds($head, $totalIds, $seenIntIds, $seenStringIds, $matchedIds);
            }
        }

        return new ForbiddenWordMatchResult($matchedIds);
    }

    /** @param list<int|string> $ids */
    private static function encodeIds(array $ids, int $remaining): string
    {
        $payload = '';
        foreach ($ids as $id) {
            if (is_int($id) && ($remaining -= 9) >= 0) {
                $payload .= pack('CP', 0, $id);
            } elseif (is_string($id) && ($remaining -= 5 + strlen($id)) >= 0 && mb_check_encoding($id, 'UTF-8')) {
                $payload .= pack('CV', 1, strlen($id)).$id;
            } else {
                self::invalidArtifact();
            }
        }

        return $payload;
    }

    /**
     * @param array<int, array{children: int, failure: int, output: int}> $memo
     * @return array{children: int, failure: int, output: int}
     */
    private function stateAt(int $state, array &$memo): array
    {
        if (isset($memo[$state])) {
            return $memo[$state];
        }

        $row = unpack(self::STATE_FORMAT, $this->artifact, $this->stateOffset + $state * self::STATE_BYTES);
        $firstChild = $row['children'] >> self::COUNT_BITS;
        $childCount = $row['children'] & self::COUNT_MASK;
        $head = $row['output'];
        if ($firstChild <= $state || $childCount > 256 || $firstChild + $childCount > $this->states
            || $row['failure'] >= $state || ($head === 0 && $childCount === 0)
            || ($head !== 0 && ($head < $this->outputBase || $head + self::GROUP_HEADER_BYTES >= $this->length))) {
            self::invalidArtifact();
        }

        if (count($memo) < self::MEMO_LIMIT) {
            $memo[$state] = $row;
        }

        return $row;
    }

    /**
     * @param array<int, true> $seenIntIds
     * @param array<int|string, true> $seenStringIds
     * @param list<int|string> $matchedIds
     */
    private function collectIds(
        int $head,
        int &$totalIds,
        array &$seenIntIds,
        array &$seenStringIds,
        array &$matchedIds,
    ): int {
        $artifact = $this->artifact;
        $group = unpack('Vsuffix/Vbytes', $artifact, $head);
        $suffix = $group['suffix'];
        $cursor = $head + self::GROUP_HEADER_BYTES;
        $end = $cursor + $group['bytes'];
        if ($group['bytes'] < 5 || $end > $this->length
            || ($suffix !== 0 && ($suffix < $this->outputBase || $suffix >= $head))) {
            self::invalidArtifact();
        }

        while ($cursor < $end) {
            if (++$totalIds > self::MAX_RULE_IDS) {
                self::invalidArtifact();
            }
            $type = $artifact[$cursor++];
            if ($type === "\0" && $cursor + 8 <= $end) {
                $id = unpack('P', $artifact, $cursor)[1];
                $cursor += 8;
                if (isset($seenIntIds[$id])) {
                    continue;
                }
                $seenIntIds[$id] = true;
            } elseif ($type === "\1" && $cursor + 4 <= $end) {
                $size = unpack('V', $artifact, $cursor)[1];
                $cursor += 4;
                if ($cursor + $size > $end) {
                    self::invalidArtifact();
                }
                $id = substr($artifact, $cursor, $size);
                if (! mb_check_encoding($id, 'UTF-8')) {
                    self::invalidArtifact();
                }
                $cursor += $size;
                // Keep numeric-string keys separate from integer IDs without
                // allocating a second copy of each string for its lookup key.
                if (isset($seenStringIds[$id])) {
                    continue;
                }
                $seenStringIds[$id] = true;
            } else {
                self::invalidArtifact();
            }

            $matchedIds[] = $id;
        }

        return $suffix;
    }

    private static function invalidArtifact(): never
    {
        throw new UnexpectedValueException('Invalid or unsupported forbidden-word matcher artifact.');
    }
}
