<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Subjects and the courses inside them. Anything still in use is protected from deletion,
 * matching the restrictOnDelete foreign keys in the database.
 */
class CatalogController extends Controller
{
    public function index(): View
    {
        return view('admin.catalog', [
            'subjects' => Subject::query()
                ->withCount('courses')
                ->with(['courses' => fn ($query) => $query->withCount('resources')->orderBy('code')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('subject', [
            'name' => ['required', 'string', 'max:100', Rule::unique('subjects', 'name')],
        ]);

        $name = trim($validated['name']);
        Subject::create(['name' => $name, 'slug' => $this->uniqueSlug($name)]);

        return back()->with('status', 'Subject "'.$name.'" was added.');
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validateWithBag('subject_'.$subject->id, [
            'name' => ['required', 'string', 'max:100', Rule::unique('subjects', 'name')->ignore($subject->id)],
        ]);

        $subject->update(['name' => trim($validated['name'])]);

        return back()->with('status', 'Subject renamed to "'.$subject->name.'".');
    }

    public function destroySubject(Subject $subject): RedirectResponse
    {
        if ($subject->courses()->exists()) {
            return back()->with('error', 'Move or delete the courses in "'.$subject->name.'" before deleting it.');
        }

        $subject->delete();

        return back()->with('status', 'Subject "'.$subject->name.'" was deleted.');
    }

    public function storeCourse(Request $request): RedirectResponse
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $validated = $request->validateWithBag('course', [
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')],
            'code' => ['required', 'string', 'max:20', Rule::unique('courses', 'code')],
            'name' => ['required', 'string', 'max:150'],
        ], [], ['subject_id' => 'subject', 'code' => 'course code']);

        $course = Course::create([
            'subject_id' => (int) $validated['subject_id'],
            'code' => $validated['code'],
            'name' => trim($validated['name']),
        ]);

        return back()->with('status', 'Course '.$course->code.' was added.');
    }

    public function updateCourse(Request $request, Course $course): RedirectResponse
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        $validated = $request->validateWithBag('course_'.$course->id, [
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')],
            'code' => ['required', 'string', 'max:20', Rule::unique('courses', 'code')->ignore($course->id)],
            'name' => ['required', 'string', 'max:150'],
        ], [], ['subject_id' => 'subject', 'code' => 'course code']);

        $course->update([
            'subject_id' => (int) $validated['subject_id'],
            'code' => $validated['code'],
            'name' => trim($validated['name']),
        ]);

        return back()->with('status', 'Course '.$course->code.' was updated.');
    }

    public function destroyCourse(Course $course): RedirectResponse
    {
        if ($course->resources()->exists()) {
            return back()->with('error', $course->code.' still has notes. Delete or move them before deleting the course.');
        }

        $course->delete();

        return back()->with('status', 'Course '.$course->code.' was deleted.');
    }

    /**
     * A URL-safe slug that no other subject uses, e.g. "computer-science-2".
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'subject';
        $slug = $base;
        $suffix = 2;

        while (Subject::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
