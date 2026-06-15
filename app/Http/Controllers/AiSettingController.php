<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use App\Services\AiTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class AiSettingController extends Controller
{
    public function index()
    {
        return view('outreach.settings.ai', [
            'settings' => AiSetting::latest()->get(),
            'providers' => AiSetting::PROVIDERS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['api_key'] = ! empty($data['api_key']) ? Crypt::encryptString($data['api_key']) : null;
        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            AiSetting::query()->update(['is_active' => false]);
        }

        AiSetting::create($data);

        return back()->with('success', 'AI setting saved.');
    }

    public function update(Request $request, AiSetting $aiSetting)
    {
        $data = $this->validated($request, true);

        if (! empty($data['api_key'])) {
            $data['api_key'] = Crypt::encryptString($data['api_key']);
        } else {
            unset($data['api_key']);
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($data['is_active']) {
            AiSetting::whereKeyNot($aiSetting->id)->update(['is_active' => false]);
        }

        $aiSetting->update($data);

        return back()->with('success', 'AI setting updated.');
    }

    public function test(AiTemplateService $service)
    {
        $setting = AiSetting::where('is_active', true)->latest()->first();

        if (! $setting) {
            return back()->with('error', 'No active AI setting found.');
        }

        try {
            $result = $service->test($setting);
        } catch (\Throwable $e) {
            return back()->with('error', 'AI test failed: ' . $e->getMessage());
        }

        return back()->with('success', 'AI test succeeded with subject: ' . $result['subject']);
    }

    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'provider' => ['required', 'in:openai,gemini,claude,custom'],
            'api_key' => [$updating ? 'nullable' : 'required', 'string'],
            'model' => ['nullable', 'string', 'max:255'],
            'base_url' => ['nullable', 'string'],
            'daily_request_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:2'],
            'max_tokens' => ['required', 'integer', 'min:1200', 'max:8000'],
        ]);
    }
}
