@extends('layouts.app')

@section('title', '403: Access denied | Dice & Pixel')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="dp-card dp-empty text-center p-5">
                    <div class="mb-3">
                        <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill fw-semibold">
                            Error 403
                        </span>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Access denied</h1>
                    <p class="text-muted mb-4">
                        You do not have permission to view this page or perform this action.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ route('home') }}" class="btn btn-dp-primary">
                            <i class="bi bi-house-door me-1"></i> Back to home
                        </a>
                        <a href="{{ route('campaigns.index') }}" class="btn btn-outline-dp">
                            Browse campaigns
                        </a>
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-outline-dp">
                                Sign in
                            </a>
                        @endguest
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
