<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Reports filtered by status, open ones by default.
     */
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Report::STATUSES)
            ? (string) $request->query('status')
            : Report::STATUS_OPEN;

        return view('admin.reports', [
            'status' => $status,
            'statuses' => Report::STATUSES,
            'resourceStatuses' => Resource::STATUSES,
            'reports' => Report::query()
                ->where('status', $status)
                ->with(['resource.course', 'resource.user', 'user', 'reviewer'])
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    /**
     * Resolve or dismiss a report. Resolving can also change the note's status; when the note is
     * hidden, every other open report about it is resolved at the same time.
     */
    public function update(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['resolve', 'dismiss', 'reopen'])],
            'resource_status' => ['nullable', Rule::in(array_keys(Resource::STATUSES))],
            'resolution_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $admin = $request->user();
        $note = filled($validated['resolution_note'] ?? null) ? trim($validated['resolution_note']) : null;

        DB::transaction(function () use ($validated, $report, $admin, $note) {
            if ($validated['action'] === 'reopen') {
                $report->forceFill([
                    'status' => Report::STATUS_OPEN,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'resolution_note' => null,
                ])->save();

                return;
            }

            $report->forceFill([
                'status' => $validated['action'] === 'resolve' ? Report::STATUS_RESOLVED : Report::STATUS_DISMISSED,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'resolution_note' => $note,
            ])->save();

            $newStatus = $validated['resource_status'] ?? null;
            $resource = $report->resource;

            if ($validated['action'] === 'resolve' && $newStatus !== null && $newStatus !== $resource->status) {
                $resource->forceFill([
                    'status' => $newStatus,
                    'moderation_note' => $note,
                    'moderated_at' => now(),
                    'moderated_by' => $admin->id,
                ])->save();

                if ($newStatus !== Resource::STATUS_PUBLISHED) {
                    $resource->reports()->open()->update([
                        'status' => Report::STATUS_RESOLVED,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                        'resolution_note' => 'Resolved together with report #'.$report->id.'.',
                    ]);
                }
            }
        });

        $message = match ($validated['action']) {
            'resolve' => 'Report #'.$report->id.' was resolved.',
            'dismiss' => 'Report #'.$report->id.' was dismissed.',
            default => 'Report #'.$report->id.' was reopened.',
        };

        return back()->with('status', $message);
    }
}
