<?php

namespace App\Http\Requests\User\Timeline;

class UpdatePostRequest extends PublishPostRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('post'));
    }

    public function rules(): array
    {
        return parent::rules() + ['content' => ['sometimes', 'nullable', 'string']];
    }
}
