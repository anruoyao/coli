<?php

namespace App\Http\Requests\User\Collection;

use App\Enums\Collection\CollectionStatus;
use App\Enums\Collection\CollectionVisibility;
use App\Models\Collection;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class StoreCollectionRequest extends CollectionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Collection::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'cover_media_id' => ['bail', 'nullable', 'integer', 'min:1', function (string $attribute, mixed $value, Closure $fail) {
                $isOwned = Collection::coverMediaQuery()->whereKey($value)
                    ->whereHas('post', fn (Builder $post) => $post->where('user_id', $this->user()->id))
                    ->exists();

                if (! $isOwned) {
                    $fail('collections.invalid_cover')->translate();
                }
            }],
            'visibility' => ['sometimes', Rule::enum(CollectionVisibility::class)],
            'status' => ['sometimes', Rule::enum(CollectionStatus::class)],
            'settings' => ['nullable', 'array', 'max:50'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
        ];
    }
}
