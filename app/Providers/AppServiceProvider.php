<?php

namespace App\Providers;

use App\Data\DataCapsule;
use App\Services\Filesystem\RoundRobin\RoundRobinService;
use App\Support\Languages;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\Payment\GatewayManager::class);
        $this->app->singleton(RoundRobinService::class, function () {
            return new RoundRobinService();
        });

        $this->app->singleton(DataCapsule::class, function () {
            return new DataCapsule();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        bcscale(2);

        $this->registerAuthRateLimiters();
        $this->registerApiRateLimiters();

        View::composer('*', function($view) {
            $view->with('localeName', (new Languages())->getLocaleName());
            $view->with('buildNumber', cache()->rememberForever('frontend_build_number', function() {
                return file_get_contents(storage_path('frontend/build.num')) ?? random_int(1, 1000000);
            }));
        });

        LogViewer::auth(function() {
            return auth_check() && me()->isRoot();
        });

        $livewireComponents = [
            'admin.config.pwa' => \App\Livewire\Admin\Config\PWA::class,
            'admin.config.ffmpeg' => \App\Livewire\Admin\Config\FFMPeg::class,
            'admin.config.ffmpeg-test' => \App\Livewire\Admin\Config\FFMPegTest::class,
        ];

        foreach ($livewireComponents as $alias => $class) {
            Livewire::component($alias, $class);
        }
    }

    /**
     * 认证相关命名限流器（防御暴力登录 / 批量注册 / 邮箱轰炸）。
     * 供 routes/api.php 以 throttle:{name} 方式使用。
     */
    private function registerAuthRateLimiters(): void
    {
        RateLimiter::for('dmca', fn (Request $request) => Limit::perHour(5)->by($request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinutes(5, (int) config('security.auth.login_max_attempts_per_ip', 10))->by($request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour((int) config('security.auth.register_max_per_ip', 10))->by($request->ip()));

        RateLimiter::for('forgot', fn (Request $request) => Limit::perHour((int) config('security.auth.forgot_max_per_ip', 5))->by($request->ip()));

        // App 注册邮箱验证码：防邮件轰炸（邮箱维度冷却见 RegistrationVerificationService）
        RateLimiter::for('verification-code', fn (Request $request) => Limit::perHour((int) config('security.auth.verification_code_max_per_ip', 10))->by($request->ip()));

        // 访客公开只读 API：device_id 优先、IP 回退，按分钟限流。
        RateLimiter::for('guest', fn (Request $request) => Limit::perMinute(
            (int) config('security.guest.rate_per_minute', 60)
        )->by($request->cookie('device_id') ?: $request->ip()));
    }

    /**
     * 分类限流器（throttle:api.{category}）批量注册。
     *
     * key 维度回退链：登录用户（user_id）→ device_id Cookie → IP。
     * 挂在 auth:sanctum 之后的路由组天然按用户计数（防同 IP 多用户互相挤爆），
     * 公开组（translations/system/ads 等）自动落到 device/IP 维度。
     * 额度表见 config/security.php 的 rate_limits。
     */
    private function registerApiRateLimiters(): void
    {
        foreach (config('security.rate_limits', []) as $category => $rule) {
            // 额度在闭包内惰性读 config（非注册时捕获），支持测试与运行时动态覆盖
            RateLimiter::for("api.{$category}", function (Request $request) use ($category) {
                $rule   = (array) config("security.rate_limits.{$category}", []);
                $max    = max(1, (int) ($rule['max'] ?? 60));
                $decay  = max(1, (int) ($rule['decay'] ?? 1));

                // 与 AbuseGuard 一致：兼容 web(session) 与 api(sanctum Bearer) 两套认证，
                // Bearer 请求下 $request->user()（默认 web guard）为 null，须显式查 sanctum
                $user = $request->user() ?: $request->user('sanctum');

                return Limit::perMinutes($decay, $max)->by(
                    $user?->id ?: ($request->cookie('device_id') ?: $request->ip())
                );
            });
        }
    }
}
