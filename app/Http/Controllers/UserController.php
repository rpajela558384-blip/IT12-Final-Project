<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $usersQuery = User::query();

        $search = $request->query('search');
        if (is_string($search) && trim($search) !== '') {
            $search = trim($search);
            $usersQuery->where(function ($query) use ($search): void {
                $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if (in_array($request->query('role'), ['Admin', 'Staff'], true)) {
            $usersQuery->where('role', $request->query('role'));
        }

        $status = $request->query('status');
        if (in_array($status, ['Active', 'Inactive'], true)) {
            $usersQuery->where('is_active', $status === 'Active');
        }

        $sortId = strtolower((string) $request->query('sort_id', ''));
        if (in_array($sortId, ['asc', 'desc'], true)) {
            $usersQuery->orderBy('id', $sortId);
        } else {
            $usersQuery
                ->orderBy('name')
                ->orderBy('id');
        }

        $users = $usersQuery->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('createUser', [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:users,username'],
            'role' => ['required', Rule::in(['Admin', 'Staff'])],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);
        $password = $validated['password'] ?? null;

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'password' => bcrypt($password ?: 'password123'),
            'is_active' => true,
        ]);

        return redirect()->route('users.index')->with(
            'success',
            $password
                ? __('User created.')
                : __('User created. Default password: password123'),
        );
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => ['required', Rule::in(['Admin', 'Staff'])],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ((int) $user->id === (int) Auth::id() && $user->role !== $validated['role']) {
                throw ValidationException::withMessages([
                    'role' => __('You cannot change your own role.'),
                ]);
            }

            if ($user->is_active && $user->role === 'Admin' && $validated['role'] !== 'Admin') {
                $this->ensureAnotherActiveAdminExists('role');
            }

            $user->update($validated);
        });

        return redirect()->route('users.index')->with('success', __('User updated successfully.'));
    }

    public function destroy(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            if ((int) $user->id === (int) Auth::id()) {
                throw ValidationException::withMessages([
                    'user' => __('You cannot deactivate your own account'),
                ]);
            }

            if ($user->is_active && $user->role === 'Admin') {
                $this->ensureAnotherActiveAdminExists('user');
            }

            $user->update(['is_active' => false]);
        });

        return redirect()->route('users.index')->with('success', __('User deactivated successfully.'));
    }

    public function activate(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($user->id);

            $user->update(['is_active' => true]);
        });

        return redirect()->route('users.index')->with('success', __('User activated successfully.'));
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ]);
        $password = $validated['password'] ?? null;
        $password = $password ?: 'password123';

        $user->update(['password' => bcrypt($password)]);

        return redirect()->route('users.index')->with(
            'success',
            $password === 'password123'
                ? __('Password reset to password123.')
                : __('Password updated successfully.'),
        );
    }

    private function ensureAnotherActiveAdminExists(string $errorField): void
    {
        $activeAdminIds = User::query()
            ->where('role', 'Admin')
            ->where('is_active', true)
            ->lockForUpdate()
            ->pluck('id');

        if ($activeAdminIds->count() <= 1) {
            throw ValidationException::withMessages([
                $errorField => __('The system must have at least one active Admin'),
            ]);
        }
    }
}
