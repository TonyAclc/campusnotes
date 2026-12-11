@extends('layouts.app')

@section('title', 'Edit '.$resource->title.' — CampusNotes')

@section('content')
    <div class="container page page--narrow">
        <a href="{{ route('notes.show', $resource) }}" class="page__back">
            <x-icon name="arrow-left" />
            Back to the note
        </a>

        <header class="page-head">
            <p class="eyebrow">My uploads</p>
            <h1 class="page-head__title">Edit note</h1>
            <p class="page-head__lead">Update the details, or choose a new file to replace <strong>{{ $resource->file_name }}</strong>.</p>
        </header>

        @if ($errors->any())
            <x-notice tone="error" class="page__notice" role="alert">
                Your changes weren't saved. {{ $errors->count() === 1 ? 'Check the highlighted field and try again.' : 'Check the highlighted fields and try again.' }}
            </x-notice>
        @endif

        <div class="frame">
            <div class="frame__panel">
                <form class="upload-form" method="POST" action="{{ route('notes.update', $resource) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    @include('notes._form', ['resource' => $resource])

                    <div class="upload-form__actions">
                        <x-button :href="route('notes.show', $resource)" variant="ghost">Cancel</x-button>
                        <x-button type="submit" icon="check">Save Changes</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
