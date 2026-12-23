@extends('layouts.app')

@section('title', '419: Session expired | Dice & Pixel')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="dp-card dp-empty text-center p-5">
                    <div class="mb-3">
                        <span class="badge bg-warning bg-opacity-10 text-warning px-3 py-2 rounded-pill fw-semibold">
                            Error 419
                        </span>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Session expired</h1>
                    <p class="text-muted mb-4">
                        Your security token has expired. Please refresh the page and try submitting again.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ url()->previous() }}" class="btn btn-dp-primary">
                            <i class="bi bi-arrow-clockwise me-1"></i> Go back and retry
                        </a>
                        <a href="{{ route('home') }}" class="btn btn-outline-dp">
                            Back to home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
