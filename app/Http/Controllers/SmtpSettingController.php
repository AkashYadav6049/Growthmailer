<?php

namespace App\Http\Controllers;

use App\Mail\TestSmtpEmail;
use App\Models\SmtpSetting;
use App\Services\DynamicMailConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class SmtpSettingController extends Controller
{
    public function index()
    {
        return view('outreach.settings.smtp', [
            'settings' => SmtpSetting::latest()->get(),
            'activeSetting' => SmtpSetting::where('is_active', true)->latest()->first(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['password'] = Crypt::encryptString($data['password']);
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            SmtpSetting::query()->update(['is_active' => false]);
        }

        SmtpSetting::create($data);

        return back()->with('success', 'SMTP setting saved.');
    }

    public function update(Request $request, SmtpSetting $smtpSetting)
    {
        $data = $this->validated($request, true);
        if (! empty($data['password'])) {
            $data['password'] = Crypt::encryptString($data['password']);
        } else {
            unset($data['password']);
        }
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            SmtpSetting::whereKeyNot($smtpSetting->id)->update(['is_active' => false]);
        }

        $smtpSetting->update($data);

        return back()->with('success', 'SMTP setting updated.');
    }

    public function test(Request $request, DynamicMailConfigService $config)
    {
        $data = $request->validate(['test_email' => ['required', 'email']]);
        $setting = SmtpSetting::where('is_active', true)->latest()->firstOrFail();

        try {
            $config->apply($setting);
            Mail::to($data['test_email'])->send(new TestSmtpEmail());
        } catch (\Throwable $e) {
            return back()->with('error', 'Test email failed: ' . $e->getMessage());
        }

        return back()->with('success', 'Test email sent.');
    }

    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'mailer' => ['required', 'string', 'max:50'],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1'],
            'username' => ['required', 'string', 'max:255'],
            'password' => [$updating ? 'nullable' : 'required', 'string'],
            'encryption' => ['nullable', 'in:ssl,tls'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
            'daily_send_limit' => ['required', 'integer', 'min:1', 'max:500'],
            'send_delay_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
        ]);
    }
}
