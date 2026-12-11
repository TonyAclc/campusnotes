<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResourceRequest;
use App\Http\Requests\UpdateResourceRequest;
use App\Models\Comment;
use App\Models\Rating;
use App\Models\Resource;
use App\Models\Subject;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResourceController extends Controller
{
    /**
     * Browse published notes, with search by title or course code, a subject filter and sorting.
     * Without a sort in the URL, the student's default sort from Settings is used.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $requestedSort = (string) $request->query('sort');

        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'subject' => (string) $request->query('subject', ''),
            'sort' => array_key_exists($requestedSort, Resource::SORT_OPTIONS) ? $requestedSort : $user->preferredSort(),
        ];

        $resources = Resource::query()
            ->published()
            ->with(['course.subject', 'user'])
            ->withEngagement()
            ->search($filters['search'])
            ->inSubject($filters['subject'])
            ->sortedBy($filters['sort'])
            ->paginate(12)
            ->withQueryString();

        return view('notes.index', [
            'resources' => $resources,
            'filters' => $filters,
            'isFiltered' => $filters['search'] !== '' || $filters['subject'] !== '',
            'hasAnyResources' => Resource::query()->published()->exists(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'preferredSubjects' => $user->preferredSubjects()->orderBy('name')->get(),
            'sortOptions' => Resource::SORT_OPTIONS,
        ]);
    }

    /**
     * The signed-in student's own uploads, whatever their moderation status.
     */
    public function mine(Request $request): View
    {
        return view('notes.mine', [
            'resources' => $request->user()
                ->resources()
                ->with(['course.subject', 'user'])
                ->withEngagement()
                ->withCount(['reports as open_reports_count' => fn ($query) => $query->open()])
                ->latest()
                ->latest('id')
                ->paginate(12),
        ]);
    }

    /**
     * Show the upload form.
     */
    public function create(): View
    {
        return view('notes.create', $this->formOptions());
    }

    /**
     * Save the uploaded file privately and record it against the signed-in student.
     * If the database insert fails, the stored file is removed so no orphan is left behind.
     */
    public function store(StoreResourceRequest $request): RedirectResponse
    {
        $file = $request->file('file');
        $path = $this->storeFile($file);

        if ($path === null) {
            return back()
                ->withInput()
                ->withErrors(['file' => 'The file could not be saved. Please try again.']);
        }

        try {
            $resource = $request->user()->resources()->create([
                ...$this->detailsFrom($request),
                ...$this->fileAttributes($file, $path),
            ]);
        } catch (Throwable $exception) {
            $this->disk()->delete($path);

            throw $exception;
        }

        return redirect()
            ->route('notes.show', $resource)
            ->with('status', 'Your note was uploaded. Classmates can now find it in the library.');
    }

    /**
     * Show a note's details, preview, ratings and comments.
     */
    public function show(Request $request, Resource $resource): View
    {
        Gate::authorize('view', $resource);

        $user = $request->user();

        $resource->load(['course.subject', 'user', 'moderator'])
            ->loadCount(['bookmarks', 'ratings'])
            ->loadAvg('ratings', 'score');

        $comments = $resource->comments()
            ->with('user')
            ->when(! $user->isAdmin(), fn ($query) => $query->visible())
            ->oldest()
            ->oldest('id')
            ->get();

        return view('notes.show', [
            'resource' => $resource,
            'fileExists' => $resource->fileExists(),
            'isBookmarked' => $user->hasBookmarked($resource),
            'userRating' => Rating::query()->whereBelongsTo($user)->whereBelongsTo($resource)->value('score'),
            'hasOpenReport' => $resource->reports()->whereBelongsTo($user)->open()->exists(),
            'comments' => $comments,
            'commentMaxLength' => Comment::MAX_LENGTH,
            'reportReasons' => config('campusnotes.report_reasons'),
        ]);
    }

    /**
     * Show the edit form for the uploader.
     */
    public function edit(Resource $resource): View
    {
        Gate::authorize('update', $resource);

        return view('notes.edit', [
            'resource' => $resource->load('course'),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update the details and, when a new file is chosen, replace the stored file.
     * The new file is written first; the old one is only removed after the record points at the new one,
     * so a failure at any step leaves the record and the files in agreement.
     */
    public function update(UpdateResourceRequest $request, Resource $resource): RedirectResponse
    {
        $attributes = $this->detailsFrom($request);
        $previousPath = $resource->file_path;
        $newPath = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $newPath = $this->storeFile($file);

            if ($newPath === null) {
                return back()
                    ->withInput()
                    ->withErrors(['file' => 'The new file could not be saved. Your note was not changed.']);
            }

            $attributes = [...$attributes, ...$this->fileAttributes($file, $newPath)];
        }

        try {
            $resource->update($attributes);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                $this->disk()->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null && $previousPath !== $newPath && $this->disk()->exists($previousPath) && ! $this->disk()->delete($previousPath)) {
            Log::warning('A replaced note left its previous file behind on the uploads disk.', ['path' => $previousPath]);
        }

        return redirect()
            ->route('notes.show', $resource)
            ->with('status', $newPath !== null ? 'Your note and its file were updated.' : 'Your note was updated.');
    }

    /**
     * Delete the note and its stored file.
     */
    public function destroy(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $title = $resource->title;
        $resource->deleteWithFile();

        return redirect()
            ->route('notes.mine')
            ->with('status', '"'.$title.'" was deleted.');
    }

    /**
     * Stream the file inline so the detail page can embed it. Only previewable types are served.
     */
    public function preview(Resource $resource): StreamedResponse
    {
        Gate::authorize('download', $resource);

        abort_unless($resource->isPreviewable(), 404);
        abort_unless($resource->fileExists(), 404);

        $headers = [
            'Content-Type' => strtolower($resource->file_type) === 'txt' ? 'text/plain; charset=UTF-8' : $resource->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        // Images and text never need scripts; PDFs are left to the browser's built-in viewer.
        if (strtolower($resource->file_type) !== 'pdf') {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return $this->disk()->response($resource->file_path, $resource->file_name, $headers);
    }

    /**
     * Download the original file under the name it was uploaded with.
     */
    public function download(Resource $resource): StreamedResponse|RedirectResponse
    {
        Gate::authorize('download', $resource);

        if (! $resource->fileExists()) {
            return redirect()
                ->route('notes.show', $resource)
                ->with('error', 'This file is no longer available to download. If you think it should be, report the note so an administrator can check it.');
        }

        return $this->disk()->download($resource->file_path, $resource->file_name, [
            'Content-Type' => $resource->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Subjects with their courses, kinds and upload limits for the upload and edit forms.
     *
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'subjects' => Subject::query()
                ->with(['courses' => fn ($query) => $query->orderBy('code')])
                ->orderBy('name')
                ->get(),
            'kinds' => config('campusnotes.kinds'),
            'allowedExtensions' => config('campusnotes.uploads.extensions'),
            'maxMegabytes' => (int) round(config('campusnotes.uploads.max_kilobytes') / 1024),
        ];
    }

    /**
     * The validated, trimmed text fields shared by upload and edit.
     *
     * @return array{course_id: int, title: string, kind: string, description: string}
     */
    private function detailsFrom(StoreResourceRequest $request): array
    {
        return [
            'course_id' => $request->integer('course_id'),
            'title' => $request->string('title')->trim()->toString(),
            'kind' => (string) $request->input('kind'),
            'description' => $request->string('description')->trim()->toString(),
        ];
    }

    /**
     * Store the file under a random name on the private uploads disk.
     */
    private function storeFile(UploadedFile $file): ?string
    {
        $path = $file->store(config('campusnotes.uploads.directory'), config('campusnotes.uploads.disk'));

        return $path === false ? null : $path;
    }

    /**
     * @return array{file_path: string, file_name: string, file_type: string, mime_type: string, file_size: int}
     */
    private function fileAttributes(UploadedFile $file, string $path): array
    {
        return [
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => strtoupper($file->extension()),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'file_size' => $file->getSize(),
        ];
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk(config('campusnotes.uploads.disk'));
    }
}
