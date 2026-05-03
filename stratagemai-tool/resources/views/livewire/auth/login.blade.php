<form wire:submit.prevent="login">
    <div class="mb-3">
        <label for="email" class="form-label">{{ __('Email address') }}</label>
        <input type="email" class="form-control" id="email" wire:model.live="email">
        @error('email')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>
    <div class="mb-3">
        <label for="password" class="form-label">{{ __('Password') }}</label>
        <input type="password" class="form-control" id="password" wire:model.live="password">
        @error('password')
            <span class="text-danger">{{ $message }}</span>
        @enderror
    </div>
    <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="remember" wire:model.live="remember">
        <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
    </div>
    <button type="submit" class="btn btn-primary w-100" wire:loading.attr="disabled" wire:target="login">
        <span wire:loading.remove wire:target="login">{{ __('Login') }}</span>
        <span wire:loading wire:target="login">
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span> {{ __('Logging in...') }}
        </span>
    </button>
</form>
@if (session()->has('status'))
    <div class="alert alert-success mt-3" role="alert">
        {{ __(session('status')) }}
    </div>
@endif

@if (session()->has('error'))
    <div class="alert alert-danger mt-3" role="alert">
        {{ __(session('error')) }}
    </div>
@endif
