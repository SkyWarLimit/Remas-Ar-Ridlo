<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreStaffUserRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StaffUserController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLog
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'is_active', 'created_at'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'roles' => array_map(
                fn (UserRole $r): array => ['value' => $r->value, 'label' => $r->label()],
                UserRole::cases()
            ),
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function store(StoreStaffUserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request): void {
            $staff = User::create([
                'name' => trim($validated['name']),
                'email' => mb_strtolower(trim($validated['email'])),
                'password' => $validated['password'], // otomatis di-hash oleh cast 'hashed'
                'role' => $validated['role'],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->activityLog->log(
                'user.created',
                $staff,
                null,
                [
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'role' => $staff->role->value,
                    'is_active' => $staff->is_active,
                ],
                $request->user()
            );
        });

        return back()->with('success', 'Akun pengurus baru berhasil dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== UserRole::SystemAdmin->value) {
            return back()->withErrors([
                'role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.',
            ]);
        }

        DB::transaction(function () use ($user, $validated, $request): void {
            $oldValues = [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ];

            $payload = [
                'name' => trim($validated['name']),
                'email' => mb_strtolower(trim($validated['email'])),
                'role' => $validated['role'],
            ];

            $passwordChanged = false;
            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
                $passwordChanged = true;
            }

            $user->update($payload);

            $this->activityLog->log(
                'user.updated',
                $user,
                $oldValues,
                [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'password_changed' => $passwordChanged,
                ],
                $request->user()
            );
        });

        return back()->with('success', 'Data akun pengurus berhasil diperbarui.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        DB::transaction(function () use ($user, $request): void {
            $oldStatus = $user->is_active;
            $newStatus = ! $oldStatus;

            $user->update(['is_active' => $newStatus]);

            if (! $newStatus) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $this->activityLog->log(
                'user.toggled_active',
                $user,
                ['is_active' => $oldStatus],
                ['is_active' => $newStatus],
                $request->user()
            );
        });

        $label = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan dan sesinya ditutup';

        return back()->with('success', "Akun {$user->name} berhasil {$label}.");
    }
}