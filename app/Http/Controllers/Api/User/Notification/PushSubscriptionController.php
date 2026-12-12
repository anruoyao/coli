<?php

namespace App\Http\Controllers\Api\User\Notification;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    use SupportsApiResponses;

    public function key()
    {
        return $this->responseSuccess(['data' => config('services.webpush.public_key')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:256'],
            'keys.auth' => ['required', 'string', 'max:256'],
        ]);
        abort_unless(parse_url($data['endpoint'], PHP_URL_SCHEME) === 'https', 422, 'Push endpoints must use HTTPS.');

        $subscription = PushSubscription::updateOrCreate(
            ['user_id' => $request->user()->id, 'endpoint_hash' => hash('sha256', $data['endpoint'])],
            ['endpoint' => $data['endpoint'], 'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth'], 'user_agent' => substr((string) $request->userAgent(), 0, 1000)],
        );

        return $this->responseSuccess(['data' => ['id' => $subscription->id]]);
    }

    public function destroy(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:2048']]);
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return $this->responseSuccess(['data' => null]);
    }
}
