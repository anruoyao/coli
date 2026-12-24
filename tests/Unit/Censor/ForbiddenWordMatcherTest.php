<?php

declare(strict_types=1);

namespace Tests\Unit\Censor;

use App\Services\Censor\ForbiddenWordMatcher;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ForbiddenWordMatcherTest extends TestCase
{
    public function test_empty_text_empty_rules_and_empty_words_do_not_match(): void
    {
        $emptyMatcher = ForbiddenWordMatcher::fromRules([]);
        self::assertFalse($emptyMatcher->match('hello')->matched());
        self::assertSame([], $emptyMatcher->match('')->ruleIds);

        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => ''],
            ['id' => 2, 'word' => " \t "],
        ]);

        self::assertFalse($matcher->match('anything')->matched());
    }

    public function test_matching_is_case_insensitive_for_ascii_and_unicode(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 10, 'word' => 'BadWord'],
            ['id' => 11, 'word' => 'CAFÉ'],
            ['id' => 12, 'word' => 'ΜΆΘΗΜΑ'],
        ]);

        $result = $matcher->match('BADWORD, café, and μάθημα');

        self::assertTrue($result->matched());
        self::assertSame([10, 11, 12], $result->ruleIds);
    }

    public function test_case_folding_matches_greek_final_sigma_without_contextual_bypass(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => 'Σ'],
            ['id' => 2, 'word' => 'ς'],
        ]);

        self::assertSame([1, 2], $matcher->match('ΟΣ and σ')->ruleIds);
    }

    public function test_canonically_equivalent_composed_and_decomposed_text_matches_the_same_rule(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => 'café'],
        ]);

        self::assertSame([1], $matcher->match('café')->ruleIds);
        self::assertSame([1], $matcher->match("cafe\u{0301}")->ruleIds);
    }

    public function test_it_returns_unique_rule_ids_for_overlapping_and_suffix_matches(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => 'he'],
            ['id' => 2, 'word' => 'she'],
            ['id' => 3, 'word' => 'hers'],
            ['id' => 4, 'word' => 'SHE'],
            ['id' => 5, 'word' => 'his'],
        ]);

        $result = $matcher->match('ushers SHE');

        self::assertTrue($result->matched());
        self::assertSame([2, 4, 1, 3], $result->ruleIds);
        self::assertObjectNotHasProperty('words', $result);
        self::assertObjectNotHasProperty('matchedWords', $result);
    }

    public function test_it_finds_partial_overlaps_and_keeps_string_ids(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 'rule-aba', 'word' => 'aba'],
            ['id' => 'rule-bab', 'word' => 'bab'],
        ]);

        self::assertSame(['rule-aba', 'rule-bab'], $matcher->match('abab')->ruleIds);
    }

    public function test_rule_matching_uses_trimmed_words_and_preserves_zero_ids(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 0, 'word' => '  bad  '],
        ]);

        self::assertSame([0], $matcher->match('a bad example')->ruleIds);
    }

    public function test_it_rejects_invalid_utf8_in_rules_and_text(): void
    {
        try {
            ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => "\xFF"]]);
            self::fail('Invalid UTF-8 rule input should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Forbidden-word matching requires valid UTF-8 input.', $exception->getMessage());
        }

        $matcher = ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => 'bad']]);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Forbidden-word matching requires valid UTF-8 input.');
        $matcher->match("\xFF");
    }

    public function test_it_rejects_malformed_rules_and_control_characters(): void
    {
        try {
            ForbiddenWordMatcher::fromRules([['word' => 'bad']]);
            self::fail('Rules without identifiers should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Each forbidden-word rule must contain an id and a word.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Forbidden-word rules cannot contain control characters.');
        ForbiddenWordMatcher::fromRules([['id' => 2, 'word' => "bad\nword"]]);
    }

    public function test_json_snapshot_round_trip_restores_matches_without_rule_recompilation(): void
    {
        $matcher = ForbiddenWordMatcher::fromRules([
            ['id' => 9, 'word' => 'he'],
            ['id' => 'unicode-rule', 'word' => 'CAFÉ'],
            ['id' => 10, 'word' => 'she'],
            ['id' => 11, 'word' => 'hers'],
        ]);
        $snapshot = $matcher->toSnapshot();

        $json = json_encode($snapshot, JSON_THROW_ON_ERROR);
        $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $restored = ForbiddenWordMatcher::fromSnapshot($decoded);

        self::assertSame(1, $snapshot['format_version']);
        self::assertSame('nfc-mb-case-fold-utf8-v3', $snapshot['normalization']);
        self::assertSame($snapshot, $decoded);
        self::assertSame($matcher->match('USHERS and café')->ruleIds, $restored->match('USHERS and café')->ruleIds);
    }

    public function test_snapshot_hydration_rejects_unsupported_and_cyclic_snapshots(): void
    {
        $snapshot = ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => 'bad']])->toSnapshot();
        $snapshot['format_version'] = 2;

        try {
            ForbiddenWordMatcher::fromSnapshot($snapshot);
            self::fail('Unsupported snapshot versions should be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Invalid forbidden-word matcher snapshot.', $exception->getMessage());
        }

        $snapshot = ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => 'bad']])->toSnapshot();
        $snapshot['failures'][1] = 1;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid forbidden-word matcher snapshot.');
        ForbiddenWordMatcher::fromSnapshot($snapshot);
    }
}
