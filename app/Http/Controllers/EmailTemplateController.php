<?php

namespace App\Http\Controllers;

use App\Models\AiSetting;
use App\Models\EmailTemplate;
use App\Services\AiTemplateService;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailTemplateController extends Controller
{
    public function index(Request $request)
    {
        $templates = EmailTemplate::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');

                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('outreach.templates.index', [
            'templates' => $templates,
            'types' => EmailTemplateService::TYPES,
        ]);
    }

    public function generator(Request $request)
    {
        return view('outreach.templates.generator', [
            'template' => null,
            'input' => $request->all(),
            'types' => EmailTemplateService::TYPES,
            'tones' => EmailTemplateService::TONES,
            'languages' => EmailTemplateService::LANGUAGES,
            'activeAiSetting' => AiSetting::where('is_active', true)->latest()->first(),
            'savedTemplates' => EmailTemplate::latest()->limit(8)->get(),
        ]);
    }

    public function generate(Request $request, EmailTemplateService $service, AiTemplateService $aiService)
    {
        $data = $request->validate([
            'type' => ['required', 'in:' . implode(',', array_keys(EmailTemplateService::TYPES))],
            'mode' => ['nullable', 'in:free,ai'],
            'senderName' => ['nullable', 'string', 'max:255'],
            'senderCompany' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'leadTitle' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:255'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'service' => ['nullable', 'string', 'max:255'],
            'leadName' => ['nullable', 'string', 'max:255'],
            'offer' => ['nullable', 'string', 'max:1000'],
            'tone' => ['nullable', 'in:' . implode(',', EmailTemplateService::TONES)],
            'language' => ['nullable', 'in:' . implode(',', EmailTemplateService::LANGUAGES)],
            'extraContext' => ['nullable', 'string', 'max:3000'],
            'businessType' => ['nullable', 'string', 'max:255'],
        ]);

        if (($data['mode'] ?? 'free') === 'ai') {
            try {
                $result = $aiService->generate($data);
            } catch (\Throwable $e) {
                Log::warning('AI template fallback used', [
                    'fallback_used' => true,
                    'reason' => $e->getMessage(),
                ]);

                $result = $service->fallbackResponse($data);
            }
        } else {
            $result = [
                'success' => true,
                'source' => 'free',
                'mode' => 'free',
                'provider' => null,
                ...$service->generateFree($data),
                'warning' => null,
            ];
        }

        if ($request->expectsJson()) {
            return response()->json($this->templateJsonResponse($result));
        }

        return view('outreach.templates.generator', [
            'template' => $result,
            'input' => $data,
            'types' => EmailTemplateService::TYPES,
            'tones' => EmailTemplateService::TONES,
            'languages' => EmailTemplateService::LANGUAGES,
            'activeAiSetting' => AiSetting::where('is_active', true)->latest()->first(),
            'savedTemplates' => EmailTemplate::latest()->limit(8)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ]);

        EmailTemplate::create($data + ['is_active' => true]);

        return back()->with('success', 'Template saved.');
    }

    public function destroy(EmailTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template deleted.');
    }

    private function templateJsonResponse(array $result): array
    {
        return [
            'success' => true,
            'source' => $result['source'] ?? $result['mode'] ?? 'free',
            'subject' => $result['subject'],
            'body' => $result['body'],
        ];
    }
}
