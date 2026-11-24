<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Inertia\Inertia;

Route::middleware(['auth', 'verified'])->group(function () {
    // 1. Route Dashboard (Dilengkapi History)
    Route::get('/dashboard', function (Request $request) {
        $history = DB::table('innovations')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($item) {
                // Decode string JSON AI dari database agar siap dibaca oleh Vue
                $item->ai_response = json_decode($item->ai_response);
                return $item;
            });

        return Inertia::render('Dashboard', [
            'chatHistory' => $history
        ]);
    })->name('dashboard');

    // 2. Route Halaman Pengaturan (Settings)
    Route::get('/settings', function () {
        return Inertia::render('Settings');
    })->name('settings');

    // 3. Route Proses Ganti Nama
    Route::post('/settings/update-name', function (Request $request) {
        $request->validate(['name' => 'required|string|max:255']);
        $user = $request->user();
        $user->name = $request->name;
        $user->save();
        return back()->with('success', 'Nama berhasil diperbarui!');
    })->name('settings.update_name');

    // 1. Upload Avatar
    Route::post('/settings/avatar', function (Request $request) {
        $request->validate(['avatar' => 'required|image|max:2048']);
        $user = $request->user();
        if ($user->avatar) Storage::disk('public')->delete($user->avatar); // Hapus foto lama
        $user->avatar = $request->file('avatar')->store('avatars', 'public');
        $user->save();
        return back();
    })->name('settings.avatar');

    // 2. Endpoint Verifikasi Sandi Lama (Untuk buka gembok Email / Ganti Sandi)
    Route::post('/settings/verify-password', function (Request $request) {
        if (Hash::check($request->password, $request->user()->password)) {
            session(['password_verified' => true]); // Beri tiket akses
            return response()->json(['success' => true, 'email' => $request->user()->email]);
        }
        return response()->json(['error' => 'Sandi lama salah!'], 401);
    })->name('settings.verify_password');

    // 3. Halaman Form Ganti Sandi (Hanya bisa diakses jika sudah verifikasi)
    Route::get('/settings/change-password', function () {
        if (!session('password_verified')) return redirect()->route('settings');
        return Inertia::render('ChangePassword');
    })->name('settings.change_password');

    // 4. Proses Ganti Sandi Baru
    Route::post('/settings/change-password', function (Request $request) {
        if (!session('password_verified')) return redirect()->route('settings');
        $request->validate(['password' => 'required|min:8|confirmed']);
        
        $request->user()->update(['password' => Hash::make($request->password)]);
        session()->forget('password_verified'); // Cabut tiket akses
        return redirect()->route('dashboard'); // Kembalikan ke Dashboard
    })->name('settings.update_password');

});



Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
