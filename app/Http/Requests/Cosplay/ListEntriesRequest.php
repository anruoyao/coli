<?php

namespace App\Http\Requests\Cosplay;

class ListEntriesRequest extends CosplayRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:255'],
            'series_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'between:1,1000000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ];
    }
}
