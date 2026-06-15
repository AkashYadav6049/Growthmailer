<?php

namespace App\Services;

use App\Models\TemplateBuilder;
use App\Models\TemplateBuilderLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemplateBuilderService
{
    public function createTemplate(array $data): TemplateBuilder
    {
        $data = $this->normalizeData($data);
        $data['user_id'] = Auth::id();
        $data['slug'] = $this->uniqueSlug($data['template_name']);
        $data['logo'] = $this->uploadImage($data['logo_file'] ?? null);
        $data['banner_image'] = $this->uploadImage($data['banner_image_file'] ?? null);

        unset($data['logo_file'], $data['banner_image_file']);

        $template = TemplateBuilder::create($data);
        $this->log($template, 'created', null, $template->toArray());

        return $template;
    }

    public function updateTemplate(TemplateBuilder $template, array $data): TemplateBuilder
    {
        $oldData = $template->toArray();
        $data = $this->normalizeData($data);

        if (! empty($data['template_name']) && $data['template_name'] !== $template->template_name) {
            $data['slug'] = $this->uniqueSlug($data['template_name'], $template->id);
        }

        if (! empty($data['logo_file'])) {
            $this->deleteImage($template->logo);
            $data['logo'] = $this->uploadImage($data['logo_file']);
        }

        if (! empty($data['banner_image_file'])) {
            $this->deleteImage($template->banner_image);
            $data['banner_image'] = $this->uploadImage($data['banner_image_file']);
        }

        unset($data['logo_file'], $data['banner_image_file']);

        $template->update($data);
        $this->log($template, 'updated', $oldData, $template->fresh()->toArray());

        return $template;
    }

    public function deleteTemplate(TemplateBuilder $template): void
    {
        $oldData = $template->toArray();
        $this->deleteImage($template->logo);
        $this->deleteImage($template->banner_image);
        $this->log($template, 'deleted', $oldData, null);
        $template->delete();
    }

    public function duplicateTemplate(TemplateBuilder $template): TemplateBuilder
    {
        $copy = $template->replicate([
            'slug',
            'created_at',
            'updated_at',
            'deleted_at',
        ]);

        $copy->template_name = $template->template_name . ' Copy';
        $copy->slug = $this->uniqueSlug($copy->template_name);
        $copy->status = 'draft';
        $copy->user_id = Auth::id();
        $copy->save();

        $this->log($copy, 'duplicated', ['source_id' => $template->id], $copy->toArray());

        return $copy;
    }

    public function replaceVariables(?string $content, array $variables): string
    {
        $content = (string) $content;

        foreach ($variables as $key => $value) {
            $content = str_replace('{{' . $key . '}}', (string) $value, $content);
        }

        return $content;
    }

    public function generatePreviewHtml(TemplateBuilder $template, array $sampleData = []): string
    {
        $variables = array_merge($this->sampleVariables(), $sampleData);

        if (filled($template->html_content)) {
            $html = $this->replaceVariables($template->html_content, $variables);
            $css = $this->replaceVariables($template->css_content, $variables);

            return trim("<style>{$css}</style>\n{$html}");
        }

        $logo = $template->logo_url ? '<img src="' . e($template->logo_url) . '" alt="Logo" style="max-height:64px;margin-bottom:18px;">' : '';
        $banner = $template->banner_image_url ? '<img src="' . e($template->banner_image_url) . '" alt="Banner" style="width:100%;border-radius:8px;margin-bottom:20px;">' : '';
        $heading = $this->replaceVariables($template->heading, $variables);
        $subHeading = $this->replaceVariables($template->sub_heading, $variables);
        $body = nl2br(e($this->replaceVariables($template->body_content, $variables)));
        $footer = nl2br(e($this->replaceVariables($template->footer_content, $variables)));
        $ctaText = $this->replaceVariables($template->cta_button_text, $variables);
        $ctaLink = $this->replaceVariables($template->cta_button_link, $variables);
        $button = $ctaText ? '<p style="margin:24px 0;"><a href="' . e($ctaLink ?: '#') . '" style="background:#0d6efd;color:#fff;text-decoration:none;padding:12px 18px;border-radius:6px;display:inline-block;">' . e($ctaText) . '</a></p>' : '';
        $social = $this->socialLinksHtml($template->social_links ?? [], $variables);

        return <<<HTML
<div style="font-family:Arial,sans-serif;background:#f5f7fb;padding:24px;">
  <div style="max-width:680px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:28px;">
    {$logo}
    {$banner}
    <h1 style="font-size:28px;line-height:1.2;margin:0 0 10px;color:#111827;">{$heading}</h1>
    <p style="font-size:17px;color:#4b5563;margin:0 0 20px;">{$subHeading}</p>
    <div style="font-size:16px;line-height:1.65;color:#1f2937;">{$body}</div>
    {$button}
    {$social}
    <div style="font-size:13px;color:#6b7280;border-top:1px solid #e5e7eb;margin-top:24px;padding-top:16px;">{$footer}</div>
  </div>
</div>
HTML;
    }

    public function uploadImage($file, string $folder = 'templates'): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        return $file->store($folder, 'public');
    }

    public function deleteImage(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public function sampleVariables(): array
    {
        return [
            'name' => 'Akash',
            'company' => 'GrowthMailer',
            'price' => '₹5.95Cr',
            'phone' => '9368287708',
            'restaurant_name' => 'Demo Restaurant',
            'offer_details' => '30% OFF',
            'course_name' => 'Advanced Management Programme',
            'location' => 'Delhi',
            'cta_link' => 'https://example.com',
        ];
    }

    private function normalizeData(array $data): array
    {
        return [
            ...$data,
            'variables' => $this->normalizeJsonInput($data['variables'] ?? null, true),
            'social_links' => $this->normalizeJsonInput($data['social_links'] ?? null),
            'design_json' => $this->normalizeJsonInput($data['design_json'] ?? null),
        ];
    }

    private function normalizeJsonInput(null|string|array $value, bool $listFromComma = false): ?array
    {
        if (is_array($value)) {
            return $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if ($listFromComma) {
            return collect(explode(',', $value))
                ->map(fn ($item) => trim($item, " \t\n\r\0\x0B{}"))
                ->filter()
                ->values()
                ->all();
        }

        return collect(preg_split('/\r\n|\r|\n/', $value))
            ->mapWithKeys(function ($line) {
                [$key, $val] = array_pad(explode('=', $line, 2), 2, '');

                return trim($key) !== '' ? [trim($key) => trim($val)] : [];
            })
            ->all();
    }

    private function socialLinksHtml(array $links, array $variables): string
    {
        if ($links === []) {
            return '';
        }

        $items = collect($links)
            ->map(function ($url, $label) use ($variables) {
                if (is_int($label)) {
                    $label = 'Link';
                }

                $url = $this->replaceVariables((string) $url, $variables);

                return '<a href="' . e($url) . '" style="color:#0d6efd;margin-right:12px;">' . e(ucfirst((string) $label)) . '</a>';
            })
            ->implode('');

        return '<div style="margin-top:20px;">' . $items . '</div>';
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: Str::random(8);
        $slug = $base;
        $index = 2;

        while (TemplateBuilder::where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $index++;
        }

        return $slug;
    }

    private function log(TemplateBuilder $template, string $action, ?array $oldData, ?array $newData): void
    {
        TemplateBuilderLog::create([
            'template_builder_id' => $template->id,
            'action' => $action,
            'old_data' => $oldData,
            'new_data' => $newData,
            'created_by' => Auth::id(),
        ]);
    }
}
