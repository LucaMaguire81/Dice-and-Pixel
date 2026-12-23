@extends('layouts.app')

@section('title', 'Edit Category | ' . config('app.name'))

@section('content')
{{-- US43: Edit a campaign category --}}
<section id="admin-category-edit">
    <header class="dp-page-header">
        <h1>Edit category</h1>
        <p class="dp-lead">Update how “{{ $category->name }}” appears to campaign creators.</p>
    </header>

    @include('pages.admin.categories.form', [
        'action' => route('admin.categories.update', $category->id),
        'method' => 'PUT',
        'category' => $category,
        'submitLabel' => 'Save changes',
    ])
</section>
@endsection
