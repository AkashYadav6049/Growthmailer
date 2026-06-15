<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Lead;

class OutreachDashboardController extends Controller
{
    public function __invoke()
    {
        $terminalStatuses = ['Replied', 'Converted', 'Closed', 'Rejected', 'Unsubscribed'];

        return view('outreach.dashboard', [
            'totalLeads' => Lead::count(),
            'emailFound' => Lead::where('status', 'Email Found')->count(),
            'noEmailFound' => Lead::where('status', 'No Email Found')->count(),
            'emailsSent' => Lead::whereIn('status', ['Email Sent', 'Follow Up Sent'])->count(),
            'followUpsDue' => Lead::whereDate('follow_up_date', '<=', today())->whereNotIn('status', $terminalStatuses)->count(),
            'replies' => Lead::where('status', 'Replied')->count(),
            'converted' => Lead::where('status', 'Converted')->count(),
            'campaignsSent' => Campaign::where('status', 'Sent')->count(),
            'recentLeads' => Lead::latest()->limit(8)->get(),
            'dueFollowUps' => Lead::whereDate('follow_up_date', '<=', today())->whereNotIn('status', $terminalStatuses)->latest()->limit(8)->get(),
            'recentCampaigns' => Campaign::latest()->limit(8)->get(),
        ]);
    }
}
