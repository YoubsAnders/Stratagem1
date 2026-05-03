<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Login extends Component
{
    public $email = '';
    public $password = '';
    public $remember = false;
    
    protected $rules = [
        'email' => 'required|email',
        'password' => 'required|min:6',
    ];
    
    protected function messages()
    {
        return [
            'email.required' => __('app.email_required'),
            'email.email' => __('app.email_invalid'),
            'password.required' => __('app.password_required'),
            'password.min' => __('app.password_min_length'),
        ];
    }

    public function __invoke()
    {
        return $this->render();
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('components.layouts.auth');
    }

    public function login()
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records or your account is inactive.'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        // Update last login timestamp
        Auth::user()->update(['last_login_at' => now()]);

        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    protected function ensureIsNotRateLimited()
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey()
    {
        return Str::transliterate(Str::lower($this->email) . '|' . request()->ip());
    }
}
