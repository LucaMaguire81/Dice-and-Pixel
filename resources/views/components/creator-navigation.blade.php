<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Campaign management">
    @foreach ([
        'users.campaigns' => 'My Campaigns',
        'campaigns.create' => 'Create Campaign',
        'users.comments' => 'Comments',
        'users.campaigns.contributions' => 'Received Contributions',
    ] as $routeName => $label)
        <a class="btn btn-sm {{ request()->routeIs($routeName) ? 'btn-dp-primary' : 'btn-outline-dp' }}"
           href="{{ route($routeName, $routeName === 'campaigns.create' ? [] : ['user' => auth()->id()]) }}"
           @if (request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
