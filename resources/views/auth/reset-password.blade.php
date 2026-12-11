@extends('layouts.auth')

@section('title', 'Choose a New Password — CampusNotes')

@section('content')
    <div class="auth-card glow">
        <div class="frame">
            <div class="frame__panel">
                <div class="auth-card__brand">
                    <x-brand />
                </div>

                <div class="auth-card__head">
                    <h1 class="auth-card__title">Choose a new password</h1>
                    <p class="auth-card__sub">After saving, log in with your new password.</p>
                </div>

                <form class="auth-form" method="POST" action="{{ route('password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <x-field label="Email" for="email" :error="$errors->first('email')">
                        <input
                            class="field__input"
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $email) }}"
                            autocomplete="username"
                            inputmode="email"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-describedby="email-error"
                            @error('email') aria-invalid="true" @enderror
                            required
                        >
                    </x-field>

                    <x-field
                        label="New password"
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

                    <x-field label="Confirm new password" for="password_confirmation">
                        <input
                            class="field__input"
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                        >
                    </x-field>

                    <button type="submit" class="btn btn--primary btn--lg btn--block auth-form__submit">Save New Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection
