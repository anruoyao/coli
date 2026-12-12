<?php

namespace App\Support;

use App\Enums\Post\ContentRating;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContentFilters
{
    public static function validate(Request $request, array $extraRules = []): array
    {
        $rating = ['nullable', Rule::enum(ContentRating::class)];
        $ai = ['nullable', function ($attribute, $value, $fail) {
            if (! in_array($value, [true, false, 0, 1, '0', '1', 'true', 'false'], true)) {
                $fail('validation.boolean')->translate();
            }
        }];

        $filters = $request->validate([
            'filter' => ['sometimes', 'array'],
            'rating' => $rating,
            'ai_generated' => $ai,
            'filter.rating' => $rating,
            'filter.ai_generated' => $ai,
        ] + $extraRules);

        return $filters + ($filters['filter'] ?? []);
    }
}
