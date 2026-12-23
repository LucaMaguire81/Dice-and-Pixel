<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @auth
            <meta name="auth-user-id" content="{{ Auth::id() }}">
            @if (config('broadcasting.connections.pusher.key'))
                <meta name="pusher-key" content="{{ config('broadcasting.connections.pusher.key') }}">
                <meta name="pusher-cluster" content="{{ config('broadcasting.connections.pusher.options.cluster', 'eu') }}">
            @endif
        @endauth
        <meta name="description" content="Dice & Pixel: crowdfunding for independent game creators.">

        <title>@yield('title', config('app.name', 'Dice & Pixel'))</title>

        <!-- Styles -->
        <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
        <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.css') }}">
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @stack('styles')
    </head>
    <body class="d-flex flex-column min-vh-100">
        <a class="visually-hidden-focusable d-inline-block p-2 bg-white text-dark" href="#main-content">
            Skip to main content
        </a>
        <nav class="navbar navbar-expand-xl navbar-dark dp-navbar sticky-top">
            <div class="container-fluid px-3 px-xl-4">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                    <span class="dp-brand-mark" aria-hidden="true"><i class="bi bi-dice-5-fill"></i></span>
                    <span>Dice &amp; Pixel</span>
                </a>

                <button
                    class="navbar-toggler"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#mainNav"
                    aria-controls="mainNav"
                    aria-expanded="false"
                    aria-label="Toggle navigation"
                >
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="mainNav">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        @php($infoLinks = ['about' => 'About', 'features' => 'Features', 'faq' => 'FAQ', 'contacts' => 'Contacts'])
                        @foreach ($infoLinks as $page => $label)
                            <li class="nav-item @auth d-xl-none d-xxl-block @endauth"><a class="nav-link" href="{{ route($page) }}">{{ $label }}</a></li>
                        @endforeach
                        @auth
                            <li class="nav-item dropdown d-none d-xl-block d-xxl-none">
                                <button class="nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Info</button>
                                <ul class="dropdown-menu">
                                    @foreach ($infoLinks as $page => $label)
                                        <li><a class="dropdown-item" href="{{ route($page) }}">{{ $label }}</a></li>
                                    @endforeach
                                </ul>
                            </li>
                        @endauth
                        <li class="nav-item"><a class="nav-link" href="{{ route('campaigns.index') }}">Campaigns</a></li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('platform.support') }}">
                                <i class="bi bi-gem me-1 dp-nav-support-icon" aria-hidden="true"></i>Support Us
                            </a>
                        </li>
                    </ul>

                    <ul class="navbar-nav align-items-xl-center gap-xxl-1">
                        @guest
                            <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Sign in</a></li>
                            <li class="nav-item">
                                <a class="btn btn-dp-accent btn-sm" href="{{ route('register') }}">Sign up</a>
                            </li>
                        @endguest

                        @auth
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('users.contributions', Auth::id()) }}">My contributions</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('users.following', Auth::id()) }}">Following</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('users.campaigns', Auth::id()) }}">My Campaigns</a>
                            </li>
                            @php($unreadNotificationsCount = Auth::user()->unreadNotificationsCount())
                            <li class="nav-item">
                                <a
                                    class="nav-link d-flex align-items-center gap-1"
                                    href="{{ route('users.notifications', Auth::id()) }}"
                                    aria-label="Notifications ({{ $unreadNotificationsCount }} unread)"
                                >
                                    <i class="bi bi-bell" aria-hidden="true"></i>
                                    <span class="d-xl-none">Notifications</span>
                                    <span
                                        id="nav-notifications-badge"
                                        class="badge rounded-pill dp-notif-badge {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}"
                                    >{{ $unreadNotificationsCount }}</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-dp-accent btn-sm" href="{{ route('campaigns.create') }}">Create Campaign</a>
                            </li>
                            @if (Auth::user()->isAdmin())
                                {{-- US41 / R501: visible to administrators only --}}
                                <li class="nav-item dropdown">
                                    <a
                                        class="nav-link dropdown-toggle d-flex align-items-center gap-1"
                                        href="#"
                                        role="button"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false"
                                    >
                                        <i class="bi bi-shield-lock"></i>
                                        <span>Admin</span>
                                    </a>
                                    <ul class="dropdown-menu dropdown-menu-end shadow">
                                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.campaigns.index') }}">Manage campaigns</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.categories.index') }}">Manage categories</a></li>
                                        @if (Route::has('admin.appeals.index'))
                                            <li><a class="dropdown-item" href="{{ route('admin.appeals.index') }}">Suspension appeals</a></li>
                                        @endif
                                        <li><a class="dropdown-item" href="{{ route('admin.users.index') }}">Manage users</a></li>
                                        @if (Route::has('admin.reports.index'))
                                            <li><a class="dropdown-item" href="{{ route('admin.reports.index') }}">Reports</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                            <li class="nav-item dropdown">
                                <a
                                    class="nav-link dropdown-toggle d-flex align-items-center gap-1"
                                    href="#"
                                    role="button"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                >
                                    <i class="bi bi-person-circle"></i>
                                    <span>{{ Auth::user()->name }}</span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end shadow">
                                    <li><a class="dropdown-item" href="{{ route('users.show', Auth::id()) }}">My profile</a></li>
                                    <li><a class="dropdown-item" href="{{ route('users.edit', Auth::id()) }}">Edit profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        {{-- Logout uses POST with a CSRF token, so other sites cannot log users out --}}
                                        <form method="POST" action="{{ route('logout') }}">
                                            <x-csrf />
                                            <button type="submit" class="dropdown-item">Logout</button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </nav>

        <main id="main-content" class="flex-grow-1" tabindex="-1">
            <div class="container py-4 py-lg-5">
                {{-- Flash message set on redirect (e.g., ->withSuccess('...')) --}}
                @if (session('success'))
                    <div id="success-message" class="alert alert-success alert-dismissible fade show" role="status">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="dp-footer mt-auto py-4">
            <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <p class="mb-0 small text-secondary">
                    &copy; {{ date('Y') }} Dice &amp; Pixel &middot; LBAW group 2644
                </p>
                <nav aria-label="Footer navigation" class="d-flex flex-wrap gap-3 small">
                    <a href="{{ route('about') }}">About</a>
                    <a href="{{ route('features') }}">Features</a>
                    <a href="{{ route('faq') }}">FAQ</a>
                    <a href="{{ route('contacts') }}">Contacts</a>
                    <a href="{{ route('platform.support') }}">Support Dice &amp; Pixel</a>
                    @can('viewAny', App\Models\Report::class)
                        <a href="{{ route('admin.reports.index') }}">Admin reports</a>
                    @endcan
                </nav>
            </div>
        </footer>

        <div
            class="modal fade"
            id="dp-confirm-modal"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            aria-labelledby="dp-confirm-modal-title"
            aria-describedby="dp-confirm-modal-message"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content dp-modal">
                    <div class="modal-body text-center p-4">
                        <div class="dp-modal-icon mx-auto mb-3" aria-hidden="true">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <h2 id="dp-confirm-modal-title" class="h5 mb-2">Confirm action</h2>
                        <p id="dp-confirm-modal-message" class="dp-meta mb-4"></p>
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" id="dp-confirm-modal-submit" class="btn btn-danger">Confirm</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="dp-toast-container" class="dp-toast-container" aria-live="polite" aria-atomic="true"></div>

        <!-- Scripts -->
        <script src="{{ asset('js/bootstrap.bundle.min.js') }}" defer></script>
        @auth
            @if (config('broadcasting.connections.pusher.key'))
                <script src="{{ asset('js/pusher.min.js') }}" defer></script>
            @endif
        @endauth
        <script src="{{ asset('js/app.js') }}" defer></script>
        @stack('scripts')
    </body>
</html>
