<?php

declare(strict_types=1);

namespace App\Services\Censor;

/**
 * A publication decision contains rule identifiers for internal diagnostics only.
 */
final readonly class ForbiddenWordDecision
{
    /**
     * @param list<int|string> $ruleIds
     */
    public function __construct(
        public bool $matched,
        public bool $blocked,
        public array $ruleIds,
        public string $version,
        public string $mode,
    ) {
    }
}
