<?php

namespace App\Livewire\Admin\Auth;

use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class Login extends Component
{
    public $authCreds;

    public function mount()
    {
        $this->authCreds = [
            'login' => '',
            'password' => '',
        ];
    }

    public function submitForm()
    {
        $this->validate([
            'authCreds.login' => ['required', 'string', 'max:62'],
            'authCreds.password' => ['required', 'string', 'max:62'],
        ], attributes: [
            'authCreds.login' => __('auth.login_or_email'),
            'authCreds.password' => __('auth.enter_password'),
        ]);

        $login = $this->authCreds['login'];
        $userData = User::where(fn ($query) => $query->where('email', $login)->orWhere('username', $login))
            ->whereIn('role', [UserRole::ROOT, UserRole::ADMIN, UserRole::MODERATOR])
            ->where('status', UserStatus::ACTIVE)->first();

        if(! $userData || ! Hash::check($this->authCreds['password'], $userData->password)) {
            $this->addError('authCreds.login', __('auth.failed'));

            return false;
        }

        Auth::login($userData);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return redirect()->route($userData->can('admin.dashboard.view') ? 'admin.dash.index' : 'admin.operations.index');
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }
}
