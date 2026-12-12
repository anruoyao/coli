<?php

namespace App\Http\Controllers\Api\User\Settings;

use App\Http\Controllers\Controller;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;

class ContentPreferencesController extends Controller
{
    use SupportsApiResponses;

    public function show(Request $request)
    {
        return $this->responseSuccess(['data' => [
            'show_sensitive_content' => $request->user()->privacySettings?->show_sensitive_content ?? true,
        ]]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['show_sensitive_content' => ['required', 'boolean']]);
        $request->user()->privacySettings()->updateOrCreate([], $data);

        return $this->responseSuccess(['data' => $data]);
    }
}
