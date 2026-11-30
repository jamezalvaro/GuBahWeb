<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Inertia\Inertia;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AdminController extends Controller
{
    public function index()
    {
        $users = User::latest()->get();

        $totalUsers = $users->count();
        $totalPremium = $users->where('role', 'premium')->count();
        $totalAdmin = $users->where('role', 'admin')->count();
        $revenue = $totalPremium * 49000;

        return Inertia::render('Admin/Dashboard', [
            'users' => $users,
            'stats' => [
                'total' => $totalUsers,
                'premium' => $totalPremium,
                'admin' => $totalAdmin,
                'revenue' => $revenue
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', Rules\Password::defaults()],
            'role' => 'required|in:free,premium,admin'
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        return back()->with('success', 'Akun baru berhasil dibuat.');
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:free,premium,admin'
        ]);

        if ($user->id === auth()->id() && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan jabatan akun Anda sendiri.');
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('success', "Status {$user->name} berhasil diubah.");
    }

    public function destroy(User $user)
    {
        // Cegah admin menghapus dirinya sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri dari sini.');
        }

        $nama = $user->name;
        $user->delete();

        return back()->with('success', "Akun $nama telah dihapus permanen.");
    }
}