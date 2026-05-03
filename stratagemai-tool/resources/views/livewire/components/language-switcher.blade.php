<div class="dropdown">
    <button class="btn btn-link p-1 text-decoration-none d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="me-2">{{ $availableLocales[$currentLocale]['flag'] ?? '🌐' }}</span>
        <span class="d-none d-md-inline">{{ $availableLocales[$currentLocale]['name'] ?? __('app.language') }}</span>
        <svg class="ms-1" width="12" height="12" fill="currentColor" viewBox="0 0 24 24">
            <path d="M7 10l5 5 5-5z"/>
        </svg>
    </button>
    
    <ul class="dropdown-menu dropdown-menu-end">
        @foreach($availableLocales as $code => $locale)
            <li>
                <a 
                    href="{{ route('language.switch', $code) }}"
                    class="dropdown-item d-flex align-items-center {{ $currentLocale === $code ? 'active' : '' }}"
                >
                    <span class="me-2">{{ $locale['flag'] }}</span>
                    <span>{{ $locale['name'] }}</span>
                    @if($currentLocale === $code)
                        <svg class="ms-auto" width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                        </svg>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</div>
