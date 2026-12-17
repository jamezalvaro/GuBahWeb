<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaterialController;
use Inertia\Inertia;
use App\Http\Controllers\IdeationController;
use App\Http\Controllers\PremiumController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\AdminController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');
    Route::post('/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::post('/ideation/generate', [IdeationController::class, 'generate'])->name('ideation.generate');
    Route::post('/premium/kalkulator', [PremiumController::class, 'kalkulator'])->name('premium.kalkulator');
    Route::post('/premium/export-pdf', [PremiumController::class, 'exportPdf'])->name('premium.export_pdf');
    Route::post('/premium/generate-strategy', [PremiumController::class, 'generateStrategy'])->name('premium.strategy');
    Route::get('/upgrade', [PaymentController::class, 'upgradePage'])->name('upgrade');
    Route::post('/payment/checkout', [PaymentController::class, 'checkout'])->name('payment.checkout');
    Route::get('/payment/finish', [PaymentController::class, 'finish'])->name('payment.finish');
});

Route::post('/payment/webhook', [PaymentController::class, 'webhook']);

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard'); // <-- Ubah jadi 'dashboard' saja
    Route::post('/users', [App\Http\Controllers\AdminController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}/role', [App\Http\Controllers\AdminController::class, 'updateRole'])->name('users.updateRole');
    Route::delete('/users/{user}', [App\Http\Controllers\AdminController::class, 'destroy'])->name('users.destroy');
    Route::patch('/users/{user}/toggle-ban', [AdminController::class, 'toggleBan'])->name('users.toggleBan');
});

Route::middleware(['auth', 'premium'])->prefix('premium')->name('premium.')->group(function () {
    Route::match(['get', 'post'], '/kalkulator', [PremiumController::class, 'kalkulator'])->name('kalkulator');
    Route::post('/export-pdf', [PremiumController::class, 'exportPdf'])->name('export_pdf');
    Route::post('/generate-strategy', [PremiumController::class, 'generateStrategy'])->name('strategy');
    Route::post('/calculate-hpp', [PremiumController::class, 'calculateHpp'])->name('calculate_hpp');
});

Route::post('/ideation/generate', [IdeationController::class, 'generate'])
    ->middleware('throttle:10,1')
    ->name('ideation.generate');


require __DIR__.'/auth.php';
