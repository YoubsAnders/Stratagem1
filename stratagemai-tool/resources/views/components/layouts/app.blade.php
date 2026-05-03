<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('app.title') }} - {{ $title ?? __('app.dashboard') }}</title>

    @vite(['resources/css/app.css'])

    @stack('styles')

    <style>
        .rotate-180 {
            transform: rotate(180deg);
            transition: transform 0.2s;
        }
    </style>
    @livewireStyles
</head>

<body>
    <x-layouts.navigation.sidebar />
    <main class="main-content">
        <header class="header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="btn btn-link mobile-menu-btn p-0 me-3" type="button">
                    <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        {{-- Dynamic Breadcrumbs --}}
                        @isset($breadcrumbs)
                        @foreach($breadcrumbs as $breadcrumb)
                        @if ($loop->last)
                        <li class="breadcrumb-item active" aria-current="page">
                            @if(isset($breadcrumb['icon']))
                            <svg class="hero-icon me-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $breadcrumb['icon'] }}" />
                            </svg>
                            @endif
                            {{ $breadcrumb['label'] }}
                        </li>
                        @else
                        <li class="breadcrumb-item">
                            @if(isset($breadcrumb['icon']))
                            <svg class="hero-icon me-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $breadcrumb['icon'] }}" />
                            </svg>
                            @endif
                            <a href="{{ $breadcrumb['url'] ?? '#' }}">{{ $breadcrumb['label'] }}</a>
                        </li>
                        @endif
                        @endforeach
                        @endisset
                    </ol>
                </nav>

                <div class="d-flex align-items-center gap-3">
                    <!-- Language Switcher -->
                    <div class="dropdown">
                        @livewire('components.language-switcher')
                    </div>

                    <!-- Alert Notifications -->
                    <div class="dropdown">
                        @livewire('components.alert-notifications')
                    </div>

                    <div class="dropdown user-menu">
                        <button class="btn p-0 border-0" type="button" data-bs-toggle="dropdown">
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar">{{ Str::upper(substr(auth()->user()->name, 0, 2)) }}</div>
                                <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                    <svg class="hero-icon me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    {{__('app.profile')}}
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('settings') }}">
                                    <svg class="hero-icon me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    {{__('app.settings')}}
                                </a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <a class="dropdown-item text-danger" href="{{ route('logout') }}" onclick="event.preventDefault(); this.closest('form').submit();">
                                        <svg class="hero-icon me-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                        </svg>
                                        {{__('app.logout')}}
                                    </a>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </header>

        {{$slot}}

    </main>

    @vite(['resources/js/app.js'])


    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('show');
        });

        document.addEventListener('DOMContentLoaded', function() {
            var submenu = document.getElementById('submenu-configuration');
            var arrow = submenu.closest('li').querySelector('.collapse-arrow');
            if (submenu) { // Check if submenu exists before adding listeners
                submenu.addEventListener('show.bs.collapse', function() {
                    if (arrow) arrow.classList.add('rotate-180');
                });
                submenu.addEventListener('hide.bs.collapse', function() {
                    if (arrow) arrow.classList.remove('rotate-180');
                });
            }
        });

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(e) {
            const sidebar = document.querySelector('.sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');

            if (sidebar && menuBtn && !sidebar.contains(e.target) && !menuBtn.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });

        // Auto-refresh functionality removed to prevent unwanted button rotations

        function scrollActiveSidebarItem() {
            const activeItem = document.querySelector('.nav-link.active');
            if (activeItem) {
                activeItem.scrollIntoView({
                    behavior: 'auto',
                    block: 'center',
                    inline: 'nearest'
                });
            }
        }

        // Run when the page loads
        window.addEventListener('load', scrollActiveSidebarItem);

        // Optional: Also run after a small delay (in case of dynamic content)
        setTimeout(scrollActiveSidebarItem, 100);


        document.addEventListener('livewire:init', () => {
            Livewire.on('showToast', (params) => {
                let toastContainer = document.getElementById('toast-container');
                if (!toastContainer) {
                    toastContainer = document.createElement('div');
                    toastContainer.id = 'toast-container';
                    toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
                    toastContainer.style.zIndex = '1100';
                    document.body.appendChild(toastContainer);
                }

                const toastEl = document.createElement('div');
                toastEl.className = `toast align-items-center text-white bg-${params.type || 'success'} border-0`;
                toastEl.setAttribute('role', 'alert');
                toastEl.setAttribute('aria-live', 'assertive');
                toastEl.setAttribute('aria-atomic', 'true');

                toastEl.innerHTML = `
                    <div class="d-flex">
                        <div class="toast-body">
                            ${params.message}
                        </div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('admin.close') }}"></button>
                    </div>
                `;

                toastContainer.appendChild(toastEl);

                const toast = new bootstrap.Toast(toastEl, {
                    autohide: true,
                    delay: 5000
                });
                toast.show();

                toastEl.addEventListener('hidden.bs.toast', () => {
                    toastEl.remove();
                });
            });
        });
    </script>
    @livewireScripts

    @stack('scripts')
    <livewire:shared.confirmation-modal />
</body>

</html>