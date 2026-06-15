<?php

namespace App\Http\Controllers;

use App\Jobs\SendReplyDraftEmailJob;
use App\Models\ReplyDraft;

class ReplyDraftController extends Controller
{
    public function send(ReplyDraft $replyDraft)
    {
        SendReplyDraftEmailJob::dispatch($replyDraft->id);

        return back()->with('success', 'Reply draft queued for sending.');
    }
}
