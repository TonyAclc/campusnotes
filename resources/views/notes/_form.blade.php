{{-- Fields shared by the upload and edit forms. $resource is null when uploading. --}}
@php($resource ??= null)

<x-field label="Title" for="title" :error="$errors->first('title')">
    <input
        class="field__input"
        type="text"
        id="title"
        name="title"
        value="{{ old('title', $resource?->title) }}"
        maxlength="150"
        placeholder="e.g. Graphs and traversals, fully worked"
        aria-describedby="title-error"
        @error('title') aria-invalid="true" @enderror
        required
    >
</x-field>

<div class="upload-form__pair">
    <x-field label="Course" for="course_id" :error="$errors->first('course_id')">
        <select
            class="field__select"
            id="course_id"
            name="course_id"
            aria-describedby="course_id-error"
            @error('course_id') aria-invalid="true" @enderror
            required
        >
            <option value="">Choose a course</option>
            @foreach ($subjects as $subject)
                @if ($subject->courses->isNotEmpty())
                    <optgroup label="{{ $subject->name }}">
                        @foreach ($subject->courses as $course)
                            <option value="{{ $course->id }}" @selected((string) old('course_id', $resource?->course_id) === (string) $course->id)>{{ $course->code }} · {{ $course->name }}</option>
                        @endforeach
                    </optgroup>
                @endif
            @endforeach
        </select>
        <x-icon name="chevron-down" class="field__select-icon" />
    </x-field>

    <x-field label="Kind" for="kind" :error="$errors->first('kind')">
        <select
            class="field__select"
            id="kind"
            name="kind"
            aria-describedby="kind-error"
            @error('kind') aria-invalid="true" @enderror
            required
        >
            <option value="">Choose a kind</option>
            @foreach ($kinds as $value => $label)
                <option value="{{ $value }}" @selected(old('kind', $resource?->kind) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-icon name="chevron-down" class="field__select-icon" />
    </x-field>
</div>

<x-field
    label="Description"
    for="description"
    hint="What does it cover, and how could it help a classmate? Up to 2,000 characters."
    :error="$errors->first('description')"
>
    <textarea
        class="field__input field__textarea"
        id="description"
        name="description"
        rows="5"
        maxlength="2000"
        aria-describedby="description-hint description-error"
        @error('description') aria-invalid="true" @enderror
        required
    >{{ old('description', $resource?->description) }}</textarea>
</x-field>

<x-field
    label="File"
    for="file"
    :hint="strtoupper(implode(', ', $allowedExtensions)).' · up to '.$maxMegabytes.' MB'"
    :error="$errors->first('file')"
>
    <input
        class="field__input field__file"
        type="file"
        id="file"
        name="file"
        accept="{{ collect($allowedExtensions)->map(fn ($extension) => '.'.$extension)->implode(',') }}"
        aria-describedby="file-hint file-error"
        @error('file') aria-invalid="true" @enderror
        required
    >
</x-field>

@if ($errors->any())
    <p class="upload-form__reselect">For security, browsers clear the chosen file after an error, so select it again before saving.</p>
@endif
