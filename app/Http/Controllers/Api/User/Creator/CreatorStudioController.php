<?php

namespace App\Http\Controllers\Api\User\Creator;

use App\Enums\Post\PostStatus;
use App\Http\Controllers\Controller;
use App\Services\Creator\StudioBusiness;
use App\Services\Creator\StudioContent;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreatorStudioController extends Controller
{
    use SupportsApiResponses;

    public function summary(Request $request, StudioContent $content, StudioBusiness $business): JsonResponse
    {
        return $this->privateResponse(['data' => $content->summary($request->user()) + ['business_enabled' => $business->enabled()]]);
    }

    public function library(Request $request, StudioContent $content): JsonResponse
    {
        $data = $request->validate([
            'stage' => ['sometimes', Rule::in(['all', 'published', 'scheduled', 'drafts'])],
            'sort' => ['sometimes', Rule::in(['recent', 'oldest', 'views'])],
            'q' => ['nullable', 'string', 'max:120'],
            'page' => $this->pageRules(),
        ]);

        return $this->privateResponse($content->library(
            $request->user(), $data['stage'] ?? 'all', trim($data['q'] ?? ''), $data['sort'] ?? 'recent', (int) ($data['page'] ?? 1)
        ));
    }

    public function calendar(Request $request, StudioContent $content): JsonResponse
    {
        $data = $request->validate([
            'month' => ['sometimes', 'required', 'date_format:Y-m'],
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'page' => $this->pageRules(),
        ]);
        $current = now($content->timezone())->startOfMonth();
        $month = isset($data['month']) ? Carbon::createFromFormat('!Y-m', $data['month'], $content->timezone()) : $current;
        if ($month->lt($current->copy()->subMonths(24)) || $month->gt($current->copy()->addMonths(12))) {
            throw ValidationException::withMessages(['month' => __('creator-studio.month_out_of_range')]);
        }
        $day = isset($data['date']) ? Carbon::createFromFormat('!Y-m-d', $data['date'], $content->timezone()) : null;
        if ($day !== null && $day->format('Y-m') !== $month->format('Y-m')) {
            throw ValidationException::withMessages(['date' => __('creator-studio.date_out_of_month')]);
        }

        return $this->privateResponse($content->calendar($request->user(), $month, (int) ($data['page'] ?? 1), $day));
    }

    public function post(Request $request, string $post): JsonResponse
    {
        $owned = $request->user()->posts()->excludeAds()->whereIn('status', [PostStatus::ACTIVE, PostStatus::SCHEDULED])
            ->findOrFail($post, ['content']);

        return $this->privateResponse(['data' => ['content' => (string) $owned->content]]);
    }

    public function schedule(Request $request, string $post, StudioContent $content): JsonResponse
    {
        $data = $request->validate(['scheduled_at' => [
            'bail', 'required', 'string', 'max:35',
            'regex:/^\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d{1,6})?)?(?:Z|[+-](?:[01]\d|2[0-3]):?[0-5]\d)\z/',
            'date',
        ]]);

        $at = Carbon::parse($data['scheduled_at'])->setTimezone(date_default_timezone_get())->startOfSecond();
        $updated = DB::transaction(function () use ($request, $post, $at, $content) {
            $owned = $request->user()->posts()->excludeAds()->lockForUpdate()->findOrFail($post);
            // Drafts must still go through the editor's complete create/validate path.
            if ($owned->status !== PostStatus::SCHEDULED) {
                throw ValidationException::withMessages(['scheduled_at' => __('creator-studio.schedule_requires_scheduled')]);
            }
            $now = now();
            if ($at->lte($now) || $at->gt($now->copy()->addYear())) {
                throw ValidationException::withMessages(['scheduled_at' => __('creator-studio.schedule_out_of_range')]);
            }

            $owned->update(['scheduled_at' => $at]);

            return $content->withItemCounts($request->user()->posts()->getQuery()->excludeAds())->findOrFail($owned->id);
        }, 3);

        return $this->privateResponse(['data' => $content->postItem($updated)]);
    }

    public function business(Request $request, StudioBusiness $business): JsonResponse
    {
        return $this->privateResponse(['data' => $business->overview($request->user())]);
    }

    private function pageRules(): array
    {
        return ['sometimes', 'required', 'integer', 'min:1', 'max:100000'];
    }

    private function privateResponse(array $payload): JsonResponse
    {
        return $this->responseSuccess($payload)->header('Cache-Control', 'private, no-store');
    }
}
