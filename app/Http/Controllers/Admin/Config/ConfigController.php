<?php

namespace App\Http\Controllers\Admin\Config;

use Throwable;
use App\Support\Views\Flash;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ConfigController extends Controller
{
    public function index()
    {
        return view('admin::config.index');
    }

    public function branding()
    {
        return view('admin::config.branding.index');
    }

    public function codeInjection()
    {
        return view('admin::config.code.index');
    }

    public function general()
    {
        return view('admin::config.general.index');
    }

    public function ffmpeg()
    {
        $tab = request()->input('tab', 'ffmpeg');
        $tab = in_array($tab, ['ffmpeg', 'ffmpeg-test']) ? $tab : 'ffmpeg';

        return view('admin::config.ffmpeg.index', [
            'tab' => $tab,
        ]);
    }

    public function email()
    {
        $tab = request()->input('tab', 'email');
        $tab = in_array($tab, ['email', 'testing']) ? $tab : 'email';

        return view('admin::config.email.index', [
            'tab' => $tab,
        ]);
    }

    public function notifications()
    {
        return view('admin::config.notifications.index');
    }

    public function reportNotifications()
    {
        return view('admin::config.report-notifications.index');
    }

    public function nsfwDetection()
    {
        return view('admin::config.nsfw-detection.index');
    }

    public function forbiddenWords()
    {
        return view('apps.mpa.admin.config.forbidden-words.index');
    }

    public function translation()
    {
        return view('admin::config.translation.index');
    }

    public function api()
    {
        return view('admin::config.api.index');
    }

    public function verification()
    {
        return view('admin::config.verification.index');
    }

    public function emailTesting(Request $request)
    {
        $validator = Validator::make([
            'email' => $request->email,
        ], [
            'email' => ['required', 'email'],
        ], attributes: [
            'email' => __('admin/config.email_testing.form.email'),
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $email = $request->input('email');

        try {
            Mail::raw(__('email.testing.body', ['app_name' => config('app.name')]), function ($message) use ($email) {
                $message->to($email)->subject(__('email.testing.subject', ['app_name' => config('app.name')]));
            });

            return redirect()->back()->with('flashMessage', (new Flash(content: __('admin/flash.email_testing.send_success')))->get());
        } catch (Throwable $th) {
            return redirect()->back()->withErrors([
                'email' => $th->getMessage(),
            ]);
        }
    }

    public function socialLogin()
    {
        return view('admin::social.google.index');
    }

    public function wallet()
    {
        return view('admin::config.wallet.index');
    }

    public function auth()
    {
        return view('admin::config.auth.index');
    }

    public function upload()
    {
        return view('admin::config.upload.index');
    }

    public function versions()
    {
        return view('admin::config.version.index');
    }

    public function maintenance()
    {
        return view('admin::config.maintenance.index');
    }

    public function mobileApps()
    {
        $tab = request()->route('tab', 'mobile');
        $tab = in_array($tab, ['mobile', 'pwa']) ? $tab : 'mobile';

        return view('admin::config.mobile.index', [
            'tab' => $tab,
        ]);
    }

    public function backup()
    {
        return view('admin::config.backup.index');
    }

    public function downloadBackup(string $backupName)
    {
        abort_unless(preg_match('/\A[^\/\\\\]+\.zip\z/i', $backupName), 404);

        $disk = Storage::disk('local');
        $path = $disk->path("backups/{$backupName}");

        abort_unless(is_file($path) && is_readable($path), 404);

        return response()->download($path, $backupName, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function sitemap()
    {
        return view('admin::config.sitemap.index');
    }

    public function mediaMigration()
    {
        return view('admin::config.media-migration.index');
    }
}
