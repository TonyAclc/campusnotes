<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /**
     * Show the sign-up form.
     */
    public function register(): View
    {
        return view('register', [
            'yearLevels' => User::YEAR_LEVELS,
        ]);
    }

    /**
     * Create the account, sign the student in and take them to the notes library.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'program' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', Rule::in(array_keys(User::YEAR_LEVELS))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('notes.index')
            ->with('status', 'Welcome to CampusNotes, '.$user->name.'! Your account is ready.');
    }
}
