<?php

namespace App\Http\Requests\User\Collection;

class ReorderCollectionPostsRequest extends CollectionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('slug'));
    }

    public function rules(): array
    {
        return [
            'post_ids' => ['required', 'array', 'list', 'max:1000'],
            'post_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
