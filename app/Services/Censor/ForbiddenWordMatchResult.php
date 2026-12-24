<?php

declare(strict_types=1);

namespace App\Services\Censor;

/**
 * A match result intentionally exposes rule identifiers only, never rule text.
 */
final readonly class ForbiddenWordMatchResult
{
    /**
     * @param list<int|string> $ruleIds Unique rule identifiers in match-discovery order.
     */
    public function __construct(public array $ruleIds)
    {
    }

    public function matched(): bool
    {
        return $this->ruleIds !== [];
    }
}
