<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** US11 / US20: one discovery grid with selectable campaign rankings. */
    public function index(Request $request): View
    {
        $mode = $request->query('view', 'active');
        $modes = [
            'active' => 'Active campaigns',
            'recent' => 'Recent campaigns',
            'popular' => 'Popular campaigns',
        ];
        if (! is_string($mode) || ! isset($modes[$mode])) {
            $mode = 'active';
        }

        $query = Campaign::query()->community()->with(['category', 'creator']);

        $campaigns = match ($mode) {
            'recent' => $query->recent()->withRaised()->withBackersCount()->get(),
            'popular' => $query->popular()->get(),
            default => $query->active()->withRaised()->withBackersCount()
                ->latest('created_at')->latest('id')->paginate(12),
        };

        return view('pages.home', compact('campaigns', 'mode', 'modes'));
    }
}
