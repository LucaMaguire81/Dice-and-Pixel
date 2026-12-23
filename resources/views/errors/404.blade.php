@extends('layouts.app')

@section('title', '404: Page not found | Dice & Pixel')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="dp-card dp-empty text-center p-5">
                    <div class="mb-3">
                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill fw-semibold">
                            Error 404
                        </span>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Page not found</h1>
                    <p class="text-muted mb-4">
                        The page you are looking for may have been moved, removed, or does not exist.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ route('home') }}" class="btn btn-dp-primary">
                            <i class="bi bi-house-door me-1"></i> Back to home
                        </a>
                        <a href="{{ route('campaigns.index') }}" class="btn btn-outline-dp">
                            Explore campaigns
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
