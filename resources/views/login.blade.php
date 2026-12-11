@extends('layouts.auth')

@section('title', 'Log In — CampusNotes')
@section('description', 'Log in to CampusNotes to find and share notes for your courses.')

@section('content')
    <div class="auth-card glow">
        <div class="frame">
            <div class="frame__panel">
                <div class="auth-card__brand">
                    <x-brand />
                </div>

                <div class="auth-card__head">
                    <h1 class="auth-card__title">Welcome back</h1>
                    <p class="auth-card__sub">Log in to find and share notes for your courses.</p>
                </div>

                @if (session('status'))
                    <x-notice tone="success" class="auth-card__notice" role="status">{{ session('status') }}</x-notice>
                @endif

                <form
                    class="auth-form"
                    method="POST"
                    action="{{ route('login.attempt') }}"
                    novalidate
                    data-login-form
                >
                    @csrf

                    <div class="notice notice--error" role="alert" data-login-alert hidden>
                        <x-icon name="alert-circle" data-alert-icon="error" />
                        <x-icon name="info" data-alert-icon="preview" hidden />
                        <p data-login-alert-text></p>
                    </div>

                    <x-field label="Email" for="email" :error="$errors->first('email')">
                        <input
                            class="field__input"
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="you@example.edu"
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
                        label="Password"
                        for="password"
                        control-class="field__control--password"
                        :error="$errors->first('password')"
                    >
                        <input
                            class="field__input"
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            aria-describedby="password-error"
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

                    <div class="auth-form__row">
                        <label class="checkbox">
                            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Remember me</span>
                        </label>

                        <a href="{{ route('password.request') }}" class="auth-form__link">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn btn--primary btn--lg btn--block auth-form__submit" data-login-submit>
                        <span class="btn__spinner" aria-hidden="true"></span>
                        <span data-login-submit-label>Log In</span>
                    </button>
                </form>

                <p class="auth-card__switch">
                    New to CampusNotes?
                    <a href="{{ route('register') }}">Create an account</a>
                </p>
            </div>
        </div>
    </div>
@endsection
