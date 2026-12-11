@extends('layouts.app')

@section('title', 'Subjects & Courses — CampusNotes Admin')

@section('content')
    @php
        $subjectErrors = $errors->getBag('subject');
        $courseErrors = $errors->getBag('course');
    @endphp

    <div class="container page">
        @include('admin._nav', ['title' => 'Subjects & Courses', 'lead' => 'Students pick a course when they upload. Subjects and courses that are still in use cannot be deleted.'])

        <div class="admin-columns">
            <section class="panel" aria-labelledby="add-subject-title">
                <h2 class="panel__title" id="add-subject-title">Add a subject</h2>
                <form method="POST" action="{{ route('admin.subjects.store') }}" class="stack-form" novalidate>
                    @csrf
                    <x-field label="Subject name" for="new-subject-name" :error="$subjectErrors->first('name')">
                        <input class="field__input" type="text" id="new-subject-name" name="name" value="{{ $subjectErrors->any() ? old('name') : '' }}" maxlength="100" placeholder="e.g. Physics" aria-describedby="new-subject-name-error" @if ($subjectErrors->has('name')) aria-invalid="true" @endif required>
                    </x-field>
                    <x-button type="submit" icon="check">Add Subject</x-button>
                </form>
            </section>

            <section class="panel" aria-labelledby="add-course-title">
                <h2 class="panel__title" id="add-course-title">Add a course</h2>
                @if ($subjects->isEmpty())
                    <p class="panel__empty">Add a subject first.</p>
                @else
                    <form method="POST" action="{{ route('admin.courses.store') }}" class="stack-form" novalidate>
                        @csrf
                        <x-field label="Subject" for="new-course-subject" :error="$courseErrors->first('subject_id')">
                            <select class="field__select" id="new-course-subject" name="subject_id" aria-describedby="new-course-subject-error" required>
                                <option value="">Choose a subject</option>
                                @foreach ($subjects as $subject)
                                    <option value="{{ $subject->id }}" @selected($courseErrors->any() && (string) old('subject_id') === (string) $subject->id)>{{ $subject->name }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="field__select-icon" />
                        </x-field>
                        <div class="upload-form__pair">
                            <x-field label="Course code" for="new-course-code" :error="$courseErrors->first('code')">
                                <input class="field__input" type="text" id="new-course-code" name="code" value="{{ $courseErrors->any() ? old('code') : '' }}" maxlength="20" placeholder="e.g. PHYS 1101" aria-describedby="new-course-code-error" @if ($courseErrors->has('code')) aria-invalid="true" @endif required>
                            </x-field>
                            <x-field label="Course name" for="new-course-name" :error="$courseErrors->first('name')">
                                <input class="field__input" type="text" id="new-course-name" name="name" value="{{ $courseErrors->any() ? old('name') : '' }}" maxlength="150" placeholder="e.g. Mechanics" aria-describedby="new-course-name-error" @if ($courseErrors->has('name')) aria-invalid="true" @endif required>
                            </x-field>
                        </div>
                        <x-button type="submit" icon="check">Add Course</x-button>
                    </form>
                @endif
            </section>
        </div>

        @forelse ($subjects as $subject)
            @php($subjectBag = $errors->getBag('subject_'.$subject->id))
            <section class="panel catalog-subject" aria-labelledby="subject-{{ $subject->id }}-title">
                <div class="panel__head">
                    <h2 class="panel__title" id="subject-{{ $subject->id }}-title">
                        {{ $subject->name }}
                        <span class="data-table__sub">{{ $subject->courses_count }} {{ \Illuminate\Support\Str::plural('course', $subject->courses_count) }}</span>
                    </h2>

                    <div class="inline-form">
                        <details class="disclosure" @if ($subjectBag->any()) open @endif>
                            <summary class="link-button">Rename</summary>
                            <form method="POST" action="{{ route('admin.subjects.update', $subject) }}" class="inline-form">
                                @csrf
                                @method('PUT')
                                <label class="visually-hidden" for="subject-name-{{ $subject->id }}">New name for {{ $subject->name }}</label>
                                <input class="field__input field__input--sm" type="text" id="subject-name-{{ $subject->id }}" name="name" value="{{ $subjectBag->any() ? old('name') : $subject->name }}" maxlength="100" required>
                                <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                            </form>
                            @if ($subjectBag->any())
                                <p class="field__error" role="alert">{{ $subjectBag->first('name') }}</p>
                            @endif
                        </details>

                        <form method="POST" action="{{ route('admin.subjects.destroy', $subject) }}" data-confirm="Delete the subject &quot;{{ $subject->name }}&quot;?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-button link-button--danger">Delete<span class="visually-hidden"> {{ $subject->name }}</span></button>
                        </form>
                    </div>
                </div>

                @if ($subject->courses->isEmpty())
                    <p class="panel__empty">No courses yet.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <caption class="visually-hidden">Courses in {{ $subject->name }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Course</th>
                                    <th scope="col">Notes</th>
                                    <th scope="col">Edit</th>
                                    <th scope="col"><span class="visually-hidden">Delete</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subject->courses as $course)
                                    @php($courseBag = $errors->getBag('course_'.$course->id))
                                    <tr>
                                        <td data-label="Course">
                                            <span class="data-table__strong">{{ $course->code }}</span>
                                            <span class="data-table__sub">{{ $course->name }}</span>
                                        </td>
                                        <td data-label="Notes">{{ $course->resources_count }}</td>
                                        <td data-label="Edit">
                                            <details class="disclosure" @if ($courseBag->any()) open @endif>
                                                <summary class="link-button">Edit<span class="visually-hidden"> {{ $course->code }}</span></summary>
                                                <form method="POST" action="{{ route('admin.courses.update', $course) }}" class="inline-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <label class="visually-hidden" for="course-subject-{{ $course->id }}">Subject</label>
                                                    <select class="field__select field__select--sm" id="course-subject-{{ $course->id }}" name="subject_id">
                                                        @foreach ($subjects as $option)
                                                            <option value="{{ $option->id }}" @selected($option->id === $course->subject_id)>{{ $option->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <label class="visually-hidden" for="course-code-{{ $course->id }}">Course code</label>
                                                    <input class="field__input field__input--sm" type="text" id="course-code-{{ $course->id }}" name="code" value="{{ $courseBag->any() ? old('code') : $course->code }}" maxlength="20" required>
                                                    <label class="visually-hidden" for="course-name-{{ $course->id }}">Course name</label>
                                                    <input class="field__input field__input--sm" type="text" id="course-name-{{ $course->id }}" name="name" value="{{ $courseBag->any() ? old('name') : $course->name }}" maxlength="150" required>
                                                    <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                                                </form>
                                                @if ($courseBag->any())
                                                    <p class="field__error" role="alert">{{ $courseBag->first() }}</p>
                                                @endif
                                            </details>
                                        </td>
                                        <td data-label="Delete">
                                            <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" data-confirm="Delete the course {{ $course->code }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="link-button link-button--danger">Delete<span class="visually-hidden"> {{ $course->code }}</span></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @empty
            <div class="empty-state">
                <span class="icon-tile icon-tile--blue"><x-icon name="layers" /></span>
                <h2 class="empty-state__title">No subjects yet</h2>
                <p class="empty-state__text">Add one above, or run <code>php artisan db:seed</code> to load the default catalogue.</p>
            </div>
        @endforelse
    </div>
@endsection
