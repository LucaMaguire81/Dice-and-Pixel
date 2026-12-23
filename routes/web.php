<?php

use App\Http\Controllers\AccountAppealController;
use App\Http\Controllers\AdminAppealController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CampaignCollaboratorController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignMediaController;
use App\Http\Controllers\CampaignSearchController;
use App\Http\Controllers\CampaignUpdateController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlatformSupportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Home (US11)
Route::get('/', [HomeController::class, 'index'])->name('home');

// Platform Support Donations - US49 (Innovation)
Route::get('/support-platform', [PlatformSupportController::class, 'show'])->name('platform.support');
Route::middleware('auth')
    ->post('/support-platform/donate', [ContributionController::class, 'storePlatformDonation'])
    ->name('platform.support.donate');

// Static pages (US12-US15)
Route::get('/about', [StaticPageController::class, 'about'])->name('about');
Route::get('/features', [StaticPageController::class, 'features'])->name('features');
Route::get('/faq', [StaticPageController::class, 'faq'])->name('faq');
Route::get('/contacts', [StaticPageController::class, 'contacts'])->name('contacts');

// Campaigns - M03: US21 (R301, R302), US32 (R303, R304), US33 (R305), US34 (R306), Catalogue (R202), My Campaigns (R307) and Details (R203)
Route::middleware('auth')->controller(CampaignController::class)->group(function () {
    Route::get('/campaigns/create', 'create')->name('campaigns.create');
    Route::post('/campaigns', 'store')->name('campaigns.store');
    Route::get('/campaigns/{campaign}/edit', 'edit')->whereNumber('campaign')->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', 'update')->whereNumber('campaign')->name('campaigns.update');
    Route::delete('/campaigns/{campaign}', 'destroy')->whereNumber('campaign')->name('campaigns.destroy');
    Route::put('/campaigns/{campaign}/archive', 'archive')->whereNumber('campaign')->name('campaigns.archive');
    Route::post('/campaigns/{campaign}/updates', 'storeUpdate')->whereNumber('campaign')->name('campaigns.updates.store');
    Route::get('/campaigns/{campaign}/opening-fee', 'showOpeningFee')->whereNumber('campaign')->name('campaigns.openingFee.show');
    Route::post('/campaigns/{campaign}/opening-fee', 'payOpeningFee')->whereNumber('campaign')->name('campaigns.openingFee.pay');
    Route::get('/campaigns/{campaign}/backers', 'backers')->whereNumber('campaign')->name('campaigns.backers');
    Route::get('/users/{user}/campaigns', 'userCampaigns')->whereNumber('user')->name('users.campaigns');
});

// Campaign Media - M03: US35
Route::middleware('auth')->controller(CampaignMediaController::class)->group(function () {
    Route::get('/campaigns/{campaign}/media', 'index')
        ->whereNumber('campaign')
        ->name('campaigns.media.index');
    Route::post('/campaigns/{campaign}/media', 'store')
        ->whereNumber('campaign')
        ->name('campaigns.media.store');
    Route::delete('/campaigns/{campaign}/media/{media}', 'destroy')
        ->whereNumber(['campaign', 'media'])
        ->name('campaigns.media.destroy');
});

// Campaign Collaborators - M03: US39
Route::middleware('auth')->controller(CampaignCollaboratorController::class)->group(function () {
    Route::get('/campaigns/{campaign}/collaborators', 'index')
        ->whereNumber('campaign')
        ->name('campaigns.collaborators.index');
    Route::post('/campaigns/{campaign}/collaborators', 'store')
        ->whereNumber('campaign')
        ->name('campaigns.collaborators.store');
    Route::delete('/campaigns/{campaign}/collaborators/{user}', 'destroy')
        ->whereNumber(['campaign', 'user'])
        ->name('campaigns.collaborators.destroy');
});

// Campaign discovery - M02: US18 (R205) and US19 (R202).
// Search, filtering and sorting are unified on /campaigns.
Route::get('/campaigns', [CampaignSearchController::class, 'index'])->name('campaigns.index');
Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])
    ->whereNumber('campaign')
    ->name('campaigns.show');

Route::get('/api/campaigns', [CampaignSearchController::class, 'apiIndex'])->name('api.campaigns.index');

// Contributions - M04: US22 (R401, R402, R408), US23, US27 (R406) & M03: US36
Route::middleware('auth')->controller(ContributionController::class)->group(function () {
    Route::get('/users/{user}/contributions', 'index')->whereNumber('user')->name('users.contributions');
    Route::get('/users/{user}/campaigns/contributions', 'creatorIndex')
        ->whereNumber('user')
        ->name('users.campaigns.contributions');
    Route::post('/contributions/{contribution}/visibility', 'toggleVisibility')
        ->whereNumber('contribution')
        ->name('contributions.visibility');
    Route::post('/campaigns/{campaign}/contributions', 'storeMonetary')
        ->whereNumber('campaign')
        ->name('campaigns.contributions.store');
    // US47: Stripe redirects the browser here after a payment attempt.
    Route::get('/campaigns/{campaign}/contributions/complete', 'complete')
        ->whereNumber('campaign')
        ->name('campaigns.contributions.complete');
    Route::post('/campaigns/{campaign}/contributions/non-monetary', 'storeNonMonetary')
        ->whereNumber('campaign')
        ->name('campaigns.contributions.nonMonetary');
});

Route::get('/api/campaigns/{campaign}/contributions', [ContributionController::class, 'apiIndex'])
    ->whereNumber('campaign')
    ->name('api.campaigns.contributions');

// US47: Stripe webhook. Public and CSRF-exempt; authenticity is the signature.
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

// Follows - M04: US24 (R404, R405) and US28 (R407)
Route::middleware('auth')->controller(FollowController::class)->group(function () {
    Route::post('/campaigns/{campaign}/follow', 'store')
        ->whereNumber('campaign')
        ->name('campaigns.follow');
    Route::post('/campaigns/{campaign}/unfollow', 'destroy')
        ->whereNumber('campaign')
        ->name('campaigns.unfollow');
    Route::get('/users/{user}/following', 'index')->whereNumber('user')->name('users.following');
    Route::put('/users/{user}/following/digest', 'updateDigestPreference')->whereNumber('user')->name('users.following.digest');
});

// Profile - M01: US29 (R106, R107, R108), US30 (R109) & US49 supporter skin switcher
Route::middleware('auth')->controller(ProfileController::class)->group(function () {
    Route::get('/users/{user}', 'show')->whereNumber('user')->name('users.show');
    Route::get('/users/{user}/edit', 'edit')->whereNumber('user')->name('users.edit');
    Route::put('/users/{user}', 'update')->whereNumber('user')->name('users.update');
    Route::patch('/users/{user}/supporter-theme', 'updateSupporterTheme')
        ->whereNumber('user')
        ->name('users.supporterTheme');
    Route::delete('/users/{user}', 'destroy')->whereNumber('user')->name('users.destroy');
});

// Administration - M05: US41 (R501-R504)
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->controller(AdminController::class)
    ->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/campaigns', 'campaigns')->name('campaigns.index');
        Route::put('/campaigns/{campaign}/status', 'moderate')
            ->whereNumber('campaign')
            ->name('campaigns.status');
        Route::delete('/campaigns/{campaign}', 'destroy')
            ->whereNumber('campaign')
            ->name('campaigns.delete');
    });

// Administration - M05: US43 Manage campaign categories
Route::middleware(['auth', 'admin'])
    ->prefix('admin/categories')
    ->name('admin.categories.')
    ->controller(AdminCategoryController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{category}/edit', 'edit')
            ->whereNumber('category')
            ->name('edit');
        Route::put('/{category}', 'update')
            ->whereNumber('category')
            ->name('update');
        Route::delete('/{category}', 'destroy')
            ->whereNumber('category')
            ->name('destroy');
    });

// Authentication
Route::controller(LoginController::class)->group(function () {
    Route::get('/login', 'showLoginForm')->name('login');
    Route::post('/login', 'authenticate');
});

// US07: public suspension appeal form. The POST is rate-limited and CSRF protected.
Route::controller(AccountAppealController::class)->group(function () {
    Route::get('/appeal', 'create')->name('appeals.create');
    Route::post('/appeal', 'store')
        ->middleware('throttle:5,1')
        ->name('appeals.store');
});

Route::controller(LogoutController::class)->group(function () {
    Route::post('/logout', 'logout')->name('logout');
});

Route::controller(RegisterController::class)->group(function () {
    Route::get('/register', 'showRegistrationForm')->name('register');
    Route::post('/register', 'register');
});

// US03: Google OAuth sign-up. The redirect is rate limited so a session
// cannot be flooded with consent requests.
Route::controller(GoogleController::class)
    ->prefix('auth/google')
    ->name('auth.google.')
    ->group(function () {
        Route::get('/redirect', 'redirect')
            ->middleware('throttle:10,1')
            ->name('redirect');
        Route::get('/callback', 'callback')->name('callback');
    });

// Password recovery - US05
Route::controller(ForgotPasswordController::class)->group(function () {
    Route::get('/forgot-password', 'showLinkRequestForm')->name('password.request');
    Route::post('/forgot-password', 'sendResetLinkEmail')->name('password.email');
});

Route::controller(ResetPasswordController::class)->group(function () {
    Route::get('/reset-password/{token}', 'showResetForm')->name('password.reset');
    Route::post('/reset-password', 'reset')->name('password.update');
});

// Administration - M05: US42 (R505, R506) Report review
Route::middleware(['auth', 'admin'])
    ->prefix('admin/reports')
    ->name('admin.reports.')
    ->group(function () {
        Route::get('/', [AdminReportController::class, 'index'])
            ->name('index');
        Route::post('/{report}', [AdminReportController::class, 'review'])
            ->whereNumber('report')
            ->name('review');
    });

// US07 (ADM): suspension and ban appeal review
Route::middleware(['auth', 'admin'])
    ->prefix('admin/appeals')
    ->name('admin.appeals.')
    ->controller(AdminAppealController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{appeal}/review', 'review')
            ->whereNumber('appeal')
            ->name('review');
    });

// Administration - user account management (search, view, create, edit)
Route::middleware(['auth', 'admin'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->controller(AdminUserController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}', 'show')->whereNumber('user')->name('show');
        Route::get('/{user}/edit', 'edit')->whereNumber('user')->name('edit');
        Route::put('/{user}', 'update')->whereNumber('user')->name('update');
        Route::post('/{user}/block', 'block')->whereNumber('user')->name('block');
        Route::post('/{user}/unblock', 'unblock')->whereNumber('user')->name('unblock');
        Route::delete('/{user}', 'destroy')->whereNumber('user')->name('delete');
    });

// Comments - US25 (R403, R409) and US37 (creator view)
Route::middleware('auth')->controller(CommentController::class)->group(function () {
    Route::post('/campaigns/{campaign}/comments', 'store')
        ->whereNumber('campaign')
        ->name('campaigns.comments.store');

    // US37: comments posted on the authenticated creator's campaigns.
    Route::get('/users/{user}/comments', 'creatorIndex')
        ->whereNumber('user')
        ->name('users.comments');
});

Route::get('/api/campaigns/{campaign}/comments', [CommentController::class, 'apiIndex'])
    ->whereNumber('campaign')
    ->name('api.campaigns.comments');

// Campaign updates feed - US38: updates from campaigns the user participates in
Route::middleware('auth')
    ->get('/users/{user}/updates', [CampaignUpdateController::class, 'index'])
    ->whereNumber('user')
    ->name('users.updates');
// Reports - US26
Route::middleware('auth')->controller(ReportController::class)->group(function () {
    Route::post('/campaigns/{campaign}/reports', 'store')
        ->whereNumber('campaign')
        ->name('campaigns.reports.store');
});

// Notifications - US45 & US46
Route::middleware('auth')->controller(NotificationController::class)->group(function () {
    Route::get('/users/{user}/notifications', 'index')
        ->whereNumber('user')
        ->name('users.notifications');
    Route::get('/api/users/{user}/notifications', 'apiIndex')
        ->whereNumber('user')
        ->name('api.users.notifications');
    Route::post('/notifications/{notification}/read', 'markAsRead')
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::post('/users/{user}/notifications/read-all', 'markAllAsRead')
        ->whereNumber('user')
        ->name('users.notifications.readAll');
});
