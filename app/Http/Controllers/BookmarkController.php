<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    /**
     * The signed-in student's saved notes, most recently saved first.
     * Notes that have since been hidden by an administrator are left out.
     */
    public function index(Request $request): View
    {
        $resources = Resource::query()
            ->published()
            ->whereHas('bookmarks', fn ($query) => $query->whereBelongsTo($request->user()))
            ->with(['course.subject', 'user'])
            ->withEngagement()
            ->addSelect(['saved_at' => Bookmark::query()
                ->select('created_at')
                ->whereBelongsTo($request->user())
                ->whereColumn('bookmarks.resource_id', 'resources.id')
                ->limit(1)])
            ->orderByDesc('saved_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view('notes.saved', [
            'resources' => $resources,
        ]);
    }

    /**
     * Save a note. Saving twice is harmless: the unique index and firstOrCreate keep one bookmark.
     */
    public function store(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('bookmark', $resource);

        $request->user()->bookmarks()->firstOrCreate(['resource_id' => $resource->id]);

        return back()->with('status', 'Saved to your notes.');
    }

    /**
     * Remove a note from the saved list.
     */
    public function destroy(Request $request, Resource $resource): RedirectResponse
    {
        $request->user()->bookmarks()->where('resource_id', $resource->id)->delete();

        return back()->with('status', 'Removed from your saved notes.');
    }
}
