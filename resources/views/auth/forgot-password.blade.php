@extends('layouts.auth')

@section('title', 'Forgot Password — CampusNotes')
@section('description', 'Request a link to reset your CampusNotes password.')

@section('content')
    <div class="auth-card glow">
        <div class="frame">
            <div class="frame__panel">
                <div class="auth-card__brand">
                    <x-brand />
                </div>

                <div class="auth-card__head">
                    <h1 class="auth-card__title">Reset your password</h1>
                    <p class="auth-card__sub">Enter the email you signed up with and we'll send you a link to choose a new password.</p>
                </div>

                @if (session('status'))
                    <x-notice tone="success" class="auth-card__notice" role="status">{{ session('status') }}</x-notice>
                @endif

                <form class="auth-form" method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf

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

                    <button type="submit" class="btn btn--primary btn--lg btn--block auth-form__submit">Email Reset Link</button>
                </form>

                <p class="auth-card__switch">
                    Remembered it?
                    <a href="{{ route('login') }}">Back to log in</a>
                </p>
            </div>
        </div>
    </div>
@endsection
