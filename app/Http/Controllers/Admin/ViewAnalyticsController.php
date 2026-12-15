<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrezetDocument;
use Illuminate\Contracts\View\View;

class ViewAnalyticsController extends Controller
{
    public function index(): View
    {
        return view('admin.analytics.views', [
            'documents' => PrezetDocument::query()
                ->where('draft', false)
                ->orderByDesc('real_views')
                ->orderBy('slug')
                ->paginate(50),
        ]);
    }
}
