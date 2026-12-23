@extends('layouts.app')

@section('title', 'Main features')

@section('content')
    {{-- US13 / R508 / UI03: list of the main features of the platform --}}
    <section id="features">
        <header class="dp-page-header">
            <h1>Main features</h1>
            <p class="dp-lead">
                Dice &amp; Pixel brings together everything an independent game creator needs
                to fund a project and everything a backer needs to follow it from the first
                pitch to the final release.
            </p>
        </header>

        <div class="dp-feature-grid mb-4">
            @foreach ($features as $feature)
                <article class="card dp-card dp-feature-card">
                    <div class="card-body">
                        <span class="dp-feature-icon" aria-hidden="true">
                            <i class="bi {{ ['bi-compass', 'bi-search', 'bi-rocket-takeoff', 'bi-hand-thumbs-up', 'bi-bell', 'bi-chat-dots', 'bi-graph-up', 'bi-shield-check'][$loop->index % 8] }}"></i>
                        </span>
                        <h2 class="h5">{{ $feature['title'] }}</h2>
                        <p class="dp-card-text mb-0">{{ $feature['description'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="dp-card dp-card-body text-center" aria-labelledby="features-cta">
            <h2 id="features-cta" class="h4">Ready to jump in?</h2>
            <p class="dp-lead mx-auto">
                Create an account to back your first campaign, or start building your own
                project and publish it to the community.
            </p>

            @guest
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a class="btn btn-dp-primary" href="{{ route('register') }}">Create an account</a>
                    <a class="btn btn-outline-dp" href="{{ route('login') }}">Sign in</a>
                </div>
            @endguest
        </section>
    </section>
@endsection
