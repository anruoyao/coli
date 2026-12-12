<?php

namespace App\Http\Controllers\Compliance;

use App\Enums\User\UserRole;
use App\Http\Controllers\Controller;
use App\Models\DmcaRequest;
use App\Models\Post;
use App\Models\User;
use App\Notifications\System\Compliance\DmcaNotification;
use App\Services\Admin\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class DmcaController extends Controller
{
    public function show()
    {
        return view('compliance.dmca');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reporter_name' => ['required', 'string', 'max:255'],
            'reporter_email' => ['required', 'email', 'max:255'],
            'target_url' => ['required', 'url:http,https', 'max:2048'],
            'description' => ['required', 'string', 'max:10000'],
            'good_faith' => ['accepted'],
        ]);

        $complaint = DB::transaction(function () use ($data) {
            $complaint = DmcaRequest::create(array_merge($data, [
                'post_id' => $this->findPostId($data['target_url']),
                'good_faith' => true,
            ]));
            AdminAudit::record('dmca', 'submitted', 'dmca_request', $complaint->id, ['post_id' => $complaint->post_id]);

            return $complaint;
        }, 3);

        $admins = User::active()->whereIn('role', [UserRole::ROOT, UserRole::ADMIN])->get();
        Notification::send($admins->filter(fn (User $admin) => $admin->can('admin.moderation.view')), new DmcaNotification($complaint->id));
        if ($email = config('admin.email')) {
            Notification::route('mail', $email)->notify(new DmcaNotification($complaint->id));
        }

        return redirect()->route('dmca.show')->with('dmca_received', $complaint->id);
    }

    private function findPostId(string $url): ?int
    {
        $parts = parse_url($url);
        $siteHost = parse_url(config('app.url'), PHP_URL_HOST);
        if (! $siteHost || strcasecmp($parts['host'] ?? '', $siteHost) !== 0
            || ! preg_match('#^/publication/([A-Za-z0-9]+)/*$#D', $parts['path'] ?? '', $matches)) {
            return null;
        }

        return Post::whereHashId($matches[1])->lockForUpdate()->value('id');
    }
}
