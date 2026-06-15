<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class EmailFinderResult extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'batch_id',
        'company',
        'website_url',
        'domain',
        'status',
        'best_email',
        'best_email_type',
        'confidence',
        'found_emails',
        'categorized_emails',
        'found_phones',
        'categorized_phones',
        'crawled_pages',
        'source_pages',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'found_emails' => 'array',
        'categorized_emails' => 'array',
        'found_phones' => 'array',
        'categorized_phones' => 'array',
        'crawled_pages' => 'array',
        'source_pages' => 'array',
        'confidence' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
