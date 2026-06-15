<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationStep extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'automation_sequence_id',
        'step_order',
        'delay_days',
        'subject',
        'body',
        'template_type',
        'use_ai',
    ];

    protected $casts = [
        'step_order' => 'integer',
        'delay_days' => 'integer',
        'use_ai' => 'boolean',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(AutomationSequence::class, 'automation_sequence_id');
    }
}
