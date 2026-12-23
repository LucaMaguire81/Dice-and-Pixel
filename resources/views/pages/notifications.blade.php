@extends('layouts.app')

@section('title', 'Notifications | ' . config('app.name'))

@section('content')
{{-- US45: Authenticated user notifications list with status and type filters --}}
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Notifications</li>
    </ol>
</nav>

<section id="notifications-page">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Notifications</h1>
            <p class="dp-lead mb-0">
                Stay updated on campaign progress, comments, contributions and moderation reports.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($unreadCount > 0)
                <form
                    method="POST"
                    action="{{ route('users.notifications.readAll', $owner->id) }}"
                    class="js-mark-all-read-form d-inline"
                >
                    <x-csrf />
                    <button type="submit" class="btn btn-dp-primary">
                        <i class="bi bi-check2-all me-1" aria-hidden="true"></i>Mark all as read
                    </button>
                </form>
            @endif
            <a class="btn btn-outline-dp" href="{{ route('users.following', $owner->id) }}">
                <i class="bi bi-bookmark-heart me-1" aria-hidden="true"></i>Following
            </a>
            <a class="btn btn-outline-dp" href="{{ route('users.campaigns', $owner->id) }}">
                <i class="bi bi-collection me-1" aria-hidden="true"></i>My Campaigns
            </a>
        </div>
    </header>

    <p class="dp-meta">
        <span id="notifications-unread-count" class="fw-semibold">{{ number_format($unreadCount) }}</span>
        unread of <span class="fw-semibold">{{ number_format($totalCount) }}</span>
        {{ $totalCount === 1 ? 'notification' : 'notifications' }}.
    </p>

    <form method="GET" action="{{ route('users.notifications', $owner->id) }}" class="dp-search-form mb-4" role="search" data-ajax-filter-form data-ajax-filter-target="notifications-results">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-4 col-lg-3">
                <label for="notifications-status" class="form-label">Status</label>
                <select id="notifications-status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="unread" @selected($selectedStatus === 'unread')>Unread</option>
                    <option value="read" @selected($selectedStatus === 'read')>Read</option>
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label for="notifications-type" class="form-label">Type</label>
                <select id="notifications-type" name="type" class="form-select">
                    <option value="">All types</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected($selectedType === $type)>{{ $typeLabels[$type] ?? $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 col-lg-4 d-flex gap-2">
                <button type="submit" class="btn btn-dp-primary">Apply filter</button>
                <a class="btn btn-outline-secondary {{ $selectedStatus !== null || $selectedType !== null ? '' : 'd-none' }}" href="{{ route('users.notifications', $owner->id) }}" data-ajax-filter-reset>
                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                </a>
            </div>
        </div>
    </form>

    <div id="notifications-results" aria-live="polite">
        @if ($notifications->isEmpty())
            <div class="dp-empty">
                <i class="bi bi-bell fs-3 d-block mb-2" aria-hidden="true"></i>
                @if ($selectedStatus !== null || $selectedType !== null)
                    <p class="mb-2">No notifications match the selected filters.</p>
                    <a class="btn btn-outline-dp btn-sm" href="{{ route('users.notifications', $owner->id) }}" data-ajax-filter-reset>Show all notifications</a>
                @else
                    <p class="mb-2">You do not have any notifications yet.</p>
                    <a class="btn btn-outline-dp btn-sm" href="{{ route('campaigns.index') }}">Browse campaigns</a>
                @endif
            </div>
        @else
        <div class="d-flex flex-column gap-3">
            @foreach ($notifications as $notification)
                @php($targetUrl = $notification->targetUrl($owner))
                <article class="card dp-card {{ $notification->is_read ? '' : 'dp-notif-unread' }}">
                    <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
                        <div class="d-flex align-items-start gap-3">
                            <span class="dp-notif-icon" aria-hidden="true">
                                <i class="bi {{ $notification->iconClass() }}"></i>
                            </span>
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="fw-semibold">{{ $notification->typeLabel() }}</span>
                                    @if ($notification->is_read)
                                        <span class="dp-badge js-notif-status-badge bg-secondary-subtle text-secondary-emphasis">Read</span>
                                    @else
                                        <span class="dp-badge js-notif-status-badge bg-primary-subtle text-primary-emphasis">Unread</span>
                                    @endif
                                </div>
                                <p class="mb-1">{{ $notification->message() }}</p>
                                <div class="d-flex flex-wrap align-items-center gap-3 dp-meta">
                                    <time datetime="{{ $notification->date?->toIso8601String() }}">
                                        {{ $notification->date?->format('Y-m-d H:i') ?? 'N/A' }}
                                    </time>
                                    @if ($targetUrl)
                                        <a href="{{ $targetUrl }}" class="fw-semibold">
                                            View details <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if (! $notification->is_read)
                            <form
                                method="POST"
                                action="{{ route('notifications.read', $notification->id) }}"
                                class="js-mark-notification-read-form"
                            >
                                <x-csrf />
                                <button type="submit" class="btn btn-sm btn-outline-dp">
                                    <i class="bi bi-check2 me-1" aria-hidden="true"></i>Mark as read
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $notifications->links() }}
        </div>
    @endif
    </div>
</section>
@endsection
