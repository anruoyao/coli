<?php

declare(strict_types=1);

namespace App\Services\Censor;

use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Models\Post;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Shared, side-effect-free gate for author-controlled post publication text.
 */
final class PostPublicationGuard
{
    public function __construct(
        private readonly ForbiddenWordIndexStore $indexStore,
        private readonly ForbiddenWordTelemetry $telemetry,
    ) {}

    /**
     * @param list<string> $texts Author-submitted post text and poll choices only.
     */
    public function inspect(array $texts, string $entrypoint = 'post_publication'): ForbiddenWordDecision
    {
        $runtimeSettings = $this->indexStore->runtimeSettings();
        $mode = $runtimeSettings['mode'];

        if ($runtimeSettings['status'] === 'pending' && $runtimeSettings['settings_pending']) {
            throw new ForbiddenWordIndexUnavailableException();
        }

        if (! $runtimeSettings['enabled']) {
            return new ForbiddenWordDecision(false, false, [], 'disabled', $mode);
        }

        if ($runtimeSettings['status'] === 'pending') {
            if ($mode === 'observe') {
                Log::warning('Forbidden-word observation index unavailable.', [
                    'version' => $runtimeSettings['version'],
                ]);

                return new ForbiddenWordDecision(false, false, [], 'unavailable', $mode);
            }

            throw new ForbiddenWordIndexUnavailableException();
        }

        if ($runtimeSettings['status'] !== 'ready') {
            if ($mode === 'observe') {
                Log::warning('Forbidden-word observation index unavailable.', [
                    'version' => $runtimeSettings['version'],
                ]);

                return new ForbiddenWordDecision(false, false, [], 'unavailable', $mode);
            }

            throw new ForbiddenWordIndexUnavailableException();
        }

        try {
            $startedAt = hrtime(true);
            $active = $this->indexStore->activeMatcher($runtimeSettings);
            $ruleIds = [];
            $seen = [];

            foreach ($texts as $text) {
                if (! is_string($text) || $text === '') {
                    continue;
                }

                foreach ($active['matcher']->match($text)->ruleIds as $ruleId) {
                    $key = is_int($ruleId) ? 'i:'.$ruleId : 's:'.$ruleId;
                    if (isset($seen[$key])) {
                        continue;
                    }

                    $seen[$key] = true;
                    $ruleIds[] = $ruleId;
                }
            }

            $matched = $ruleIds !== [];

            $decision = new ForbiddenWordDecision(
                matched: $matched,
                blocked: $mode === 'block' && $matched,
                ruleIds: $ruleIds,
                version: (string) $active['version'],
                mode: $mode,
            );

            if ($mode === 'observe') {
                try {
                    $durationMs = (int) ceil((hrtime(true) - $startedAt) / 1_000_000);
                    $this->telemetry->recordObserveScan($decision, $entrypoint, $durationMs);
                } catch (Throwable $telemetryException) {
                    Log::warning('Forbidden-word observation telemetry unavailable.', [
                        'exception' => $telemetryException::class,
                    ]);
                }
            }

            return $decision;
        } catch (InvalidArgumentException $exception) {
            // Invalid UTF-8 should never be sent to the byte matcher; do not allow it through.
            throw $exception;
        } catch (Throwable $exception) {
            if ($mode === 'observe') {
                Log::warning('Forbidden-word observation index unavailable.', [
                    'exception' => $exception::class,
                ]);

                return new ForbiddenWordDecision(false, false, [], 'unavailable', $mode);
            }

            if ($exception instanceof ForbiddenWordIndexUnavailableException) {
                throw $exception;
            }

            throw new ForbiddenWordIndexUnavailableException(previous: $exception);
        }
    }

    public function inspectPost(Post $post, string $entrypoint = 'post_publication'): ForbiddenWordDecision
    {
        $texts = [(string) $post->content];

        if ($post->type?->isPoll()) {
            $choices = $post->poll?->choices ?? [];
            foreach ($choices as $choice) {
                if (is_array($choice) && is_string($choice['choice_text'] ?? null)) {
                    $texts[] = $choice['choice_text'];
                }
            }
        }

        return $this->inspect($texts, $entrypoint);
    }
}
