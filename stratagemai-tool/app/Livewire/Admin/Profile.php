<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Illuminate\Validation\Rules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Profile extends Component
{
    use AuthorizesRequests;
    public $name;
    public $email;
    public $phone;
    public $job_title;
    public $locale;
    public $current_password;
    public $password;
    public $password_confirmation;
    public $showDeleteConfirmation = false;
    public $deletePassword;
    public $tokenName;
    public $tokens;
    public $localeChanged = false;

    public function mount()
    {
        $this->authorize('user.profile.view');
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone;
        $this->job_title = $user->job_title;
        $this->locale = $user->locale ?? 'en';
        $this->loadTokens();
    }

    public function loadTokens()
    {
        $this->tokens = Auth::user()->tokens()->orderBy('created_at', 'desc')->get();
    }

    public function updateProfile()
    {
        $this->authorize('user.profile.edit');
        $user = Auth::user();
        
        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'locale' => ['required', 'string', 'in:en,fr'],
        ]);

        // Store the previous locale to check if it changed
        $previousLocale = $user->locale;

        $user->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'job_title' => $this->job_title,
            'locale' => $this->locale,
        ]);

        // If locale changed, update the application locale and session
        if ($previousLocale !== $this->locale) {
            app()->setLocale($this->locale);
            session()->put('locale', $this->locale);
            
            // Dispatch browser event to refresh the page with new locale
            $this->dispatch('locale-changed', locale: $this->locale);
        }

        // Reset the locale changed flag
        $this->localeChanged = false;

        session()->flash('profile-updated', __('admin.profile_updated_success'));
        $this->dispatch('profile-updated');
    }

    public function updatePassword()
    {
        $this->authorize('user.profile.edit');
        $user = Auth::user();
        
        $this->validate([
            'current_password' => ['required', function ($attribute, $value, $fail) use ($user) {
                if (!Hash::check($value, $user->password)) {
                    $fail('The current password is incorrect.');
                }
            }],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($this->password),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        session()->flash('password-updated', __('admin.password_updated_success'));
        $this->dispatch('password-updated');
    }

    public function confirmDelete()
    {
        $this->showDeleteConfirmation = true;
    }

    public function cancelDelete()
    {
        $this->showDeleteConfirmation = false;
        $this->reset(['deletePassword']);
    }

    public function deleteAccount()
    {
        $this->authorize('user.profile.delete');
        $user = Auth::user();
        
        $this->validate([
            'deletePassword' => ['required', function ($attribute, $value, $fail) use ($user) {
                if (!Hash::check($value, $user->password)) {
                    $fail('The password is incorrect.');
                }
            }],
        ]);

        Auth::logout();
        $user->delete();
        
        session()->invalidate();
        session()->regenerateToken();
        
        return redirect('/');
    }

    public function createToken()
    {
        $this->authorize('user.profile.edit');
        $this->validate([
            'tokenName' => ['required', 'string', 'max:255'],
        ]);

        $token = Auth::user()->createToken($this->tokenName);
        
        session()->flash('new-token', $token->plainTextToken);

       
        $this->reset('tokenName');
        $this->loadTokens();

        $this->dispatch('showToast', message: __('admin.token_created_success'), type: 'success');
        
    }

    #[On('deleteToken')]
    public function deleteToken($tokenId)
    {
        $this->authorize('user.profile.edit');
        $token = Auth::user()->tokens()->where('id', $tokenId)->first();
        
        if ($token) {
            $token->delete();
            $this->loadTokens();
        }

        $this->dispatch('showToast', message: __('admin.token_deleted_success'), type: 'success');
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $breadcrumbs = [
            ['label' => __('app.breadcrumb.home'), 'url' => route('dashboard'), 'icon' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z'],
            ['label' => __('app.breadcrumb.profile'), 'url' => route('profile.update')],
            ['label' => __('app.breadcrumb.management')],
        ];
        return view('livewire.profile')->layout('components.layouts.app', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
