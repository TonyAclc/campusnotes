<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommentController extends Controller
{
    /**
     * All comments, newest first, filterable by visibility.
     */
    public function index(Request $request): View
    {
        $visibility = in_array($request->query('visibility'), ['visible', 'hidden'], true) ? (string) $request->query('visibility') : '';

        return view('admin.comments', [
            'visibility' => $visibility,
            'comments' => Comment::query()
                ->when($visibility === 'visible', fn ($query) => $query->whereNull('hidden_at'))
                ->when($visibility === 'hidden', fn ($query) => $query->whereNotNull('hidden_at'))
                ->with(['user', 'resource'])
                ->latest()
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /**
     * Hide a comment from students, or restore it.
     */
    public function update(Request $request, Comment $comment): RedirectResponse
    {
        Gate::authorize('moderate', $comment);

        $validated = $request->validate(['action' => ['required', Rule::in(['hide', 'restore'])]]);

        $comment->forceFill(['hidden_at' => $validated['action'] === 'hide' ? now() : null])->save();

        return back()->with('status', $validated['action'] === 'hide' ? 'The comment is now hidden from students.' : 'The comment is visible again.');
    }

    /**
     * Permanently delete a comment.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $comment->delete();

        return back()->with('status', 'The comment was deleted.');
    }
}
