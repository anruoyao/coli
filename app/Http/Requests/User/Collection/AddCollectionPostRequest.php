<?php

namespace App\Http\Requests\User\Collection;

class AddCollectionPostRequest extends CollectionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('slug'));
    }

    public function rules(): array
    {
        return [
            'position' => ['sometimes', 'required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
