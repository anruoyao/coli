<?php

namespace App\Http\Requests\User\Collection;

class UpdateCollectionRequest extends StoreCollectionRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('slug'));
    }

    public function rules(): array
    {
        return array_replace(parent::rules(), ['title' => ['sometimes', 'required', 'string', 'max:255']]);
    }
}
