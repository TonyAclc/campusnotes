<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    /**
     * Post a comment on a published note.
     */
    public function store(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('comment', $resource);

        $validated = $request->validateWithBag('comment', $this->rules(), $this->messages());

        $comment = new Comment(['body' => trim($validated['body'])]);
        $comment->user()->associate($request->user());
        $resource->comments()->save($comment);

        return redirect()
            ->to(route('notes.show', $resource).'#comment-'.$comment->id)
            ->with('status', 'Your comment was posted.');
    }

    /**
     * Edit the author's own comment.
     */
    public function update(Request $request, Comment $comment): RedirectResponse
    {
        Gate::authorize('update', $comment);

        $validated = $request->validateWithBag('comment_'.$comment->id, $this->rules(), $this->messages());

        $comment->update(['body' => trim($validated['body'])]);

        return redirect()
            ->to(route('notes.show', $comment->resource_id).'#comment-'.$comment->id)
            ->with('status', 'Your comment was updated.');
    }

    /**
     * Delete the author's own comment (administrators may delete any comment).
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        Gate::authorize('delete', $comment);

        $resourceId = $comment->resource_id;
        $comment->delete();

        return redirect()
            ->to(route('notes.show', $resourceId).'#comments')
            ->with('status', 'The comment was deleted.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:'.Comment::MAX_LENGTH, 'not_regex:/^\s*$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'body.required' => 'Write a comment before posting.',
            'body.not_regex' => 'Write a comment before posting.',
            'body.max' => 'Comments can be up to '.number_format(Comment::MAX_LENGTH).' characters.',
        ];
    }
}
