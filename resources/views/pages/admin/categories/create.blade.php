@extends('layouts.app')

@section('title', 'New Category | ' . config('app.name'))

@section('content')
{{-- US43: Create a campaign category --}}
<section id="admin-category-create">
    <header class="dp-page-header">
        <h1>New category</h1>
        <p class="dp-lead">Add a category that campaign creators can choose from.</p>
    </header>

    @include('pages.admin.categories.form', [
        'action' => route('admin.categories.store'),
        'category' => null,
        'submitLabel' => 'Create category',
    ])
</section>
@endsection
