<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    /**
     * Report a note to the administrators. A student has at most one open report per note.
     */
    public function store(Request $request, Resource $resource): RedirectResponse
    {
        Gate::authorize('report', $resource);

        $validated = $request->validateWithBag('report', [
            'reason' => ['required', 'string', Rule::in(array_keys(config('campusnotes.report_reasons')))],
            'details' => ['nullable', 'string', 'max:1000', 'required_if:reason,other'],
        ], [
            'reason.required' => 'Choose why you are reporting this note.',
            'reason.in' => 'Choose a reason from the list.',
            'details.required_if' => 'Tell the administrators what is wrong.',
            'details.max' => 'Keep the explanation under 1,000 characters.',
        ]);

        $alreadyReported = $resource->reports()->whereBelongsTo($request->user())->open()->exists();

        if (! $alreadyReported) {
            $report = new Report([
                'reason' => $validated['reason'],
                'details' => filled($validated['details'] ?? null) ? trim($validated['details']) : null,
            ]);
            $report->user()->associate($request->user());
            $resource->reports()->save($report);
        }

        return redirect()
            ->route('notes.show', $resource)
            ->with('status', $alreadyReported
                ? 'You have already reported this note. An administrator will review it.'
                : 'Thanks. Your report was sent to the administrators for review.');
    }
}
