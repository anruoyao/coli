<?php

namespace App\Http\Requests\User\Collection;

class ListCollectionsRequest extends CollectionRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'between:1,1000000'],
            'per_page' => ['sometimes', 'required', 'integer', 'between:1,100'],
        ];
    }
}
