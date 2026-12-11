<?php

namespace App\Http\Requests\Cosplay;

class MergeEntriesRequest extends CosplayRequest
{
    public function rules(): array
    {
        return ['target_id' => ['required', 'integer', 'min:1']];
    }
}
