<?php

namespace App\Http\Controllers;

use App\Models\ImapSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class ImapSettingController extends Controller
{
    public function index()
    {
        return view('outreach.settings.imap', [
            'settings' => ImapSetting::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['password'] = Crypt::encryptString($data['password']);
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            ImapSetting::query()->update(['is_active' => false]);
        }

        ImapSetting::create($data);

        return back()->with('success', 'IMAP setting saved.');
    }

    public function update(Request $request, ImapSetting $imapSetting)
    {
        $data = $this->validated($request, true);

        if (! empty($data['password'])) {
            $data['password'] = Crypt::encryptString($data['password']);
        } else {
            unset($data['password']);
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            ImapSetting::whereKeyNot($imapSetting->id)->update(['is_active' => false]);
        }

        $imapSetting->update($data);

        return back()->with('success', 'IMAP setting updated.');
    }

    public function test()
    {
        $setting = ImapSetting::where('is_active', true)->latest()->first();

        if (! $setting) {
            return back()->with('error', 'No active IMAP setting found.');
        }

        if (! function_exists('imap_open')) {
            return back()->with('error', 'PHP IMAP extension is not enabled. Enable imap in PHP to test inbox connections.');
        }

        $mailbox = $this->mailboxString($setting);
        $password = Crypt::decryptString($setting->password);

        $connection = @imap_open($mailbox, $setting->username, $password, OP_READONLY, 1);

        if (! $connection) {
            return back()->with('error', 'IMAP test failed: ' . (imap_last_error() ?: 'Unable to connect.'));
        }

        $check = imap_check($connection);
        imap_close($connection);

        $setting->update(['last_checked_at' => now()]);

        return back()->with('success', 'IMAP test succeeded. Messages in inbox: ' . ($check->Nmsgs ?? 0));
    }

    private function mailboxString(ImapSetting $setting): string
    {
        $flags = '/imap';

        if ($setting->encryption === 'ssl') {
            $flags .= '/ssl';
        } elseif ($setting->encryption === 'tls') {
            $flags .= '/tls';
        }

        return sprintf('{%s:%d%s}%s', $setting->host, $setting->port, $flags, $setting->folder ?: 'INBOX');
    }

    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1'],
            'encryption' => ['nullable', 'in:ssl,tls'],
            'username' => ['required', 'string', 'max:255'],
            'folder' => ['required', 'string', 'max:255'],
            'password' => [$updating ? 'nullable' : 'required', 'string'],
            'sync_limit' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
    }
}
