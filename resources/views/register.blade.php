@extends('layouts.auth')

@section('title', 'Create an Account — CampusNotes')
@section('description', 'Create a CampusNotes account to find and share notes for your courses.')

@section('content')
    <div class="auth-card glow">
        <div class="frame">
            <div class="frame__panel">
                <div class="auth-card__brand">
                    <x-brand />
                </div>

                <div class="auth-card__head">
                    <h1 class="auth-card__title">Create your account</h1>
                    <p class="auth-card__sub">Join your classmates and start sharing notes for your courses.</p>
                </div>

                @if ($errors->any())
                    <x-notice tone="error" class="auth-card__notice" role="alert">
                        {{ $errors->count() === 1 ? 'Check the highlighted field and try again.' : 'Check the highlighted fields and try again.' }}
                    </x-notice>
                @endif

                <form class="auth-form" method="POST" action="{{ route('register.store') }}" novalidate>
                    @csrf

                    <x-field label="Full name" for="name" :error="$errors->first('name')">
                        <input
                            class="field__input"
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Maya Reyes"
                            autocomplete="name"
                            aria-describedby="name-error"
                            @error('name') aria-invalid="true" @enderror
                            required
                        >
                    </x-field>

                    <x-field label="Email" for="email" :error="$errors->first('email')">
                        <input
                            class="field__input"
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.edu"
                            autocomplete="email"
                            inputmode="email"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-describedby="email-error"
                            @error('email') aria-invalid="true" @enderror
                            required
                        >
                    </x-field>

                    <div class="auth-form__pair">
                        <x-field label="Program (optional)" for="program" :error="$errors->first('program')">
                            <input
                                class="field__input"
                                type="text"
                                id="program"
                                name="program"
                                value="{{ old('program') }}"
                                placeholder="BS Computer Science"
                                aria-describedby="program-error"
                                @error('program') aria-invalid="true" @enderror
                            >
                        </x-field>

                        <x-field label="Year level (optional)" for="year_level" :error="$errors->first('year_level')">
                            <select
                                class="field__select"
                                id="year_level"
                                name="year_level"
                                aria-describedby="year_level-error"
                                @error('year_level') aria-invalid="true" @enderror
                            >
                                <option value="">Select</option>
                                @foreach ($yearLevels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('year_level') === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="field__select-icon" />
                        </x-field>
                    </div>

                    <x-field
                        label="Password"
                        for="password"
                        hint="At least 8 characters."
                        control-class="field__control--password"
                        :error="$errors->first('password')"
                    >
                        <input
                            class="field__input"
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="new-password"
                            aria-describedby="password-hint password-error"
                            @error('password') aria-invalid="true" @enderror
                            required
                        >

                        <button
                            type="button"
                            class="field__reveal"
                            data-password-toggle="password"
                            aria-controls="password"
                            aria-pressed="false"
                            aria-label="Show password"
                            hidden
                        >
                            <x-icon name="eye" data-icon-show />
                            <x-icon name="eye-off" data-icon-hide hidden />
                        </button>
                    </x-field>

                    <x-field label="Confirm password" for="password_confirmation">
                        <input
                            class="field__input"
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                        >
                    </x-field>

                    <button type="submit" class="btn btn--primary btn--lg btn--block auth-form__submit">Create Account</button>
                </form>

                <p class="auth-card__switch">
                    Already have an account?
                    <a href="{{ route('login') }}">Log in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
