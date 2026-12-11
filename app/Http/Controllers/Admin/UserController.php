<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Accounts with search by name or email.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        return view('admin.users', [
            'search' => $search,
            'users' => User::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->whereRaw("name like ? escape '!'", [$pattern])
                    ->orWhereRaw("email like ? escape '!'", [$pattern])))
                ->withCount('resources')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /**
     * Suspend or reactivate an account, or change its role. Administrators cannot change their own
     * account here, which also guarantees at least one administrator always remains.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'activate', 'make-admin', 'make-student'])],
        ]);

        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot change your own access. Ask another administrator.');
        }

        $user->forceFill(match ($validated['action']) {
            'suspend' => ['suspended_at' => now()],
            'activate' => ['suspended_at' => null],
            'make-admin' => ['role' => User::ROLE_ADMIN],
            'make-student' => ['role' => User::ROLE_STUDENT],
        })->save();

        $message = match ($validated['action']) {
            'suspend' => $user->name.' was suspended and will be signed out.',
            'activate' => $user->name.' can sign in again.',
            'make-admin' => $user->name.' is now an administrator.',
            'make-student' => $user->name.' is now a student.',
        };

        return back()->with('status', $message);
    }
}
