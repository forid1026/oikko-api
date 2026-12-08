<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name'   => config('app.name') . ' API',
    'status' => 'ok',
    'api'    => url('/v1'),
    'admin'  => url('/admin'),
]));

// ---- Admin login (session based) ----
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [LoginController::class, 'show'])->name('login');
    Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

// ---- Admin panel ----
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/admin/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::redirect('/admin', '/admin/dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
        Route::post('editor/upload', Admin\EditorUploadController::class)->middleware('throttle:60,1')->name('editor.upload');

        // Website lists (shared CRUD: index, create, edit, toggle, bulk, drag reorder)
        $lists = [
            'sliders'            => Admin\SliderController::class,
            'projects'           => Admin\ProjectController::class,
            'project-categories' => Admin\ProjectCategoryController::class,
            'funds'              => Admin\FundController::class,
            'gallery'            => Admin\GalleryController::class,
            'team'               => Admin\TeamMemberController::class,
            'milestones'         => Admin\MilestoneController::class,
            'partners'           => Admin\PartnerController::class,
            'join-types'         => Admin\JoinTypeController::class,
            'payment-methods'    => Admin\PaymentMethodController::class,
            'impact-tiers'       => Admin\ImpactTierController::class,
            'pages'              => Admin\PageController::class,
        ];
        foreach ($lists as $uri => $controller) {
            Route::post("$uri/bulk", [$controller, 'bulk'])->name("$uri.bulk");
            Route::post("$uri/reorder", [$controller, 'reorder'])->name("$uri.reorder");
            Route::patch("$uri/{item}/toggle", [$controller, 'toggle'])->whereNumber('item')->name("$uri.toggle");
            Route::resource($uri, $controller)->except('show')->parameters([$uri => 'item'])->whereNumber('item');
        }

        // Blog (from the reference admin: schemas, scheduling)
        Route::post('blogs/bulk', [Admin\BlogController::class, 'bulk'])->name('blogs.bulk');
        Route::patch('blogs/{blog}/toggle', [Admin\BlogController::class, 'toggle'])->name('blogs.toggle');
        Route::resource('blogs', Admin\BlogController::class)->except('show');
        Route::post('blog-categories/bulk', [Admin\BlogCategoryController::class, 'bulk'])->name('blog-categories.bulk');
        Route::resource('blog-categories', Admin\BlogCategoryController::class)->parameters(['blog-categories' => 'blog_category'])->except('show');

        // Forms sent from the website
        $inbox = [
            'contacts'      => Admin\ContactMessageController::class,
            'join-requests' => Admin\JoinRequestController::class,
            'donations'     => Admin\DonationController::class,
            'subscribers'   => Admin\SubscriberController::class,
        ];
        foreach ($inbox as $uri => $controller) {
            Route::get("$uri/export", [$controller, 'export'])->name("$uri.export");
            Route::post("$uri/bulk", [$controller, 'bulk'])->name("$uri.bulk");
            Route::get($uri, [$controller, 'index'])->name("$uri.index");
            Route::get("$uri/{item}", [$controller, 'show'])->whereNumber('item')->name("$uri.show");
            Route::put("$uri/{item}", [$controller, 'update'])->whereNumber('item')->name("$uri.update");
            Route::delete("$uri/{item}", [$controller, 'destroy'])->whereNumber('item')->name("$uri.destroy");
        }

        // Settings pages: site, founder, donation
        Route::get('settings/{group}', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::get('cache', [Admin\CacheController::class, 'index'])->name('cache.index');
        Route::post('cache/clear', [Admin\CacheController::class, 'clear'])->middleware('throttle:6,1')->name('cache.clear');

        Route::get('profile', [Admin\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    });
});
