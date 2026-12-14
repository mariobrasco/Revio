<?php

use App\Http\Controllers\Admin\EscrowController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Company\TalentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Developer\PremiumController;
use App\Http\Controllers\Developer\ProjectController;
use App\Http\Controllers\Developer\WalletController;
use App\Http\Controllers\Expert\PortfolioController;
use App\Http\Controllers\Expert\ReviewController;
use App\Http\Controllers\Expert\ShowcaseController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

// Public Marketplace & Discovery
Route::get('/', [MarketplaceController::class, 'home'])->name('home');
Route::get('/browse', [MarketplaceController::class, 'browse'])->name('marketplace.browse');
Route::get('/marketplace', fn () => redirect()->route('marketplace.browse'))->name('marketplace.index');
Route::get('/bounties/{project}', [MarketplaceController::class, 'showBounty'])->name('marketplace.bounty.show');
Route::get('/experts/{user}', [MarketplaceController::class, 'showExpert'])->name('marketplace.expert.show');
Route::get('/syarat-ketentuan', [MarketplaceController::class, 'terms'])->name('legal.terms');
Route::get('/kebijakan-privasi', [MarketplaceController::class, 'privacy'])->name('legal.privacy');

// Authentication & Registration (UC-10, UC-11)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::post('/demo-login/{user}', [AuthController::class, 'demoLogin'])->name('demo.login');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Shared Expert Portfolio CV View (accessible by Expert owner, Developer reviewing claims, and Subscribed Company)
    Route::get('/portfolio/{user}', [PortfolioController::class, 'show'])->name('portfolio.show');

    // Developer Workspace (UC-01, UC-04, UC-06, UC-08, UC-12, UC-14)
    Route::prefix('developer')
        ->name('developer.')
        ->middleware('role:Developer')
        ->group(function () {
            Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
            Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
            Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
            Route::get('/browse', [ProjectController::class, 'browse'])->name('projects.browse');

            Route::post('/claims/{claim}/approve', [ProjectController::class, 'approveClaim'])->name('claims.approve');
            Route::post('/projects/{project}/validate-review', [ProjectController::class, 'validateReview'])->name('projects.validate');
            Route::post('/projects/{project}/request-revision', [ProjectController::class, 'requestRevision'])->name('projects.revise');
            Route::post('/projects/{project}/dispute', [ProjectController::class, 'raiseDispute'])->name('projects.dispute');

            Route::get('/premium', [PremiumController::class, 'index'])->name('premium.index');
            Route::post('/premium/{project}/purchase', [PremiumController::class, 'purchase'])->name('premium.purchase');

            Route::post('/wallet/top-up', [WalletController::class, 'topUp'])->name('wallet.topup');
        });

    // Expert Workspace (UC-02, UC-03, UC-05, UC-13, UC-15)
    Route::prefix('expert')
        ->name('expert.')
        ->middleware('role:Expert')
        ->group(function () {
            Route::get('/showcase', [ShowcaseController::class, 'index'])->name('showcase.index');
            Route::post('/showcase/{project}/claim', [ShowcaseController::class, 'claim'])->name('showcase.claim');
            Route::delete('/claims/{claim}', [ShowcaseController::class, 'cancelClaim'])->name('claims.cancel');

            Route::get('/claims', [ReviewController::class, 'index'])->name('claims.index');
            Route::post('/projects/{project}/reviews', [ReviewController::class, 'storeOrUpdate'])->name('reviews.save');
            Route::post('/projects/{project}/dispute', [ReviewController::class, 'raiseDispute'])->name('projects.dispute');
            Route::post('/wallet/withdraw', [ReviewController::class, 'withdraw'])->name('wallet.withdraw');

            Route::get('/portfolio', [PortfolioController::class, 'edit'])->name('portfolio.edit');
            Route::put('/portfolio', [PortfolioController::class, 'update'])->name('portfolio.update');
            Route::delete('/portfolio/pdf', [PortfolioController::class, 'deletePdf'])->name('portfolio.deletePdf');
        });

    // Company Workspace (UC-09)
    Route::prefix('company')
        ->name('company.')
        ->middleware('role:Perusahaan')
        ->group(function () {
            Route::get('/talent', [TalentController::class, 'index'])->name('talent.index');
            Route::post('/subscribe', [TalentController::class, 'subscribe'])->name('subscribe');
        });

    // Admin Workspace (UC-16, UC-17)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:Admin')
        ->group(function () {
            Route::get('/escrow', [EscrowController::class, 'index'])->name('escrow.index');
            Route::post('/escrow/{project}/resolve', [EscrowController::class, 'resolveDispute'])->name('escrow.resolve');

            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');
        });
});
