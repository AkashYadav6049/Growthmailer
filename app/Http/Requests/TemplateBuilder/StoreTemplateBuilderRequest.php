<?php

namespace App\Http\Requests\TemplateBuilder;

use App\Models\TemplateBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTemplateBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(['admin', 'super_admin']) ?? false;
    }

    public function rules(): array
    {
        return [
            'template_name' => ['required', 'string', 'max:255'],
            'template_type' => ['required', 'string', Rule::in(array_keys(TemplateBuilder::TYPES))],
            'category' => ['nullable', 'string', 'max:255'],
            'channel' => ['required', 'string', Rule::in(TemplateBuilder::CHANNELS)],
            'logo' => ['nullable', 'image', 'max:2048'],
            'banner_image' => ['nullable', 'image', 'max:4096'],
            'heading' => ['nullable', 'string', 'max:255'],
            'sub_heading' => ['nullable', 'string', 'max:255'],
            'body_content' => ['nullable', 'string'],
            'cta_button_text' => ['nullable', 'string', 'max:100'],
            'cta_button_link' => ['nullable', 'string', 'max:2048'],
            'variables' => ['nullable'],
            'footer_content' => ['nullable', 'string'],
            'social_links' => ['nullable'],
            'html_content' => ['nullable', 'string'],
            'css_content' => ['nullable', 'string'],
            'design_json' => ['nullable'],
            'status' => ['required', Rule::in(TemplateBuilder::STATUSES)],
        ];
    }

    public function templateData(): array
    {
        return [
            ...$this->validated(),
            'logo_file' => $this->file('logo'),
            'banner_image_file' => $this->file('banner_image'),
        ];
    }
}
