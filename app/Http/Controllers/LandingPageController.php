<?php

namespace App\Http\Controllers;

use App\Models\Resource;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    /**
     * Show the landing page with the three most recently shared published notes.
     */
    public function landing(): View
    {
        return view('home', [
            'featuredResources' => Resource::query()
                ->published()
                ->with('course.subject')
                ->latest()
                ->latest('id')
                ->limit(3)
                ->get(),
        ]);
    }
}
