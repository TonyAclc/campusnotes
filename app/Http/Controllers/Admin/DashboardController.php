<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Report;
use App\Models\Resource;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Overview counts plus the reports and uploads that most need attention.
     */
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'openReports' => Report::query()->open()->count(),
                'underReview' => Resource::query()->where('status', Resource::STATUS_UNDER_REVIEW)->count(),
                'published' => Resource::query()->published()->count(),
                'removed' => Resource::query()->where('status', Resource::STATUS_REMOVED)->count(),
                'students' => User::query()->where('role', User::ROLE_STUDENT)->count(),
                'suspended' => User::query()->whereNotNull('suspended_at')->count(),
                'comments' => Comment::query()->count(),
                'hiddenComments' => Comment::query()->whereNotNull('hidden_at')->count(),
                'courses' => Course::query()->count(),
            ],
            'openReports' => Report::query()
                ->open()
                ->with(['resource.course', 'user'])
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get(),
            'recentUploads' => Resource::query()
                ->with(['course', 'user'])
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
