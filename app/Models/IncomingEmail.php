<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomingEmail extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'message_id',
        'from_email',
        'from_name',
        'subject',
        'received_at',
        'lead_id',
        'campaign_id',
        'snippet',
        'is_processed',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'is_processed' => 'boolean',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function replyDrafts(): HasMany
    {
        return $this->hasMany(ReplyDraft::class);
    }
}
