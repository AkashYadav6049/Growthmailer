<?php

namespace App\Http\Requests\TemplateBuilder;

class UpdateTemplateBuilderRequest extends StoreTemplateBuilderRequest
{
    public function templateData(): array
    {
        return [
            ...$this->validated(),
            'logo_file' => $this->file('logo'),
            'banner_image_file' => $this->file('banner_image'),
        ];
    }
}
