<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResourceRequest extends FormRequest
{
    /**
     * Any signed-in student may share a note; the route's auth middleware handles guests.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The file is checked twice: "extensions" looks at the name the student gave it and
     * "mimes" at the file's actual contents, so a renamed .exe is still rejected.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedExtensions = config('campusnotes.uploads.extensions');

        return [
            'title' => ['required', 'string', 'max:150'],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
            'kind' => ['required', 'string', Rule::in(array_keys(config('campusnotes.kinds')))],
            'description' => ['required', 'string', 'max:2000'],
            'file' => [
                'required',
                'file',
                'extensions:'.implode(',', $allowedExtensions),
                'mimes:'.implode(',', $allowedExtensions),
                'max:'.config('campusnotes.uploads.max_kilobytes'),
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $allowed = collect(config('campusnotes.uploads.extensions'))->map(fn (string $extension) => strtoupper($extension))->implode(', ');
        $maxMegabytes = (int) round(config('campusnotes.uploads.max_kilobytes') / 1024);

        return [
            'course_id.required' => 'Choose the course this note is for.',
            'course_id.exists' => 'Choose a course from the list.',
            'kind.required' => 'Choose what kind of material this is.',
            'kind.in' => 'Choose a kind from the list.',
            'file.required' => 'Choose a file to upload.',
            'file.uploaded' => 'The file could not be uploaded. It may be larger than the server allows.',
            'file.extensions' => 'Upload one of these file types: '.$allowed.'.',
            'file.mimes' => 'Upload one of these file types: '.$allowed.'.',
            'file.max' => 'The file must be '.$maxMegabytes.' MB or smaller.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'course_id' => 'course',
        ];
    }
}
