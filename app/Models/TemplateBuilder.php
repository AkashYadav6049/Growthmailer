<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class TemplateBuilder extends Model
{
    use SoftDeletes;

    public const TYPES = [
        'education_course' => 'Education / Course Promotion',
        'transactional_email' => 'Password Reset / Transactional Email',
        'feedback_email' => 'Feedback Email',
        'real_estate' => 'Real Estate Promotion',
        'saas_upgrade' => 'SaaS Upgrade Campaign',
        'restaurant_marketing' => 'Restaurant Marketing',
        'ecommerce_promotion' => 'Ecommerce Promotion',
        'whatsapp_campaign' => 'WhatsApp Campaign',
        'sms_campaign' => 'SMS Campaign',
        'web_template' => 'Web / Landing Page Template',
        'custom' => 'Custom Business Template',
    ];

    public const CATEGORIES = ['marketing', 'transactional', 'feedback', 'reminder', 'offer'];

    public const CHANNELS = ['email', 'whatsapp', 'sms', 'web'];

    public const STATUSES = ['draft', 'active', 'inactive'];

    protected $fillable = [
        'user_id',
        'template_name',
        'slug',
        'template_type',
        'category',
        'channel',
        'logo',
        'banner_image',
        'heading',
        'sub_heading',
        'body_content',
        'cta_button_text',
        'cta_button_link',
        'variables',
        'footer_content',
        'social_links',
        'html_content',
        'css_content',
        'design_json',
        'status',
    ];

    protected $casts = [
        'variables' => 'array',
        'social_links' => 'array',
        'design_json' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TemplateBuilderLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeChannel(Builder $query, ?string $channel): Builder
    {
        return $channel ? $query->where('channel', $channel) : $query;
    }

    public function scopeType(Builder $query, ?string $type): Builder
    {
        return $type ? $query->where('template_type', $type) : $query;
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    public function getBannerImageUrlAttribute(): ?string
    {
        return $this->banner_image ? Storage::disk('public')->url($this->banner_image) : null;
    }
}
