<?php

namespace App\Http\Controllers;

use App\Models\Lead;

class FollowUpController extends Controller
{
    public function index()
    {
        return view('outreach.follow-ups.index', [
            'leads' => Lead::whereDate('follow_up_date', '<=', today())
                ->whereNotIn('status', ['Replied', 'Converted', 'Closed', 'Rejected', 'Unsubscribed'])
                ->latest('follow_up_date')
                ->paginate(20),
        ]);
    }
}
