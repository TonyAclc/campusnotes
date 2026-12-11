<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Editing a note uses the upload rules, except that a replacement file is optional.
 */
class UpdateResourceRequest extends StoreResourceRequest
{
    /**
     * Only the uploader may edit, and not once an administrator has removed the note.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('resource')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['file'] = array_values(array_diff($rules['file'], ['required']));
        array_unshift($rules['file'], 'nullable');

        return $rules;
    }
}
