    <!-- Sidebar -->
    <nav class="sidebar" id="sidebarMenu">
        <!-- Logo -->
        <div class="sidebar-logo">
            <div class="d-flex align-items-center">
                <div class="logo h2 text-white my-0">
                    <i class="bi bi-shield-check pe-2"></i>
                    {{ __('app.title') }}
                    
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="sidebar-nav pt-4" id="sidebarContentWrapper">
            <ul class="nav flex-column">
                @can('dashboard.view')
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z" />
                        </svg>
                        <span>{{ __('app.dashboard') }}</span>
                    </a>
                </li>
                @endcan

                @can('keyword.view')
                <li class="nav-item">
                    <a href="{{ route('admin.keywords.management') }}" class="nav-link {{ request()->routeIs('admin.keywords.management') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                        <span>{{ __('app.keywords') }}</span>
                    </a>
                </li>
                @endcan

                @can('competitor.view')
                <li class="nav-item">
                    <a href="{{ route('admin.competitors.management') }}" class="nav-link {{ request()->routeIs('admin.competitors.management') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>{{ __('app.competitors') }}</span>
                    </a>
                </li>
                @endcan

                @can('category.view')
                <li class="nav-item">
                    <a href="{{ route('admin.categories.management') }}" class="nav-link {{ request()->routeIs('admin.categories.management') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z" />
                        </svg>
                        <span>{{ __('app.categories') }}</span>
                    </a>
                </li>
                @endcan

                @can('captured_data.view')
                <li class="nav-item">
                    <a href="{{ route('captured-data') }}" class="nav-link {{ request()->routeIs('captured-data') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                        </svg>
                        <span>{{ __('app.captured_data') }}</span>
                    </a>
                </li>
                @endcan

                @can('captured_data.view')
                <li class="nav-item">
                    <a href="{{ route('captured-data.summarization-logs.index') }}" class="nav-link {{ request()->routeIs('captured-data.summarization-logs.index') ? 'active' : '' }}">
                        <svg class="hero-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m6.75 7.5 3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0 0 21 18V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v12a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>

                        <span>{{ __('app.summarization_logs') }}</span>
                    </a>
                </li>
                @endcan

                @can('alert.view')
                <li class="nav-item">
                    <a href="{{ route('alerts') }}" class="nav-link {{ request()->routeIs('alerts') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5v-5zM4 17h5l-5 5v-5zM8 7v10a2 2 0 002 2h4a2 2 0 002-2V7a2 2 0 00-2-2H10a2 2 0 00-2 2z" />
                        </svg>
                        <span class="sidebar-text">{{ __('app.alerts') }}</span>
                    </a>
                </li>
                @endcan

                @can('report.view')
                <li class="nav-item">
                    <a href="{{ route('admin.reports.management') }}" class="nav-link {{ request()->routeIs('admin.reports.management') ? 'active' : '' }}">
                        <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span class="sidebar-text">{{ __('app.reports') }}</span>
                    </a>
                </li>
                @endcan
            </ul>

            @canany(['crawler.jobs.view'])
            <div class="nav-section pt-4">
                <div class="nav-section-title">{{ __('app.crawler.admin') }}</div>
                <ul class="nav flex-column">
                    @can('crawler.jobs.view')
                    <li class="nav-item">
                        <a href="{{ route('continuous.crawler.management') }}" class="nav-link {{ request()->routeIs('continuous.crawler.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2C8.5 2 6 4.5 6 8c0 1.5.5 3 1.5 4L12 20l4.5-8C17.5 11 18 9.5 18 8c0-3.5-2.5-6-6-6zm0 6c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 8h8M8 12h8M8 16h8" />
                            </svg>
                            <span>Crawler Management</span>
                        </a>
                    </li>
                    @endcan

                    @can('crawler.jobs.view')
                    <li class="nav-item">
                        <a href="{{ route('jobs.management') }}" class="nav-link {{ request()->routeIs('jobs.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span>Crawl Jobs</span>
                        </a>
                    </li>
                    @endcan


                </ul>
            </div>
            @endcanany
            @canany(['user.view', 'role.view', 'service.view', 'configuration.view' ])
            <div class="nav-section pt-4">
                <div class="nav-section-title">{{ __('app.administration') }}</div>
                <ul class="nav flex-column">
                    @can('user.view')
                    <li class="nav-item">
                        <a href="{{ route('admin.services.management') }}" class="nav-link {{ request()->routeIs('admin.services.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                            </svg>

                            <span class="sidebar-text">{{ __('app.services') }}</span>
                        </a>
                    </li>
                    @endcan
                    @canany(['geographic_focus.view', 'language.view', 'source_preference.view', 'source_exclusion.view', 'alert_conditions.view', 'configuration.view'])
                    <li class="nav-item">
                        <span class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.configurations.*') ? '' : 'collapsed' }}" data-bs-toggle="collapse" data-bs-target="#submenu-configuration" aria-expanded="{{ request()->routeIs('admin.configurations.*') ? 'true' : 'false' }}">
                            <div class="d-flex align-items-center gap-2">
                                <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                </svg>
                                <span>{{__('app.configurations')}}</span>
                            </div>
                            <span class="link-arrow">
                                <svg class="hero-icon collapse-arrow" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"
                                    :class="{'rotate-180': $('#submenu-configuration').hasClass('show') }">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 0 0 1.414 0L12 11.414l3.293 3.293a1 1 0 0 0 1.414-1.414l-4-4a1 1 0 0 0-1.414 0l-4 4a1 1 0 0 0 0 1.414z" clip-rule="evenodd"></path>
                                </svg>
                            </span>
                        </span>
                        <div class="multi-level {{ request()->routeIs('admin.configurations.*') ? '' : 'collapse' }}" role="list" id="submenu-configuration" aria-expanded="false" data-bs-parent="#sidebarMenu">
                            <ul class="flex-column nav gap-0">
                                @can('configuration.view')
                                <li class="nav-item">
                                    <a href="{{ route('admin.configurations.country-selector') }}" class="nav-link {{ request()->routeIs('admin.configurations.country-selector') ? 'active' : '' }}">
                                        <span class="sidebar-icon">
                                            <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-text">Sélecteur de Pays</span>
                                    </a>
                                </li>
                                @endcan
                                @can('geographic_focus.view')
                                <li class="nav-item">
                                    <a href="{{ route('admin.configurations.geographic-focuses') }}" class="nav-link {{ request()->routeIs('admin.configurations.geographic-focuses') ? 'active' : '' }}">
                                        <span class="sidebar-icon">
                                            <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12a9 9 0 0018 0A9 9 0 003 12z" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-text">{{ __('app.geographic_focuses') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('language.view')
                                <li class="nav-item">
                                    <a href="{{ route('admin.configurations.languages') }}" class="nav-link {{ request()->routeIs('admin.configurations.languages') ? 'active' : '' }}">
                                        <span class="sidebar-icon">
                                            <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h4l2 4 4-4 2 4h4" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-text">{{ __('app.languages') }}</span>
                                    </a>
                                </li>
                                @endcan
                                @can('source_preference.view')
                                <!-- <li class="nav-item">
                                        <a href="{{ route('admin.configurations.source-preferences') }}" class="nav-link {{ request()->routeIs('admin.configurations.source-preferences') ? 'active' : '' }}">
                                            <span class="sidebar-icon">
                                                <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7" />
                                                </svg>
                                            </span>
                                            <span class="sidebar-text">Source Preferences</span>
                                        </a>
                                    </li> -->
                                @endcan
                                @can('source_exclusion.view')
                                <!-- <li class="nav-item">
                                        <a href="{{ route('admin.configurations.source-exclusions') }}" class="nav-link {{ request()->routeIs('admin.configurations.source-exclusions') ? 'active' : '' }}">
                                            <span class="sidebar-icon">
                                                <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2-2-2m-6 6a8 8 0 1016 0 8 8 0 10-16 0z" />
                                                </svg>
                                            </span>
                                            <span class="sidebar-text">Source Exclusions</span>
                                        </a>
                                    </li> -->
                                @endcan
                                @can('alert_conditions.view')
                                <li class="nav-item">
                                    <a href="{{ route('admin.configurations.alert-conditions') }}" class="nav-link {{ request()->routeIs('admin.configurations.alert-conditions') ? 'active' : '' }}">
                                        <span class="sidebar-icon">
                                            <svg class="icon icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m-1-4h2a1 1 0 000-2h-2a1 1 0 00-1 1v3.095A8.001 8.001 0 003 16 8 8 0 0011.839 4H13a3 3 0 010 6z" />
                                            </svg>
                                        </span>
                                        <span class="sidebar-text">{{__('app.alert_conditions')}}</span>
                                    </a>
                                </li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                    @endcanany
                    @can('source.view')
                    <li class="nav-item">
                        <a href="{{ route('admin.sources.management') }}" class="nav-link {{ request()->routeIs('admin.sources.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                            </svg>

                            <span>{{ __('app.sources') }}</span>
                        </a>
                    </li>
                    @endcan
                    @can('user.view')
                    <li class="nav-item">
                        <a href="{{ route('admin.users.management') }}" class="nav-link {{ request()->routeIs('admin.users.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                            </svg>
                            <span>{{__('app.users')}}</span>
                        </a>
                    </li>
                    @endcan
                    @can('role.view')
                    <li class="nav-item">
                        <a href="{{ route('admin.roles.management') }}" class="nav-link {{ request()->routeIs('admin.roles.management') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>{{__('app.roles')}}</span>
                        </a>
                    </li>
                    @endcan
                </ul>
            </div>
            @endcanany
            <div class="nav-section pt-4">
                <div class="nav-section-title">{{__('app.account')}}</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a href="{{ route('profile.edit') }}" class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}">
                            <svg class="hero-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>{{__('app.profile')}}</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>