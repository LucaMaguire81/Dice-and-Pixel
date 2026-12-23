@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <header class="mb-3">
        <h1 class="mb-1">Indie game campaigns</h1>
        <p class="dp-meta mb-0">Back independent games with a donation or a show of support.</p>
    </header>

    <nav class="nav nav-pills flex-wrap gap-2 mb-3" aria-label="Campaign discovery"
         id="home-discovery" data-ajax-filter-nav data-ajax-filter-target="home-results" data-ajax-filter-sync="home-discovery">
        @foreach ($modes as $key => $label)
            <a class="btn btn-sm {{ $mode === $key ? 'btn-dp-primary' : 'btn-outline-dp' }}"
                data-ajax-filter-link href="{{ route('home', $key === 'active' ? [] : ['view' => $key]) }}"
                @if ($mode === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        <a class="btn btn-sm btn-outline-dp ms-md-auto" href="{{ route('campaigns.index') }}">View all campaigns <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </nav>

    <div id="home-results" aria-live="polite">
        <section id="{{ $mode }}-campaigns" aria-labelledby="{{ $mode }}-campaigns-title">
            <h2 class="visually-hidden" id="{{ $mode }}-campaigns-title">{{ $modes[$mode] }}</h2>
            @if ($campaigns->isEmpty())
                <div class="dp-empty">
                    <i class="bi bi-inbox fs-3 d-block mb-2" aria-hidden="true"></i>
                    <p class="mb-0">There are no active campaigns right now. Please check back later.</p>
                </div>
            @else
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
                    @foreach ($campaigns as $campaign)
                        <x-campaign-card :campaign="$campaign" />
                    @endforeach
                </div>
                @if ($mode === 'active')
                    <div class="mt-4">{{ $campaigns->links() }}</div>
                @endif
            @endif
        </section>
    </div>
@endsection
