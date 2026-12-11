@extends('layouts.app')

@section('title', 'Upload a Note — CampusNotes')
@section('description', 'Share lecture notes, a reviewer or a study guide with your classmates.')

@section('content')
    <div class="container page page--narrow">
        <a href="{{ route('notes.index') }}" class="page__back">
            <x-icon name="arrow-left" />
            Back to notes
        </a>

        <header class="page-head">
            <p class="eyebrow">Share</p>
            <h1 class="page-head__title">Upload a note</h1>
            <p class="page-head__lead">Pass on what helped you study. Classmates who are signed in can find, preview and download it.</p>
        </header>

        @if ($errors->any())
            <x-notice tone="error" class="page__notice" role="alert">
                Your note wasn't uploaded. {{ $errors->count() === 1 ? 'Check the highlighted field and try again.' : 'Check the highlighted fields and try again.' }}
            </x-notice>
        @endif

        <div class="frame">
            <div class="frame__panel">
                <form class="upload-form" method="POST" action="{{ route('notes.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    @include('notes._form')

                    <div class="upload-form__actions">
                        <x-button :href="route('notes.index')" variant="ghost">Cancel</x-button>
                        <x-button type="submit" icon-end="arrow-right">Upload Note</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
