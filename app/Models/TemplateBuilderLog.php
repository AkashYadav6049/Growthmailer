<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplateBuilderLog extends Model
{
    protected $fillable = [
        'template_builder_id',
        'action',
        'old_data',
        'new_data',
        'created_by',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
    ];

    public function templateBuilder(): BelongsTo
    {
        return $this->belongsTo(TemplateBuilder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
