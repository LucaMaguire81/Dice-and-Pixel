<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>500: Unexpected error | Dice & Pixel</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="dp-card dp-empty text-center p-5 bg-white">
                    <div class="mb-3">
                        <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill fw-semibold">
                            Error 500
                        </span>
                    </div>
                    <h1 class="h3 fw-bold mb-2">Something went wrong</h1>
                    <p class="text-muted mb-4">
                        An unexpected internal error occurred while processing your request. Please try again shortly.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ url('/') }}" class="btn btn-dp-primary">
                            <i class="bi bi-house-door me-1"></i> Back to home
                        </a>
                        <a href="{{ url('/campaigns') }}" class="btn btn-outline-dp">
                            Browse campaigns
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
