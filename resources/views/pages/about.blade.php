@extends('layouts.app')

@section('title', 'About')

@section('content')
    {{-- US12 / R507 / UI02: complete description of the platform and its creators --}}
    <section id="about">
        <header class="dp-page-header">
            <h1>About Dice &amp; Pixel</h1>
            <p class="dp-lead">
                Dice &amp; Pixel is a crowdfunding platform for the independent game community.
                It gives small studios and solo developers a place to present their projects,
                raise the money they need to finish them, and keep their audience close while
                the game is being built.
            </p>
        </header>

        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <section class="dp-card dp-card-body h-100" aria-labelledby="about-mission">
                    <h2 id="about-mission" class="dp-section-title">Our mission</h2>
                    <p>
                        Most independent games never leave the prototype stage because funding is hard
                        to find and publishing deals are out of reach. Dice &amp; Pixel closes that gap:
                        creators publish a campaign with a goal and a deadline, and the community decides
                        which projects deserve to move forward.
                    </p>
                    <p class="mb-0">
                        Support does not have to be money. Backers can also follow a campaign, leave a
                        comment, or boost it on social media, which helps unknown projects reach the
                        people who will love them.
                    </p>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="dp-card dp-card-body h-100" aria-labelledby="about-how">
                    <h2 id="about-how" class="dp-section-title">How it works</h2>
                    <ol class="mb-0">
                        <li class="mb-2">
                            <strong>Create a campaign.</strong> The creator describes the game, sets a
                            funding goal, picks a deadline and pays the opening fee to activate it.
                        </li>
                        <li class="mb-2">
                            <strong>Gather support.</strong> Backers contribute money or non-monetary
                            support, follow the campaign and comment on its progress.
                        </li>
                        <li class="mb-2">
                            <strong>Keep everyone posted.</strong> Creators publish updates that reach
                            every follower through the notification system.
                        </li>
                        <li>
                            <strong>Reach the goal.</strong> If the goal is met before the deadline the
                            campaign succeeds; otherwise it closes as unsuccessful.
                        </li>
                    </ol>
                </section>
            </div>
        </div>

        <section class="dp-section" aria-labelledby="about-team">
            <h2 id="about-team" class="dp-section-title">Who we are</h2>
            <p class="dp-lead">
                Dice &amp; Pixel was designed and built by four students of the Bachelor's
                degree in Informatics and Computing Engineering, with each member owning a
                different area of the platform.
            </p>

            <div class="dp-team-grid">
                @foreach ($creators as $creator)
                    <article class="card dp-card dp-team-card">
                        <div class="card-body">
                            <div class="dp-team-avatar">{{ strtoupper(mb_substr($creator['name'], 0, 1)) }}</div>
                            <h3 class="h5">{{ $creator['name'] }}</h3>
                            <p class="dp-role">{{ $creator['role'] }}</p>
                            <p class="dp-meta mb-0">{{ $creator['area'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="dp-card dp-card-body" aria-labelledby="about-project">
            <h2 id="about-project" class="dp-section-title">The project</h2>
            <p class="mb-0">
                This platform is being developed for the Databases and Web Applications
                Laboratory (LBAW) course, offered by the Faculty of Engineering of the
                University of Porto (FEUP) in partnership with the Faculty of Sciences of the
                University of Porto (FCUP), in the 2026/27 academic year, by group 2644.
            </p>
        </section>
    </section>
@endsection
