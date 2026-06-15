<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MarketingAsset extends Model
{
    use BelongsToTenant;

    public const TYPES = ['image', 'banner', 'poster', 'logo', 'product_image', 'restaurant_menu', 'offer_creative', 'social_post', 'email_header', 'whatsapp_creative'];

    public const CATEGORIES = ['Job Outreach', 'Sales', 'Restaurant', 'Clinic', 'Real Estate', 'Ecommerce', 'Festival', 'Offer', 'Service', 'Branding', 'Other'];

    protected $fillable = [
        'tenant_id',
        'title',
        'type',
        'category',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'alt_text',
        'description',
        'tags',
        'status',
        'created_by',
    ];

    protected $casts = [
        'tags' => 'array',
        'file_size' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }
}
