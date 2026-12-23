@extends('layouts.app')

@section('title', 'Manage Categories | ' . config('app.name'))

@section('content')
{{-- US43 / UI15: Manage campaign categories --}}
<section id="admin-categories">
    <header class="dp-page-header d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <h1 class="mb-1">Manage categories</h1>
            <p class="dp-lead mb-0">
                Keep the campaign catalogue organised. A category can only be deleted once no campaign uses it.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-dp-primary" href="{{ route('admin.categories.create') }}">
                <i class="bi bi-plus-lg me-1"></i>New category
            </a>
            <a class="btn btn-outline-dp" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2 me-1"></i>Dashboard
            </a>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <p class="dp-meta">
        Showing {{ $categories->firstItem() ?? 0 }}-{{ $categories->lastItem() ?? 0 }}
        of {{ number_format($categories->total()) }} categories
    </p>

    @if ($categories->isEmpty())
        <div class="dp-empty">
            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
            <p class="mb-0">There are no categories yet. Create the first one to organise campaigns.</p>
        </div>
    @else
        <div class="dp-table-wrap">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Category</th>
                            <th scope="col">Description</th>
                            <th scope="col">Campaigns</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td class="text-break" style="max-width: 30rem;">
                                    {{ $category->description ?: 'N/A' }}
                                </td>
                                <td>
                                    @if ($category->campaigns_count > 0)
                                        <span class="dp-badge bg-primary-subtle text-primary-emphasis">
                                            {{ $category->campaigns_count }}
                                        </span>
                                    @else
                                        <span class="dp-meta">Unused</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a
                                            class="btn btn-sm btn-outline-dp"
                                            href="{{ route('admin.categories.edit', $category->id) }}"
                                        >
                                            Edit
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.categories.destroy', $category->id) }}"
                                            data-confirm-title="Delete category?"
                                            data-confirm-message="Categories still used by campaigns cannot be deleted. This action cannot be undone."
                                            data-confirm-button="Delete Category"
                                        >
                                            <x-csrf />
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $categories->links() }}
        </div>
    @endif
</section>
@endsection
