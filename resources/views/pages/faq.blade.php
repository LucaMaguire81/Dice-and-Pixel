@extends('layouts.app')

@section('title', 'FAQ')

@section('content')
    {{-- US14 / R509 / UI04: frequently asked questions and their answers --}}
    <section id="faq">
        <header class="dp-page-header">
            <h1>Frequently asked questions</h1>
            <p class="dp-lead">
                Everything you need to know about creating a campaign, backing a project and
                keeping your account safe. If your question is not here, reach us through the
                contacts page.
            </p>
        </header>

        <div class="dp-faq-list">
            @foreach ($faq as $item)
                <details class="dp-faq-item">
                    <summary>{{ $item['question'] }}</summary>
                    <p>{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
@endsection
