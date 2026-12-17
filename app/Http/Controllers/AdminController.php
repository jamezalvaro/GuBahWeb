<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    private const ESTIMATED_TOKENS_PER_REQUEST = 650;

    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), ['users', 'transactions'], true)
            ? $request->query('tab')
            : 'users';
        $search = trim((string) $request->query('search', ''));
        $month = (string) $request->query('month', '');
        $txStatus = (string) $request->query('tx_status', 'all');

        $usersQuery = User::query()
            ->select(['id', 'name', 'email', 'role', 'status', 'avatar', 'premium_until', 'created_at']);

        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $usersQuery->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        $users = $usersQuery
            ->orderBy('name')
            ->paginate(10, ['*'], 'users_page')
            ->withQueryString();

        $transactions = null;
        $transactionError = null;
        $periodRevenue = 0;

        try {
            $txQuery = Transaction::query()
                ->with(['user:id,name,email'])
                ->select(['id', 'order_id', 'user_id', 'nominal', 'status', 'payment_type', 'paid_at', 'created_at']);

            if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $txQuery->whereBetween('created_at', [$start, $end]);
            }

            if (in_array($txStatus, ['paid', 'pending', 'failed', 'expired'], true)) {
                $txQuery->where('status', $txStatus);
            }

            $periodRevenue = (int) (clone $txQuery)->where('status', 'paid')->sum('nominal');

            $transactions = $txQuery
                ->latest('created_at')
                ->paginate(10, ['*'], 'tx_page')
                ->withQueryString();
        } catch (QueryException $e) {
            Log::error('Timeout/gagal query log transaksi admin', ['message' => $e->getMessage()]);
            $transactionError = 'Waktu tunggu basis data habis (Timeout). Silakan persempit filter tanggal Anda.';
        }

        $totalInnovations = DB::table('innovations')->count();
        $todayInnovations = DB::table('innovations')->whereDate('created_at', today())->count();

        return Inertia::render('Admin/Dashboard', [
            'users' => $users,
            'transactions' => $transactions,
            'transactionError' => $transactionError,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'month' => $month,
                'tx_status' => $txStatus,
            ],
            'stats' => [
                'total' => User::count(),
                'premium' => User::where('role', 'premium')->count(),
                'banned' => User::where('status', 'banned')->count(),
                'revenue' => (int) Transaction::where('status', 'paid')->sum('nominal'),
                'period_revenue' => $periodRevenue,
                'ai_requests_today' => $todayInnovations,
                'ai_requests_total' => $totalInnovations,
                'estimated_tokens' => $totalInnovations * self::ESTIMATED_TOKENS_PER_REQUEST,
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => 'active',
        ]);

        return back()->with('success', 'Akun baru berhasil dibuat.');
    }

public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
{
    if ($user->role === 'admin') {
        return back()->with('error', 'Tidak memiliki otorisasi untuk mengubah atau menghapus level Superadmin.');
    }

    $validated = $request->validated();

    $user->forceFill([
        'role' => $validated['role'],
        'premium_until' => $validated['role'] === 'premium'
            ? ($user->premium_until ?? now()->addDays(30))
            : null,
    ])->save();

    return back()->with('success', "Status {$user->name} berhasil diubah.");
}

public function toggleBan(User $user): RedirectResponse
{
    if ($user->role === 'admin') {
        return back()->with('error', 'Tidak memiliki otorisasi memblokir Superadmin.');
    }

    $newStatus = $user->status === 'banned' ? 'active' : 'banned';

    $user->forceFill([
        'status' => $newStatus,
    ])->save();

    $message = $newStatus === 'banned'
        ? "Akun {$user->name} berhasil diblokir."
        : "Blokir akun {$user->name} berhasil dibuka.";

    return back()->with('success', $message);
}

    public function destroy(Request $request, User $user): RedirectResponse
    {
    if ($user->role === 'admin' || $user->id === $request->user()->id) {
        return back()->with('error', 'Tidak memiliki otorisasi untuk mengubah atau menghapus level Superadmin.');
    }

    $nama = $user->name;

    try {
        DB::transaction(function () use ($user): void {
            DB::table('innovations')->where('user_id', $user->id)->delete();
            $user->delete();
        });

        return back()->with('success', "Akun {$nama} telah dihapus permanen.");
    } catch (\Throwable $e) {
        Log::error('Gagal menghapus akun pengguna', [
            'target_user_id' => $user->id,
            'message' => $e->getMessage(),
        ]);

        return back()->with('error', 'Gagal menghapus akun karena masih terhubung dengan data lain.');
    }
}}