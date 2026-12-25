<?php

declare(strict_types=1);

namespace Tests\Unit\Censor;

use App\Services\Censor\ForbiddenWordMatcher;
use App\Services\Censor\PackedForbiddenWordMatcher;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use UnexpectedValueException;

final class PackedForbiddenWordMatcherTest extends TestCase
{
    private const VERSION = 42;

    private const HEADER_BYTES = 28;

    private const STATE_BYTES = 12;

    public function test_it_preserves_discovery_order_and_exact_id_types(): void
    {
        $pure = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => 'he'],
            ['id' => 2, 'word' => 'she'],
            ['id' => '2', 'word' => 'SHE'],
            ['id' => 2, 'word' => 'she'],
            ['id' => -5, 'word' => 'e'],
            ['id' => PHP_INT_MAX, 'word' => 'hers'],
            ['id' => PHP_INT_MIN, 'word' => 'ers'],
            ['id' => '', 'word' => 'rs'],
            ['id' => "識別\0字", 'word' => 's'],
        ]);
        $snapshot = $pure->toSnapshot();
        $artifact = PackedForbiddenWordMatcher::compile($snapshot, PHP_INT_MAX);
        self::assertSame($artifact, PackedForbiddenWordMatcher::compile($snapshot, PHP_INT_MAX));

        $packed = PackedForbiddenWordMatcher::fromArtifact($artifact, PHP_INT_MAX);
        $expected = ["識別\0字", 2, '2', 1, -5, PHP_INT_MAX, PHP_INT_MIN, ''];
        $text = 'UsHeRs uSHERS';
        self::assertSame($expected, $pure->match($text)->ruleIds);
        self::assertSame($expected, $packed->match($text)->ruleIds);
        self::assertSame($expected, $packed->match($text)->ruleIds);
    }

    public function test_nonterminal_suffix_and_unicode_use_the_existing_normalization(): void
    {
        $matcher = self::packed([
            ['id' => 0, 'word' => 'HE'],
            ['id' => 4, 'word' => 'shepherd'],
            ['id' => 5, 'word' => 'café'],
            ['id' => 6, 'word' => 'Σ'],
            ['id' => 7, 'word' => 'ος'],
            ['id' => 8, 'word' => 'straße'],
            ['id' => 9, 'word' => 'a汉'],
            ['id' => 10, 'word' => 'a🛠'],
            ['id' => 11, 'word' => 'ae'],
        ]);

        self::assertSame([0], $matcher->match('SHE')->ruleIds);
        self::assertSame([0, 4], $matcher->match('SHEPHERD')->ruleIds);
        self::assertSame([5, 7, 6, 8, 9, 10, 11], $matcher->match("cafe\u{0301} ΟΣ STRASSE a\0汉 a\0e a汉 a🛠 ae")->ruleIds);
        self::assertSame([], $matcher->match("a\0汉 a\0e")->ruleIds);
    }

    public function test_empty_rules_and_text_do_not_match_but_invalid_utf8_is_rejected(): void
    {
        $empty = self::packed([['id' => 0, 'word' => '  ']]);
        self::assertFalse($empty->match('example text')->matched());
        self::assertFalse($empty->match('')->matched());
        self::assertFalse(self::packed([['id' => 0, 'word' => 'example']])->match('')->matched());

        $this->expectException(InvalidArgumentException::class);
        $empty->match("\xFF");
    }

    public function test_long_repeated_prefixes_and_terminal_suffix_chains(): void
    {
        $rules = [];
        for ($length = 0; $length <= 128; $length++) {
            $rules[] = ['id' => $length, 'word' => str_repeat('a', $length).'b'];
        }
        $rules[] = ['id' => 'overlap', 'word' => 'ba'];
        $packed = self::packed($rules);
        $text = str_repeat(str_repeat('A', 12_000).'b', 2);

        self::assertSame([...range(128, 0), 'overlap'], $packed->match($text)->ruleIds);
        self::assertSame(ForbiddenWordMatcher::fromRules($rules)->match($text)->ruleIds, $packed->match($text)->ruleIds);
        self::assertFalse($packed->match(str_repeat('a', 24_000))->matched());
    }

    public function test_matching_continues_beyond_the_state_memo_capacity(): void
    {
        $matcher = self::packed([['id' => 14, 'word' => str_repeat('x', 5000).'b']]);

        self::assertSame([14], $matcher->match(str_repeat('x', 5010).'B')->ruleIds);
    }

    public function test_seeded_differential_against_existing_matcher(): void
    {
        $random = new Randomizer(new Mt19937(1743));
        $symbols = ['a', 'b', 'c', '-', '0', 'ß', 'é', "e\u{0301}", 'Σ', 'ς', '汉', '😀'];
        $word = static function (int $length) use ($random, $symbols): string {
            $value = '';
            for ($i = 0; $i < $length; $i++) {
                $value .= $symbols[$random->getInt(0, count($symbols) - 1)];
            }

            return $value;
        };

        for ($round = 0; $round < 25; $round++) {
            $rules = [];
            for ($id = 0; $id < 50; $id++) {
                $value = $id % 8 === 7 ? $rules[$id - 1]['word'] : $word($random->getInt(1, 7));
                $rules[] = ['id' => $id % 2 === 0 ? $id % 29 : (string) ($id % 29), 'word' => $value];
            }
            $pure = ForbiddenWordMatcher::fromRules($rules);
            $packed = PackedForbiddenWordMatcher::fromArtifact(
                PackedForbiddenWordMatcher::compile($pure->toSnapshot(), $round),
                $round,
            );

            for ($trial = 0; $trial < 40; $trial++) {
                $text = $word($random->getInt(0, 160))."\0".$rules[$random->getInt(0, 49)]['word'];
                self::assertSame($pure->match($text)->ruleIds, $packed->match($text)->ruleIds, "Round $round, trial $trial");
            }
        }
    }

    #[DataProvider('invalidArtifactHeaders')]
    public function test_invalid_headers_and_root_layout_are_rejected(string $artifact, int $version): void
    {
        $this->expectException(UnexpectedValueException::class);
        PackedForbiddenWordMatcher::fromArtifact($artifact, $version);
    }

    public static function invalidArtifactHeaders(): iterable
    {
        $artifact = self::fixtureArtifact();
        $root = self::stateOffset();
        $labels = $root + 4 * self::STATE_BYTES;

        yield 'non-binary source' => [str_repeat('<?php ', 20), self::VERSION];
        yield 'wrong rule version' => [$artifact, self::VERSION + 1];
        yield 'negative expected version' => [$artifact, -1];
        yield 'wrong magic' => [substr_replace($artifact, 'NOPE', 0, 4), self::VERSION];
        yield 'unsupported format' => [substr_replace($artifact, pack('V', 2), 8, 4), self::VERSION];
        yield 'incompatible normalization' => [substr_replace($artifact, 'X', self::HEADER_BYTES, 1), self::VERSION];
        yield 'truncated header' => [substr($artifact, 0, 7), self::VERSION];
        yield 'truncated output' => [substr($artifact, 0, -1), self::VERSION];
        yield 'unexpected trailing bytes' => [$artifact."\0", self::VERSION];
        yield 'unbounded state count' => [substr_replace($artifact, pack('V', 0xFFFFFFFF), 20, 4), self::VERSION];
        yield 'root starts at non-root child range' => [substr_replace($artifact, pack('V', (2 << 9) | 2), $root, 4), self::VERSION];
        yield 'root child range exceeds states' => [substr_replace($artifact, pack('V', (1 << 9) | 100), $root, 4), self::VERSION];
        yield 'root fails to a non-root state' => [substr_replace($artifact, pack('V', 1), $root + 4, 4), self::VERSION];
        yield 'root has output' => [substr_replace($artifact, pack('V', 1), $root + 8, 4), self::VERSION];
        yield 'duplicate root labels' => [substr_replace($artifact, 'aa', $labels, 2), self::VERSION];
    }

    #[DataProvider('invalidArtifactBody')]
    public function test_visited_corrupt_states_or_output_groups_fail_closed(string $artifact): void
    {
        // The store verifies the digest before open. These cases isolate the
        // bounds and progress checks for visited rows in match(), not SHA-256.
        $matcher = PackedForbiddenWordMatcher::fromArtifact($artifact, self::VERSION);
        $this->expectException(UnexpectedValueException::class);
        $matcher->match('ab!');
    }

    public static function invalidArtifactBody(): iterable
    {
        $artifact = self::fixtureArtifact();
        $root = self::stateOffset();
        $firstOutput = $root + 4 * self::STATE_BYTES + 3;
        $secondOutput = $firstOutput + 8 + 9; // group header and one 64-bit ID with its tag

        yield 'cyclic child' => [substr_replace($artifact, pack('V', (1 << 9) | 1), $root + self::STATE_BYTES, 4)];
        yield 'cyclic failure' => [substr_replace($artifact, pack('V', 1), $root + self::STATE_BYTES + 4, 4)];
        yield 'state points before output section' => [substr_replace($artifact, pack('V', 1), $root + 3 * self::STATE_BYTES + 8, 4)];
        yield 'cyclic output' => [substr_replace($artifact, pack('V', $secondOutput), $secondOutput, 4)];
        yield 'oversized output length' => [substr_replace($artifact, pack('V', 0xFFFFFFFF), $secondOutput + 4, 4)];
        yield 'unknown ID type' => [substr_replace($artifact, "\2", $firstOutput + 8, 1)];
    }

    public function test_compile_rejects_an_invalid_transition_target(): void
    {
        $snapshot = ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => 'ab']])->toSnapshot();
        $snapshot['transition_targets'][1] = 1;

        $this->expectException(UnexpectedValueException::class);
        PackedForbiddenWordMatcher::compile($snapshot, self::VERSION);
    }

    public function test_compile_rejects_a_snapshot_with_inconsistent_suffix_outputs(): void
    {
        $snapshot = ForbiddenWordMatcher::fromRules([
            ['id' => 20, 'word' => 'ab'],
            ['id' => 21, 'word' => 'b'],
        ])->toSnapshot();
        $snapshot['output_links'] = array_fill(0, count($snapshot['failures']), 0);

        $this->expectException(UnexpectedValueException::class);
        PackedForbiddenWordMatcher::compile($snapshot, self::VERSION);
    }

    /** @param list<array{id: int|string, word: string}> $rules */
    private static function packed(array $rules): PackedForbiddenWordMatcher
    {
        $snapshot = ForbiddenWordMatcher::fromRules($rules)->toSnapshot();

        return PackedForbiddenWordMatcher::fromArtifact(PackedForbiddenWordMatcher::compile($snapshot, self::VERSION), self::VERSION);
    }

    private static function fixtureArtifact(): string
    {
        $snapshot = ForbiddenWordMatcher::fromRules([
            ['id' => 20, 'word' => 'ab'],
            ['id' => 21, 'word' => 'b'],
        ])->toSnapshot();

        return PackedForbiddenWordMatcher::compile($snapshot, self::VERSION);
    }

    private static function stateOffset(): int
    {
        return self::HEADER_BYTES + strlen(ForbiddenWordMatcher::NORMALIZATION_VERSION) + 1;
    }
}
