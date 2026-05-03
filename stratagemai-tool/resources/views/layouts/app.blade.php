<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Bootstrap 5.3 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
        
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        
        <!-- Custom CSS -->
        <style>
            body {
                font-family: 'Figtree', sans-serif;
                background-color: #f8f9fa;
                overflow-x: hidden;
            }
            
            /* Top Navigation */
            .navbar-custom {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                position: fixed;
                top: 0;
                right: 0;
                left: 250px;
                z-index: 1030;
                height: 70px;
                padding: 0 2rem;
            }
            
            /* Sidebar */
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 1040;
                width: 250px;
                background: #fff;
                border-right: 1px solid #e0e6ed;
                box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            }
            
            .sidebar-header {
                padding: 1.5rem;
                border-bottom: 1px solid #e0e6ed;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
            }
            
            .sidebar-header h4 {
                margin: 0;
                font-weight: 600;
                font-size: 1.2rem;
            }
            
            .sidebar-content {
                padding: 1rem 0;
                height: calc(100vh - 90px);
                overflow-y: auto;
            }
            
            .sidebar .nav-link {
                padding: 0.75rem 1.5rem;
                color: #6c757d;
                border: none;
                font-weight: 500;
                transition: all 0.3s ease;
                display: flex;
                align-items: center;
            }
            
            .sidebar .nav-link:hover {
                background-color: #f8f9fa;
                color: #667eea;
                transform: translateX(5px);
            }
            
            .sidebar .nav-link.active {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border-radius: 0 25px 25px 0;
                margin-right: 10px;
            }
            
            .sidebar .nav-link i {
                margin-right: 10px;
                width: 20px;
                text-align: center;
            }
            
            /* Main Content */
            .main-content {
                margin-left: 250px;
                margin-top: 70px;
                min-height: calc(100vh - 70px);
                padding: 2rem;
                background-color: #f8f9fa;
            }
            
            /* Cards */
            .card {
                border: none;
                border-radius: 15px;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
                transition: all 0.3s ease;
            }
            
            .card:hover {
                transform: translateY(-5px);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            }
            
            /* User Profile in Navbar */
            .user-profile {
                display: flex;
                align-items: center;
                color: white;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                background: rgba(255,255,255,0.2);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-right: 10px;
            }
            
            /* Responsive */
            @media (max-width: 768px) {
                .sidebar {
                    transform: translateX(-100%);
                    transition: transform 0.3s ease;
                }
                
                .sidebar.show {
                    transform: translateX(0);
                }
                
                .navbar-custom {
                    left: 0;
                }
                
                .main-content {
                    margin-left: 0;
                }
            }
            
            /* Page Title */
            .page-title {
                background: white;
                border-radius: 15px;
                padding: 1.5rem;
                margin-bottom: 2rem;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            }
        </style>
        
        @livewireStyles
    </head>
    <body>
        <!-- Top Navigation -->
        <nav class="navbar navbar-custom">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-flex align-items-center">
                    <button class="btn btn-link text-white d-md-none" id="sidebarToggle">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <h5 class="mb-0 text-white d-none d-md-block">{{ __('app.title') }}</h5>
                </div>
                
                <div class="user-profile">
                    <div class="user-avatar">
                        <i class="bi bi-person"></i>
                    </div>
                    <div class="dropdown">
                        <a href="#" class="text-white text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                            {{ Auth::user()->name }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <a class="dropdown-item" href="{{ route('logout') }}"
                                       onclick="event.preventDefault(); this.closest('form').submit();">
                                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                                    </a>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h4><i class="bi bi-shield-check me-2"></i>{{__('app.title')}}</h4>
                <small class="opacity-75">{{ __('app.tagline') }}</small>
            </div>
            
            <div class="sidebar-content">
                <ul class="nav flex-column">
                    @can('dashboard.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2"></i>
                            {{ __('app.dashboard') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('keyword.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('keywords') ? 'active' : '' }}" href="{{ route('keywords') }}">
                            <i class="bi bi-tags"></i>
                            {{ __('app.keywords') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('competitor.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('competitors') ? 'active' : '' }}" href="{{ route('competitors') }}">
                            <i class="bi bi-building"></i>
                            {{ __('app.competitors') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('category.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('categories') ? 'active' : '' }}" href="{{ route('categories') }}">
                            <i class="bi bi-folder"></i>
                            {{ __('app.categories') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('captured_data.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('captured-data') ? 'active' : '' }}" href="{{ route('captured-data') }}">
                            <i class="bi bi-database"></i>
                            {{ __('app.captured_data') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('alert.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('alerts') ? 'active' : '' }}" href="{{ route('alerts') }}">
                            <i class="bi bi-bell"></i>
                            {{ __('app.alerts') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('report.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
                            <i class="bi bi-graph-up"></i>
                            {{ __('app.reports') }}
                        </a>
                    </li>
                    @endcan
                    
                    @canany(['user.view', 'role.view'])
                    <li class="nav-item">
                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                            <span>{{ __('app.administration') }}</span>
                        </h6>
                    </li>
                    @endcanany
                    
                    @can('user.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('users') ? 'active' : '' }}" href="{{ route('users') }}">
                            <i class="bi bi-people"></i>
                            {{ __('app.users') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('role.view')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('roles') ? 'active' : '' }}" href="{{ route('roles') }}">
                            <i class="bi bi-shield-check"></i>
                            {{ __('app.roles') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('admin')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('settings') ? 'active' : '' }}" href="{{ route('settings') }}">
                            <i class="bi bi-gear"></i>
                            {{ __('app.settings') }}
                        </a>
                    </li>
                    @endcan
                    
                    @can('admin')
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('profile.edit') ? 'active' : '' }}" href="{{ route('profile.edit') }}">
                            <i class="bi bi-person"></i>
                            {{ __('app.profile') }}
                        </a>
                    </li>
                    @endcan
                </ul>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Heading -->
            @isset($header)
                <div class="page-title">
                    {{ $header }}
                </div>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
        
        <!-- Bootstrap 5.3 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom JS -->
        <script>
            // Sidebar toggle for mobile
            document.getElementById('sidebarToggle')?.addEventListener('click', function() {
                document.getElementById('sidebar').classList.toggle('show');
            });
            
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', function(event) {
                const sidebar = document.getElementById('sidebar');
                const toggle = document.getElementById('sidebarToggle');
                
                if (window.innerWidth <= 768 && 
                    !sidebar.contains(event.target) && 
                    !toggle.contains(event.target)) {
                    sidebar.classList.remove('show');
                }
            });
        </script>
        
        @livewireScripts
    </body>
</html>
