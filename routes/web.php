<?php

use App\Http\Controllers\Admin\CertificationAdminController;
use App\Http\Controllers\Admin\SupplierAdminController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\PortalPageController;
use App\Http\Controllers\SavedSupplierController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupplierController;
use App\Models\Supplier;
use App\Support\CatalogPresentation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'can:access-admin'])
    ->group(function () {
        Route::resource('suppliers', SupplierAdminController::class)->except(['show']);
        Route::post('suppliers/{supplier}/documents', [SupplierAdminController::class, 'storeDocument'])->name('suppliers.documents.store');
        Route::post('suppliers/{supplier}/documents/bulk', [SupplierAdminController::class, 'storeDocuments'])->name('suppliers.documents.bulk');
        Route::patch('suppliers/{supplier}/verify', [SupplierAdminController::class, 'toggleVerification'])->name('suppliers.verify');
        Route::delete('suppliers/{supplier}/documents/{document}', [SupplierAdminController::class, 'destroyDocument'])->name('suppliers.documents.destroy');
        Route::post('suppliers/{supplier}/certifications', [SupplierAdminController::class, 'syncCertifications'])->name('suppliers.certifications.sync');

        Route::resource('certifications', CertificationAdminController::class)->except(['show']);
    });

Route::get('/', function () {
    return view('landing');
})->name('home');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

foreach (config('namabiz.pages') as $key => $page) {
    Route::get($page['path'], [PortalPageController::class, 'show'])
        ->defaults('page', $key)
        ->name($page['route']);
}

Route::get('/discover', [DiscoverController::class, 'index'])->name('discover.index');
Route::get('/suppliers/{supplier:slug}', [SupplierController::class, 'show'])->name('suppliers.show');
Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

Route::prefix('analytics')->group(function () {
    Route::get('/compare', [ComparisonController::class, 'index'])->name('compare.index');
    Route::get('/compare/download-pdf', [ComparisonController::class, 'downloadPdf'])
        ->middleware('ensure.premium')
        ->name('compare.download');
});

Route::middleware('auth')->group(function () {
    Route::get('/saved-suppliers', [SavedSupplierController::class, 'index'])->name('saved.index');
    Route::post('/suppliers/{supplier}/save', [SavedSupplierController::class, 'toggle'])->name('suppliers.save');
    Route::delete('/saved-suppliers/{savedSupplier}', [SavedSupplierController::class, 'destroy'])->name('saved.destroy');

    Route::get('/upgrade', [SubscriptionController::class, 'show'])->name('upgrade');
    Route::post('/upgrade/checkout', [SubscriptionController::class, 'checkout'])->name('upgrade.checkout');

    Route::post('/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    })->name('logout');
});

Route::get('dashboard', function () {
    $user = auth()->user();
    $savedCount = $user->savedSuppliers()->count();
    $savedSuppliers = $user->savedSuppliers()
        ->with('supplier')
        ->latest()
        ->limit(4)
        ->get()
        ->pluck('supplier')
        ->filter()
        ->values();

    $recentIds = array_values(array_filter(array_map('intval', (array) session()->get('recently_viewed_suppliers', []))));
    $recentlyViewed = $recentIds !== []
        ? Supplier::query()
            ->whereIn('id', array_slice($recentIds, 0, 3))
            ->get()
            ->sortBy(fn (Supplier $supplier): int => (int) array_search($supplier->id, $recentIds, true))
            ->values()
        : collect();

    $recommended = Supplier::query()->orderByDesc('is_verified')->latest()->limit(3)->get();
    $preferredCategories = CatalogPresentation::categories()->take(3);

    $sessionCompareIds = array_values(array_filter(array_map('intval', (array) session()->get('compared_suppliers', []))));
    $compareSuppliers = $sessionCompareIds !== []
        ? Supplier::whereIn('id', array_slice($sessionCompareIds, 0, 4))->get()
        : collect();

    return view('dashboard', compact(
        'savedSuppliers',
        'savedCount',
        'recentlyViewed',
        'recommended',
        'preferredCategories',
        'compareSuppliers'
    ));
})->middleware(['auth'])->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
