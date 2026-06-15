<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'New',
        'Email Found',
        'No Email Found',
        'Email Sent',
        'Follow Up Needed',
        'Follow Up Sent',
        'Replied',
        'Converted',
        'Closed',
        'Rejected',
        'Unsubscribed',
    ];

    public const CATEGORIES = [
        'HR',
        'Business Owner',
        'Agency Lead',
        'Client',
        'Partner',
        'Vendor',
        'Restaurant',
        'Clinic',
        'Real Estate',
        'Ecommerce',
        'Other',
    ];

    protected $fillable = [
        'name',
        'company',
        'title',
        'website',
        'domain',
        'linkedin_url',
        'email',
        'phone',
        'category',
        'source',
        'status',
        'email_verification_status',
        'suggested_emails',
        'last_contact_date',
        'follow_up_date',
        'notes',
        'tags',
        'custom_fields',
    ];

    protected $casts = [
        'suggested_emails' => 'array',
        'tags' => 'array',
        'custom_fields' => 'array',
        'last_contact_date' => 'date',
        'follow_up_date' => 'date',
    ];

    public function campaignLeads(): HasMany
    {
        return $this->hasMany(CampaignLead::class);
    }

    public function automations(): HasMany
    {
        return $this->hasMany(LeadAutomation::class);
    }

    public function incomingEmails(): HasMany
    {
        return $this->hasMany(IncomingEmail::class);
    }
}
