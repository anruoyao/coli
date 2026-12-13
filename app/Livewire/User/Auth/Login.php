<?php

namespace App\Livewire\User\Auth;

use App\Models\User;
use Livewire\Component;
use App\Support\SocialLoginDrivers;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Events\User\Auth\UserLoggedInEvent;

class Login extends Component
{
    private const MAX_RETURN_TO_LENGTH = 2048;

    public $loginStep = 1;
    public $authCreds;
    public $userData;
    public $activeSocialDrivers;
    public $showAllSocialOptions = false;
    public $returnTo;

    public function mount(SocialLoginDrivers $socialLoginDrivers)
    {
        $this->returnTo = $this->sanitizeReturnPath(request()->query('return_to'));
        $this->authCreds = [
            'login' => '',
            'password' => '',
            'remember' => true
        ];

        $this->activeSocialDrivers = $socialLoginDrivers->getActiveDrivers();
    }

    public function render()
    {
        return view('livewire.user.auth.login');
    }

    public function showAllSocialLoginOptions()
    {
        $this->showAllSocialOptions = true;
    }

    public function submitForm()
    {
        if($this->loginStep == 1) {
            $this->validate(rules: [
                'authCreds.login' => ['required', 'string', 'max:62']
            ], attributes: [
                'authCreds.login' => __('auth.login_or_email')
            ]);

            $this->userData = User::where('email', $this->authCreds['login'])->orWhere('username', $this->authCreds['login'])->first();

            // Check if login is enabled
            if(! config('features.login.enabled')) {
                $this->addError('authCreds.login', __('auth.login_disabled'));

                return false;
            }

            if($this->userData) {
                $this->loginStep = 2;
            }
            else{
                $this->addError('authCreds.login', __('auth.failed'));
            }
        }
        else if($this->loginStep == 2) {
            $this->validate(rules: [
                'authCreds.login' => ['required', 'string', 'max:62'],
                'authCreds.password' => ['required', 'string', 'max:62']
            ], attributes: [
                'authCreds.login' => __('auth.login_or_email'),
                'authCreds.password' => __('auth.password_label'),
            ]);

            if(Hash::check($this->authCreds['password'], $this->userData->password)) {
                $rememberMe = (empty($this->authCreds['remember']) == true) ? false : true;

                Auth::login($this->userData, $rememberMe);
                if (request()->hasSession()) {
                    request()->session()->regenerate();
                }

                event(new UserLoggedInEvent(me()));

                $returnPath = $this->sanitizeReturnPath($this->returnTo)
                    ?? route('user.desktop.index');

                return redirect()->to($returnPath);
            }
            else{
                $this->addError('authCreds.login', __('auth.failed'));
            }
        }
    }

    private function sanitizeReturnPath($value): ?string
    {
        if (! is_string($value)
            || $value === ''
            || strlen($value) > self::MAX_RETURN_TO_LENGTH
            || ! str_starts_with($value, '/')
            || str_starts_with($value, '//')
            || preg_match('/[\\\\\x00-\x1F\x7F]/', $value)) {
            return null;
        }

        $path = parse_url($value, PHP_URL_PATH);
        if (! is_string($path) || $path === '' || ! str_starts_with($path, '/')) {
            return null;
        }

        // Reject encoded separators and control characters, including double-encoded
        // variants that may be decoded by a proxy or a later routing layer.
        $decodedPath = $path;
        while (true) {
            if (str_starts_with($decodedPath, '//')
                || str_contains($decodedPath, '\\')
                || preg_match('/[\x00-\x1F\x7F]/', $decodedPath)
                || preg_match('/%(?:2f|5c|0[0-9a-f]|1[0-9a-f]|7f)/i', $decodedPath)) {
                return null;
            }

            $nextPath = rawurldecode($decodedPath);
            if ($nextPath === $decodedPath) {
                break;
            }

            $decodedPath = $nextPath;
        }

        return $value;
    }
}
