@extends('layouts.app')

@section('title', 'Settings — CampusNotes')
@section('description', 'Manage your CampusNotes profile, theme, study preferences and password.')

@push('scripts')
    <script src="{{ asset('js/settings.js') }}" defer></script>
@endpush

@section('content')
    @php
        $profileErrors = $errors->getBag('profile');
        $preferenceErrors = $errors->getBag('preferences');
        $passwordErrors = $errors->getBag('password');
        $selectedSubjects = $preferenceErrors->any() ? array_map('intval', (array) old('subjects', [])) : $preferredSubjectIds;
        $selectedTheme = $preferenceErrors->any() ? old('theme') : $user->preferredTheme();
        $selectedSort = $preferenceErrors->any() ? old('default_sort') : $user->preferredSort();
    @endphp

    <div class="container settings">
        <header class="settings__head">
            <p class="eyebrow">Account</p>
            <h1 class="settings__title">Settings</h1>
            <p class="settings__lead">
                Manage your profile, choose how CampusNotes looks, set the subjects you study and change your password.
            </p>
        </header>

        <div class="settings__layout">
            <nav class="settings-nav" aria-label="Settings sections">
                <ul class="settings-nav__list">
                    <li>
                        <a class="settings-nav__link" href="#profile" data-settings-link aria-current="true">
                            <x-icon name="user" />
                            Profile
                        </a>
                    </li>
                    <li>
                        <a class="settings-nav__link" href="#appearance" data-settings-link>
                            <x-icon name="palette" />
                            Appearance
                        </a>
                    </li>
                    <li>
                        <a class="settings-nav__link" href="#study-preferences" data-settings-link>
                            <x-icon name="sliders" />
                            Study preferences
                        </a>
                    </li>
                    <li>
                        <a class="settings-nav__link" href="#password" data-settings-link>
                            <x-icon name="lock" />
                            Password
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="settings-forms">
                {{-- Profile ---------------------------------------------- --}}
                <form class="settings-form" method="POST" action="{{ route('settings.profile') }}" novalidate data-settings-form>
                    @csrf
                    @method('PUT')

                    <x-settings-section
                        id="profile"
                        icon="user"
                        title="Profile"
                        description="How you appear to classmates when you share notes and comment."
                    >
                        @if ($profileErrors->any())
                            <x-notice tone="error" role="alert">Your profile wasn't saved. Check the highlighted fields.</x-notice>
                        @endif

                        <div class="profile-id">
                            <span class="profile-id__avatar" aria-hidden="true">{{ $user->initials() }}</span>
                            <div>
                                <span class="profile-id__name">{{ $user->name }}</span>
                                <span class="profile-id__email">{{ $user->email }}</span>
                                <p class="profile-id__hint">
                                    {{ $user->roleLabel() }} &middot; member since {{ $user->created_at?->format('F Y') }}.
                                    Your initials are used as your avatar.
                                </p>
                            </div>
                        </div>

                        <div class="settings-grid">
                            <x-field label="Display name" for="name" :error="$profileErrors->first('name')">
                                <input
                                    class="field__input"
                                    type="text"
                                    id="name"
                                    name="name"
                                    value="{{ $profileErrors->any() ? old('name') : $user->name }}"
                                    autocomplete="name"
                                    maxlength="255"
                                    aria-describedby="name-error"
                                    @if ($profileErrors->has('name')) aria-invalid="true" @endif
                                    required
                                >
                            </x-field>

                            <x-field label="Email" for="email" :error="$profileErrors->first('email')">
                                <input
                                    class="field__input"
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ $profileErrors->any() ? old('email') : $user->email }}"
                                    autocomplete="email"
                                    inputmode="email"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    aria-describedby="email-error"
                                    @if ($profileErrors->has('email')) aria-invalid="true" @endif
                                    required
                                >
                            </x-field>

                            <x-field label="Program (optional)" for="program" hint="For example, BS Computer Science." :error="$profileErrors->first('program')">
                                <input
                                    class="field__input"
                                    type="text"
                                    id="program"
                                    name="program"
                                    value="{{ $profileErrors->any() ? old('program') : $user->program }}"
                                    autocomplete="off"
                                    maxlength="255"
                                    aria-describedby="program-hint program-error"
                                    @if ($profileErrors->has('program')) aria-invalid="true" @endif
                                >
                            </x-field>

                            <x-field label="Year level (optional)" for="year_level" :error="$profileErrors->first('year_level')">
                                @php($selectedYear = (string) ($profileErrors->any() ? old('year_level') : $user->year_level))
                                <select
                                    class="field__select"
                                    id="year_level"
                                    name="year_level"
                                    aria-describedby="year_level-error"
                                    @if ($profileErrors->has('year_level')) aria-invalid="true" @endif
                                >
                                    <option value="">Not set</option>
                                    @foreach ($yearLevels as $value => $label)
                                        <option value="{{ $value }}" @selected((string) $value === $selectedYear)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="field__select-icon" />
                            </x-field>
                        </div>

                        <div class="settings-form__actions">
                            <x-button type="submit">Save Profile</x-button>
                        </div>
                    </x-settings-section>
                </form>

                {{-- Appearance + study preferences ---------------------- --}}
                <form class="settings-form" id="preferences" method="POST" action="{{ route('settings.preferences') }}" novalidate data-settings-form>
                    @csrf
                    @method('PUT')

                    <x-settings-section
                        id="appearance"
                        icon="palette"
                        title="Appearance"
                        description="Choose dark or light. The page previews your choice straight away; save to keep it on every device."
                    >
                        @if ($preferenceErrors->any())
                            <x-notice tone="error" role="alert">{{ $preferenceErrors->first() }}</x-notice>
                        @endif

                        <fieldset>
                            <legend class="choice-group__legend">Theme</legend>

                            <div class="theme-options">
                                @foreach ($themes as $value => $label)
                                    <label class="theme-option">
                                        <input class="theme-option__input" type="radio" name="theme" value="{{ $value }}" @checked($selectedTheme === $value) data-theme-choice>
                                        <span class="theme-option__card">
                                            <span class="theme-swatch theme-swatch--{{ $value }}" aria-hidden="true">
                                                <span class="theme-swatch__bar"><i></i><i></i><i></i><b></b></span>
                                                <span class="theme-swatch__panel"><i></i><i></i><i></i></span>
                                            </span>
                                            <span class="theme-option__label">
                                                <x-icon :name="$value === 'dark' ? 'moon' : 'sun'" />
                                                {{ $label }}
                                                <span class="theme-option__check"><x-icon name="check" /></span>
                                            </span>
                                            <span class="theme-option__desc">{{ $value === 'dark' ? 'Near-black with charcoal panels. The default.' : 'Soft white surfaces for bright rooms.' }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </x-settings-section>

                    <x-settings-section
                        id="study-preferences"
                        icon="sliders"
                        title="Study preferences"
                        description="Your subjects appear as quick filters and are marked on the browse page; the default sort orders the library."
                    >
                        <fieldset>
                            <legend class="choice-group__legend">Preferred subjects</legend>

                            @if ($subjects->isEmpty())
                                <p class="choice-group__hint">No subjects have been set up yet.</p>
                            @else
                                <div class="choice-chips">
                                    @foreach ($subjects as $subject)
                                        <label class="choice-chip">
                                            <input
                                                class="choice-chip__input"
                                                type="checkbox"
                                                name="subjects[]"
                                                value="{{ $subject->id }}"
                                                @checked(in_array($subject->id, $selectedSubjects, true))
                                            >
                                            <span class="choice-chip__label">
                                                <x-icon name="check" />
                                                {{ $subject->name }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </fieldset>

                        <x-field
                            label="Default sorting"
                            for="default_sort"
                            hint="Used when you open Browse Notes without choosing a sort."
                            class="settings-pref-sort"
                            :error="$preferenceErrors->first('default_sort')"
                        >
                            <select class="field__select" id="default_sort" name="default_sort" aria-describedby="default_sort-hint default_sort-error">
                                @foreach ($sortOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($value === $selectedSort)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="field__select-icon" />
                        </x-field>

                        <div class="settings-form__actions">
                            <x-button type="submit">Save Preferences</x-button>
                        </div>
                    </x-settings-section>
                </form>

                {{-- Password --------------------------------------------- --}}
                <form class="settings-form" method="POST" action="{{ route('settings.password') }}" novalidate data-settings-form>
                    @csrf
                    @method('PUT')

                    <x-settings-section
                        id="password"
                        icon="lock"
                        title="Password"
                        description="Enter your current password to choose a new one."
                    >
                        @if ($passwordErrors->any())
                            <x-notice tone="error" role="alert">Your password wasn't changed. Check the highlighted fields.</x-notice>
                        @endif

                        <div class="settings-grid">
                            <x-field label="Current password" for="current_password" :error="$passwordErrors->first('current_password')" class="settings-grid__full">
                                <input
                                    class="field__input"
                                    type="password"
                                    id="current_password"
                                    name="current_password"
                                    autocomplete="current-password"
                                    aria-describedby="current_password-error"
                                    @if ($passwordErrors->has('current_password')) aria-invalid="true" @endif
                                    required
                                >
                            </x-field>

                            <x-field label="New password" for="new_password" hint="At least 8 characters." :error="$passwordErrors->first('password')">
                                <input
                                    class="field__input"
                                    type="password"
                                    id="new_password"
                                    name="password"
                                    autocomplete="new-password"
                                    aria-describedby="new_password-hint new_password-error"
                                    @if ($passwordErrors->has('password')) aria-invalid="true" @endif
                                    required
                                >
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
                        </div>

                        <div class="settings-form__actions">
                            <x-button type="submit">Change Password</x-button>
                        </div>
                    </x-settings-section>
                </form>
            </div>
        </div>
    </div>
@endsection
