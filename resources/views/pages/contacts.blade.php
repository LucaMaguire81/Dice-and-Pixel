@extends('layouts.app')

@section('title', 'Contacts')

@section('content')
    {{-- US15 / R510 / UI05: contacts of the platform creators --}}
    <section id="contacts">
        <header class="dp-page-header">
            <h1>Contacts</h1>
            <p class="dp-lead">
                Dice &amp; Pixel is built and maintained by a small student team. Use the
                institutional addresses below for questions about the platform, bug reports,
                partnership proposals or moderation issues.
            </p>
        </header>

        <div class="dp-team-grid mb-4">
            @foreach ($creators as $creator)
                <article class="card dp-card dp-team-card">
                    <div class="card-body">
                        <div class="dp-team-avatar">{{ strtoupper(mb_substr($creator['name'], 0, 1)) }}</div>
                        <h2 class="h5">{{ $creator['name'] }}</h2>
                        <p class="dp-role">{{ $creator['role'] }}</p>
                        <p class="mb-0">
                            <a href="mailto:{{ $creator['email'] }}">
                                <i class="bi bi-envelope me-1"></i>{{ $creator['email'] }}
                            </a>
                        </p>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="dp-card dp-card-body" aria-labelledby="contacts-project">
            <h2 id="contacts-project" class="dp-section-title">Project address</h2>
            <p class="mb-0">
                Databases and Web Applications Laboratory (LBAW)<br>
                Faculty of Engineering, University of Porto<br>
                Rua Dr. Roberto Frias, s/n, 4200-465 Porto, Portugal
            </p>
        </section>
    </section>
@endsection
