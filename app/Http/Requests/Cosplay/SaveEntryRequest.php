<?php

namespace App\Http\Requests\Cosplay;

use App\Database\Configs\Table;
use App\Enums\Cosplay\EntryStatus;
use App\Models\Media;
use Closure;
use Illuminate\Validation\Rule;

class SaveEntryRequest extends CosplayRequest
{
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:200'],
            'aliases' => ['sometimes', 'array', 'list', 'max:100'],
            'aliases.*' => ['required', 'string', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'featured_order' => ['nullable', 'integer', 'between:0,1000000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['sometimes', Rule::enum(EntryStatus::class)],
        ];

        if ($this->isMethod('PATCH')) {
            array_unshift($rules['name'], 'sometimes');
        }

        $imageRule = ['bail', 'nullable', 'integer', function (string $attribute, mixed $value, Closure $fail) {
            if (! Media::cosplayEntryImage()->whereKey($value)->exists()) {
                $fail('The selected image must belong to a public, non-sensitive post.');
            }
        }];

        if ($this->routeIs('api.v1.admin.characters.*', 'admin.cosplay.characters.*')) {
            return $rules + [
                'series_id' => ['nullable', 'integer', Rule::exists(Table::SERIES, 'id')->withoutTrashed()],
                'avatar_media_id' => $imageRule,
            ];
        }

        return $rules + ['cover_media_id' => $imageRule];
    }
}
