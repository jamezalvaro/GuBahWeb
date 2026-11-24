<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MaterialController;
use Inertia\Inertia;
use App\Http\Controllers\IdeationController;
use App\Http\Controllers\PremiumController;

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
});

require __DIR__.'/auth.php';
