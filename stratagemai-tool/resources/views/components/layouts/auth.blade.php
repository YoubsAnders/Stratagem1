<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.title') }}</title>

    <!-- Vite CSS Entry Point (this will now include Bootstrap, Bootstrap Icons, and your custom styles) -->
    @vite(['resources/css/app.css', 'resources/css/auth.css'])

    @livewireStyles
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="auth-card">
                    <div class="auth-header">
                        <div class="logo">
                            <i class="bi bi-shield-check"></i>
                            {{__('app.title')}}
                        </div>
                        <p class="text-muted mb-0">{{__('app.tagline')}}</p>
                    </div>
                    <div class="auth-body">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vite JS Entry Point (this will include Bootstrap JS, Alpine.js, Choices.js, Chart.js, and your app.js logic) -->
    @vite(['resources/js/app.js'])

    @livewireScripts
</body>

</html>