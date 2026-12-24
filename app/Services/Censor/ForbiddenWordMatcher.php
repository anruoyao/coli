<?php

declare(strict_types=1);

namespace App\Services\Censor;

use InvalidArgumentException;
use Normalizer;

/**
 * Compiled, byte-oriented Aho–Corasick matcher for UTF-8 rule words.
 *
 * Build one instance per immutable rule snapshot and reuse it for many texts.
 * Rules and texts use locale-independent Unicode case-folding with NFC so
 * canonically equivalent UTF-8 sequences cannot bypass a literal rule.
 */
final class ForbiddenWordMatcher
{
    private const SNAPSHOT_FORMAT_VERSION = 1;

    private const NORMALIZATION_VERSION = 'nfc-mb-case-fold-utf8-v3';

    /** @var array<int, int> Transition map keyed by (state << 8) | byte. */
    private readonly array $transitions;

    /** @var list<int> Failure state for each trie state. */
    private readonly array $failures;

    /** @var list<int> Nearest terminal suffix state, or 0 when absent. */
    private readonly array $outputLinks;

    /** @var array<int, list<int|string>> Rule IDs ending at each terminal state. */
    private readonly array $outputs;

    /**
     * @param list<array{id: int|string, word: string}> $rules
     */
    private function __construct(array $transitions, array $failures, array $outputLinks, array $outputs)
    {
        $this->transitions = $transitions;
        $this->failures = $failures;
        $this->outputLinks = $outputLinks;
        $this->outputs = $outputs;
    }

    /**
     * Compile a reusable matcher from an immutable rule snapshot.
     *
     * @param list<array{id: int|string, word: string}> $rules
     */
    public static function fromRules(array $rules): self
    {
        $transitions = [];
        $failures = [0];
        $outputLinks = [0];
        $outputs = [];

        // Temporary compact adjacency lists are used only while building failure links.
        $firstChild = [-1];
        $edgeBytes = [];
        $edgeTargets = [];
        $edgeNext = [];

        foreach ($rules as $rule) {
            if (! is_array($rule) || ! array_key_exists('id', $rule) || ! array_key_exists('word', $rule)) {
                throw new InvalidArgumentException('Each forbidden-word rule must contain an id and a word.');
            }

            if (! is_int($rule['id']) && ! is_string($rule['id'])) {
                throw new InvalidArgumentException('Forbidden-word rule IDs must be integers or strings.');
            }

            if (is_string($rule['id']) && ! mb_check_encoding($rule['id'], 'UTF-8')) {
                throw new InvalidArgumentException('Forbidden-word rule IDs must be valid UTF-8 strings.');
            }

            if (! is_string($rule['word'])) {
                throw new InvalidArgumentException('Forbidden-word rule words must be strings.');
            }

            $word = trim($rule['word']);
            if ($word === '') {
                continue;
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $word) === 1) {
                throw new InvalidArgumentException('Forbidden-word rules cannot contain control characters.');
            }

            $word = self::normalize($word);
            if ($word === '') {
                continue;
            }

            $state = 0;
            $length = strlen($word);
            for ($offset = 0; $offset < $length; $offset++) {
                $byte = ord($word[$offset]);
                $transitionKey = ($state << 8) | $byte;

                if (! isset($transitions[$transitionKey])) {
                    $nextState = count($failures);
                    $transitions[$transitionKey] = $nextState;
                    $failures[] = 0;
                    $outputLinks[] = 0;
                    $firstChild[] = -1;

                    $edgeIndex = count($edgeBytes);
                    $edgeBytes[] = $byte;
                    $edgeTargets[] = $nextState;
                    $edgeNext[] = $firstChild[$state];
                    $firstChild[$state] = $edgeIndex;
                }

                $state = $transitions[$transitionKey];
            }

            $outputs[$state] ??= [];
            $outputs[$state][] = $rule['id'];
        }

        // Breadth-first construction ensures each failure target was already processed.
        $queue = [];
        for ($edge = $firstChild[0]; $edge !== -1; $edge = $edgeNext[$edge]) {
            $queue[] = $edgeTargets[$edge];
        }

        $queueHead = 0;
        $queueLength = count($queue);
        while ($queueHead < $queueLength) {
            $state = $queue[$queueHead++];

            for ($edge = $firstChild[$state]; $edge !== -1; $edge = $edgeNext[$edge]) {
                $byte = $edgeBytes[$edge];
                $child = $edgeTargets[$edge];
                $fallback = $failures[$state];
                $transitionKey = ($fallback << 8) | $byte;

                while ($fallback !== 0 && ! isset($transitions[$transitionKey])) {
                    $fallback = $failures[$fallback];
                    $transitionKey = ($fallback << 8) | $byte;
                }

                $failureState = $transitions[$transitionKey] ?? 0;
                if ($failureState === $child) {
                    $failureState = 0;
                }

                $failures[$child] = $failureState;
                $outputLinks[$child] = isset($outputs[$failureState])
                    ? $failureState
                    : ($outputLinks[$failureState] ?? 0);

                $queue[] = $child;
                $queueLength++;
            }
        }

        return new self($transitions, $failures, $outputLinks, $outputs);
    }

    public function match(string $text): ForbiddenWordMatchResult
    {
        $text = $this->normalize($text);
        if ($text === '' || $this->outputs === []) {
            return new ForbiddenWordMatchResult([]);
        }

        $state = 0;
        $matchedIds = [];
        $seenIds = [];
        $length = strlen($text);

        for ($offset = 0; $offset < $length; $offset++) {
            $byte = ord($text[$offset]);
            $transitionKey = ($state << 8) | $byte;

            while ($state !== 0 && ! isset($this->transitions[$transitionKey])) {
                $state = $this->failures[$state];
                $transitionKey = ($state << 8) | $byte;
            }

            $state = $this->transitions[$transitionKey] ?? 0;

            for ($outputState = $state; $outputState !== 0; $outputState = $this->outputLinks[$outputState]) {
                foreach ($this->outputs[$outputState] ?? [] as $ruleId) {
                    $idKey = is_int($ruleId) ? 'i:'.$ruleId : 's:'.$ruleId;
                    if (isset($seenIds[$idKey])) {
                        continue;
                    }

                    $seenIds[$idKey] = true;
                    $matchedIds[] = $ruleId;
                }
            }
        }

        return new ForbiddenWordMatchResult($matchedIds);
    }

    /**
     * Export a deterministic JSON-safe representation of the compiled automaton.
     *
     * The transition map is represented as parallel packed lists because JSON
     * object keys are strings and sparse numeric PHP keys are not portable.
     *
     * @return array{
     *     format_version: int,
     *     normalization: string,
     *     transition_keys: list<int>,
     *     transition_targets: list<int>,
     *     failures: list<int>,
     *     output_links: list<int>,
     *     output_states: list<int>,
     *     output_rule_ids: list<list<int|string>>
     * }
     */
    public function toSnapshot(): array
    {
        $transitionKeys = array_keys($this->transitions);
        sort($transitionKeys, SORT_NUMERIC);

        $transitionTargets = [];
        foreach ($transitionKeys as $key) {
            $transitionTargets[] = $this->transitions[$key];
        }

        $outputStates = array_keys($this->outputs);
        sort($outputStates, SORT_NUMERIC);

        $outputRuleIds = [];
        foreach ($outputStates as $state) {
            $outputRuleIds[] = $this->outputs[$state];
        }

        return [
            'format_version' => self::SNAPSHOT_FORMAT_VERSION,
            'normalization' => self::NORMALIZATION_VERSION,
            'transition_keys' => $transitionKeys,
            'transition_targets' => $transitionTargets,
            'failures' => $this->failures,
            'output_links' => $this->outputLinks,
            'output_states' => $outputStates,
            'output_rule_ids' => $outputRuleIds,
        ];
    }

    /**
     * Restore a previously compiled snapshot without rebuilding the trie.
     *
     * @param array<string, mixed> $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        if (($snapshot['format_version'] ?? null) !== self::SNAPSHOT_FORMAT_VERSION
            || ($snapshot['normalization'] ?? null) !== self::NORMALIZATION_VERSION) {
            self::throwInvalidSnapshot();
        }

        $transitionKeys = $snapshot['transition_keys'] ?? null;
        $transitionTargets = $snapshot['transition_targets'] ?? null;
        $failures = $snapshot['failures'] ?? null;
        $outputLinks = $snapshot['output_links'] ?? null;
        $outputStates = $snapshot['output_states'] ?? null;
        $outputRuleIds = $snapshot['output_rule_ids'] ?? null;

        foreach ([$transitionKeys, $transitionTargets, $failures, $outputLinks, $outputStates, $outputRuleIds] as $list) {
            if (! is_array($list) || ! array_is_list($list)) {
                self::throwInvalidSnapshot();
            }
        }

        $stateCount = count($failures);
        if ($stateCount === 0
            || count($failures) !== count($outputLinks)
            || count($transitionKeys) !== count($transitionTargets)
            || count($outputStates) !== count($outputRuleIds)
            || $failures[0] !== 0
            || $outputLinks[0] !== 0) {
            self::throwInvalidSnapshot();
        }

        $transitions = [];
        foreach ($transitionKeys as $index => $key) {
            $target = $transitionTargets[$index];
            if (! is_int($key) || $key < 0
                || ! is_int($target) || $target <= 0 || $target >= $stateCount
                || ($key >> 8) >= $stateCount
                || array_key_exists($key, $transitions)) {
                self::throwInvalidSnapshot();
            }

            $transitions[$key] = $target;
        }

        foreach ($failures as $state => $failureState) {
            if (! is_int($failureState) || $failureState < 0 || $failureState >= $stateCount
                || ($state === 0 ? $failureState !== 0 : $failureState === $state)) {
                self::throwInvalidSnapshot();
            }
        }

        $outputs = [];
        foreach ($outputStates as $index => $state) {
            $ruleIds = $outputRuleIds[$index];
            if (! is_int($state) || $state <= 0 || $state >= $stateCount
                || array_key_exists($state, $outputs)
                || ! is_array($ruleIds) || ! array_is_list($ruleIds) || $ruleIds === []) {
                self::throwInvalidSnapshot();
            }

            foreach ($ruleIds as $ruleId) {
                if (! is_int($ruleId) && ! is_string($ruleId)) {
                    self::throwInvalidSnapshot();
                }
                if (is_string($ruleId) && ! mb_check_encoding($ruleId, 'UTF-8')) {
                    self::throwInvalidSnapshot();
                }
            }

            $outputs[$state] = $ruleIds;
        }

        foreach ($outputLinks as $outputLink) {
            if (! is_int($outputLink) || $outputLink < 0 || $outputLink >= $stateCount
                || ($outputLink !== 0 && ! array_key_exists($outputLink, $outputs))) {
                self::throwInvalidSnapshot();
            }
        }

        self::assertAcyclicLinks($failures);
        self::assertAcyclicLinks($outputLinks);

        return new self($transitions, $failures, $outputLinks, $outputs);
    }

    private static function normalize(string $value): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            throw new InvalidArgumentException('Forbidden-word matching requires valid UTF-8 input.');
        }

        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = Normalizer::normalize($value, Normalizer::FORM_C);
        if (! is_string($value)) {
            throw new InvalidArgumentException('Forbidden-word matching could not normalize UTF-8 input.');
        }

        $value = mb_convert_case($value, MB_CASE_FOLD, 'UTF-8');
        $normalized = Normalizer::normalize($value, Normalizer::FORM_C);
        if (! is_string($normalized)) {
            throw new InvalidArgumentException('Forbidden-word matching could not normalize UTF-8 input.');
        }

        return $normalized;
    }

    /** @param list<int> $links */
    private static function assertAcyclicLinks(array $links): void
    {
        $complete = [0 => true];
        $stateCount = count($links);

        for ($origin = 1; $origin < $stateCount; $origin++) {
            $path = [];
            $state = $origin;

            while ($state !== 0 && ! isset($complete[$state])) {
                if (isset($path[$state])) {
                    self::throwInvalidSnapshot();
                }

                $path[$state] = true;
                $state = $links[$state];
            }

            foreach ($path as $visitedState => $_) {
                $complete[$visitedState] = true;
            }
        }
    }

    private static function throwInvalidSnapshot(): never
    {
        throw new InvalidArgumentException('Invalid forbidden-word matcher snapshot.');
    }
}
