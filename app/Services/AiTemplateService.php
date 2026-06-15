<?php

namespace App\Services;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class AiTemplateService
{
    public function activeSetting(): ?AiSetting
    {
        return AiSetting::where('is_active', true)->latest()->first();
    }

    public function generate(array $data, ?AiSetting $setting = null): array
    {
        $setting ??= $this->activeSetting();

        if (! $setting || ! $setting->api_key) {
            throw new RuntimeException('No active AI provider/API key is configured.');
        }

        $this->prepareDailyLimit($setting);

        if ($setting->used_today >= $setting->daily_request_limit) {
            throw new RuntimeException('AI daily request limit reached.');
        }

        $apiKey = Crypt::decryptString($setting->api_key);
        $prompt = $this->prompt($data);

        try {
            $result = match ($setting->provider) {
                'gemini' => $this->callGemini($setting, $apiKey, $prompt),
                'claude' => $this->callClaude($setting, $apiKey, $prompt),
                'custom' => $this->callCustom($setting, $apiKey, $prompt),
                default => $this->callOpenAI($setting, $apiKey, $prompt),
            };
        } catch (\Throwable $e) {
            Log::warning('AI template generation failed', [
                'provider' => $setting->provider,
                'model' => $setting->model,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }

        $setting->increment('used_today');

        return [
            'success' => true,
            'source' => 'ai',
            'mode' => 'ai',
            'provider' => $setting->provider,
            'subject' => $result['subject'],
            'body' => $result['body'],
            'warning' => null,
        ];
    }

    public function test(AiSetting $setting): array
    {
        return $this->generate([
            'type' => 'custom',
            'senderName' => 'Outreach CRM',
            'company' => 'Example Company',
            'leadName' => 'there',
            'service' => 'a short AI configuration test',
            'tone' => 'professional',
            'language' => 'English',
            'extraContext' => 'Return a short test email.',
        ], $setting);
    }

    private function prepareDailyLimit(AiSetting $setting): void
    {
        if (! $setting->last_used_date || ! $setting->last_used_date->isToday()) {
            $setting->forceFill([
                'used_today' => 0,
                'last_used_date' => today(),
            ])->save();
        }
    }

    private function callOpenAI(AiSetting $setting, string $apiKey, string $prompt): array
    {
        $url = $this->baseUrl($setting, 'https://api.openai.com/v1/chat/completions');
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(45)->post($url, $this->openAiPayload($setting, $prompt));

        if (! $response->successful()) {
            throw new RuntimeException('AI provider returned HTTP ' . $response->status());
        }

        return $this->parseJsonText(data_get($response->json(), 'choices.0.message.content'), $setting->provider);
    }

    private function callGemini(AiSetting $setting, string $apiKey, string $prompt): array
    {
        $url = $this->baseUrl($setting, 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent');
        $url = str_replace('{model}', $setting->model ?: 'gemini-2.0-flash', $url);

        $response = Http::timeout(45)->post($url . '?key=' . urlencode($apiKey), [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => (float) $setting->temperature,
                'maxOutputTokens' => $this->tokenBudget($setting),
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('AI provider returned HTTP ' . $response->status());
        }

        return $this->parseJsonText(data_get($response->json(), 'candidates.0.content.parts.0.text'), $setting->provider);
    }

    private function callClaude(AiSetting $setting, string $apiKey, string $prompt): array
    {
        $url = $this->baseUrl($setting, 'https://api.anthropic.com/v1/messages');
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(45)->post($url, [
            'model' => $setting->model ?: 'claude-3-5-haiku-latest',
            'max_tokens' => $this->tokenBudget($setting),
            'temperature' => (float) $setting->temperature,
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('AI provider returned HTTP ' . $response->status());
        }

        return $this->parseJsonText(data_get($response->json(), 'content.0.text'), $setting->provider);
    }

    private function callCustom(AiSetting $setting, string $apiKey, string $prompt): array
    {
        $url = $this->baseUrl($setting, 'https://api.openai.com/v1/chat/completions');
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->timeout(45)->post($url, $this->openAiPayload($setting, $prompt));

        if (! $response->successful()) {
            throw new RuntimeException('AI provider returned HTTP ' . $response->status());
        }

        return $this->parseJsonText(data_get($response->json(), 'choices.0.message.content'), $setting->provider);
    }

    private function openAiPayload(AiSetting $setting, string $prompt): array
    {
        return [
            'model' => $setting->model ?: 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'You are a professional outreach email copywriter. Return JSON only.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => (float) $setting->temperature,
            'max_tokens' => $this->tokenBudget($setting),
        ];
    }

    private function tokenBudget(AiSetting $setting): int
    {
        return max(1200, (int) ($setting->max_tokens ?: 0));
    }

    private function baseUrl(AiSetting $setting, string $fallback): string
    {
        return trim($setting->base_url ?: $fallback);
    }

    private function parseJsonText(?string $text, ?string $provider = null): array
    {
        if (! $text) {
            throw new RuntimeException('AI provider returned an empty response.');
        }

        $clean = trim($text);
        Log::info('AI template raw response received', [
            'provider' => $provider,
            'raw_text_length' => strlen($clean),
        ]);

        if (Str::startsWith($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*/', '', $clean);
            $clean = preg_replace('/\s*```$/', '', $clean);
        }

        $json = $this->extractJsonObject($clean);
        $decoded = json_decode($json, true);
        $parseSuccess = is_array($decoded);
        $bodyExists = $parseSuccess && filled($decoded['body'] ?? null);

        Log::info('AI template parse result', [
            'provider' => $provider,
            'parse_success' => $parseSuccess,
            'body_exists' => $bodyExists,
            'fallback_used' => ! ($parseSuccess && $bodyExists),
        ]);

        if (! $parseSuccess || blank($decoded['subject'] ?? null) || blank($decoded['body'] ?? null)) {
            throw new RuntimeException('AI response was invalid, incomplete, or missing subject/body.');
        }

        return [
            'subject' => trim((string) $decoded['subject']),
            'body' => trim((string) $decoded['body']),
        ];
    }

    private function extractJsonObject(string $text): string
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start !== false && $end !== false && $end > $start) {
            return trim(substr($text, $start, $end - $start + 1));
        }

        return trim($text);
    }

    private function subjectBodyFromRawText(string $text): array
    {
        $jsonLike = $this->subjectBodyFromJsonLikeText($text);

        if ($jsonLike) {
            return $jsonLike;
        }

        $lines = collect(preg_split('/\r\n|\r|\n/', trim($text)))
            ->map(fn ($line) => trim($line))
            ->filter(fn ($line) => $line !== '' && $line !== '{' && $line !== '}')
            ->values();

        $subject = $lines->first() ?: 'Outreach email';

        if (Str::startsWith(Str::lower($subject), 'subject:')) {
            $subject = trim(Str::after($subject, ':'));
        }

        return [
            'subject' => Str::limit($subject, 120, ''),
            'body' => $text,
        ];
    }

    private function subjectBodyFromJsonLikeText(string $text): ?array
    {
        $subject = null;
        $body = null;

        if (preg_match('/"subject"\s*:\s*"(?P<subject>(?:\\\\.|[^"\\\\])*)"/s', $text, $matches)) {
            $subject = stripcslashes($matches['subject']);
        }

        if (preg_match('/"body"\s*:\s*"(?P<body>.*)"\s*,?\s*}?$/s', $text, $matches)) {
            $body = stripcslashes($matches['body']);
        } elseif (preg_match('/"body"\s*:\s*"(?P<body>.*)$/s', $text, $matches)) {
            $body = stripcslashes($matches['body']);
            $body = preg_replace('/"\s*,?\s*}?$/', '', $body);
        }

        if (! $subject && ! $body) {
            return null;
        }

        return [
            'subject' => trim($subject ?: 'Outreach email'),
            'body' => trim($body ?: $text),
        ];
    }

    private function prompt(array $data): string
    {
        $fields = [
            'type',
            'senderName',
            'senderCompany',
            'company',
            'leadName',
            'leadTitle',
            'role',
            'skills',
            'service',
            'offer',
            'tone',
            'language',
            'extraContext',
            'businessType',
        ];

        $context = collect($fields)
            ->map(fn ($field) => "{$field}: " . ($data[$field] ?? ''))
            ->implode("\n");

        return <<<PROMPT
Generate a professional sales email.

Return ONLY valid JSON.
Do not use markdown.
Do not use code fences.
Do not add explanation.

Rules:
- subject must be under 12 words.
- body must be 120 to 180 words.
- body must include greeting, short intro, service benefits, soft call to action, and signature.
- body must be complete.
- JSON must include both subject and body.
- Escape new lines as \n.
- Do not stop after only the subject.
- Finish the complete JSON object with the closing brace.

Required JSON format:
{
  "subject": "Short subject here",
  "body": "Dear Lead Name,\n\nEmail body here.\n\nBest regards,\nSender Name"
}

Generate a respectful business email.
Do not create spammy or misleading content.
Do not claim a false relationship.
Do not include fake urgency.
Include this unsubscribe line for campaign use: If this is not relevant, please reply with Unsubscribe and I will not contact you again.
Keep the email clear and professional.
Personalize using available lead/company data.
If template type is job_application, focus on candidate skills and role.
If template type is sales or service_pitch, focus on business value.
If template type is follow_up, keep it short and polite.
If language is Hinglish, use professional Hinglish, not slang-heavy text.

Input:
{$context}
PROMPT;
    }
}
