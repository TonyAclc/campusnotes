<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Show the signed-in user's profile, appearance, study preferences and password forms.
     */
    public function settings(Request $request): View
    {
        $user = $request->user();

        return view('settings', [
            'user' => $user,
            'yearLevels' => User::YEAR_LEVELS,
            'themes' => User::THEMES,
            'subjects' => Subject::query()->orderBy('name')->get(),
            'preferredSubjectIds' => $user->preferredSubjects()->pluck('subjects.id')->all(),
            'sortOptions' => Resource::SORT_OPTIONS,
        ]);
    }

    /**
     * Save the name, email, program and year level.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'program' => ['nullable', 'string', 'max:255'],
            'year_level' => ['nullable', Rule::in(array_keys(User::YEAR_LEVELS))],
        ]);

        $user->update([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'program' => filled($validated['program'] ?? null) ? trim($validated['program']) : null,
            'year_level' => $validated['year_level'] ?? null,
        ]);

        return redirect()
            ->to(route('settings').'#profile')
            ->with('status', 'Your profile was saved.');
    }

    /**
     * Save the theme, preferred subjects and default browse sort.
     */
    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validateWithBag('preferences', [
            'theme' => ['required', Rule::in(array_keys(User::THEMES))],
            'default_sort' => ['required', Rule::in(array_keys(Resource::SORT_OPTIONS))],
            'subjects' => ['nullable', 'array'],
            'subjects.*' => ['integer', Rule::exists('subjects', 'id')],
        ], [
            'subjects.*.exists' => 'One of the chosen subjects no longer exists. Reload the page and try again.',
        ]);

        $user->update([
            'theme' => $validated['theme'],
            'default_sort' => $validated['default_sort'],
        ]);

        $user->preferredSubjects()->sync(array_map('intval', $validated['subjects'] ?? []));

        return redirect()
            ->to(route('settings').'#preferences')
            ->with('status', 'Your preferences were saved.');
    }

    /**
     * Change the password after confirming the current one.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Choose a new password that is different from your current one.',
        ]);

        $request->user()->update(['password' => $validated['password']]);

        // Keep this browser signed in under a fresh session ID.
        $request->session()->regenerate();

        return redirect()
            ->to(route('settings').'#password')
            ->with('status', 'Your password was changed.');
    }
}
