<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AutomationSequence extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name',
        'type',
        'status',
        'max_steps',
        'stop_on_reply',
        'stop_on_unsubscribe',
    ];

    protected $casts = [
        'max_steps' => 'integer',
        'stop_on_reply' => 'boolean',
        'stop_on_unsubscribe' => 'boolean',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(AutomationStep::class)->orderBy('step_order');
    }

    public function leadAutomations(): HasMany
    {
        return $this->hasMany(LeadAutomation::class);
    }
}
