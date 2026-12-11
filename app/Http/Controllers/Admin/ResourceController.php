<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResourceController extends Controller
{
    /**
     * Every note, whatever its status, with search and a status filter.
     */
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Resource::STATUSES) ? (string) $request->query('status') : '';
        $search = trim((string) $request->query('search', ''));

        return view('admin.resources', [
            'status' => $status,
            'search' => $search,
            'statuses' => Resource::STATUSES,
            'resources' => Resource::query()
                ->when($status !== '', fn ($query) => $query->where('status', $status))
                ->search($search)
                ->with(['course', 'user', 'moderator'])
                ->withCount(['reports as open_reports_count' => fn ($query) => $query->open()])
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    /**
     * Change a note's moderation status, with an optional note the uploader can read.
     */
    public function update(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('moderate', $resource);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Resource::STATUSES))],
            'moderation_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $resource->forceFill([
            'status' => $validated['status'],
            'moderation_note' => filled($validated['moderation_note'] ?? null) ? trim($validated['moderation_note']) : null,
            'moderated_at' => now(),
            'moderated_by' => $request->user()->id,
        ])->save();

        return back()->with('status', '"'.$resource->title.'" is now '.strtolower($resource->statusLabel()).'.');
    }

    /**
     * Permanently delete a note and its file.
     */
    public function destroy(Resource $resource): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $title = $resource->title;
        $resource->deleteWithFile();

        return back()->with('status', '"'.$title.'" and its file were deleted.');
    }
}
