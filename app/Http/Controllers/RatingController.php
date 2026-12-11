<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RatingController extends Controller
{
    /**
     * Rate a note, or change the rating already given. One rating per student per note.
     */
    public function update(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('rate', $resource);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'between:'.Rating::MIN_SCORE.','.Rating::MAX_SCORE],
        ], [
            'score.required' => 'Choose a rating from 1 to 5 stars.',
            'score.between' => 'Choose a rating from 1 to 5 stars.',
        ]);

        $rating = $request->user()->ratings()->updateOrCreate(
            ['resource_id' => $resource->id],
            ['score' => (int) $validated['score']],
        );

        return redirect()
            ->to(route('notes.show', $resource).'#rating')
            ->with('status', $rating->wasRecentlyCreated ? 'Thanks for rating this note.' : 'Your rating was updated.');
    }

    /**
     * Withdraw the student's rating.
     */
    public function destroy(Request $request, Resource $resource): RedirectResponse
    {
        $request->user()->ratings()->where('resource_id', $resource->id)->delete();

        return redirect()
            ->to(route('notes.show', $resource).'#rating')
            ->with('status', 'Your rating was removed.');
    }
}
