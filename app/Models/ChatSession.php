<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'scam_lead_id',
        'user_name',
        'phone',
        'preferred_language',
        'category',
        'loss_amount',
        'requires_urgent_lawyer',
        'status',
        'ip_address',
    ];

    protected $casts = [
        'loss_amount' => 'decimal:2',
        'requires_urgent_lawyer' => 'boolean',
    ];

    protected $appends = [
        'category_label',
    ];

    public function scamLead(): BelongsTo
    {
        return $this->belongsTo(ScamLead::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('created_at');
    }

    public function getCategoryLabelAttribute(): string
    {
        return match (strtolower($this->category ?? 'other')) {
            'stock_broker', 'stock_broker_issue' => 'Stock Broker Issue',
            'advisory', 'advisory_issue' => 'Advisory Issue',
            'listed_company', 'listed_company_issue' => 'Listed Company Issue',
            'existing_complaint' => 'Existing Complaint',
            'lawyer', 'legal_consultation' => 'Lawyer Consultation',
            'cyber_crime' => 'Cyber Crime',
            'sebi_fraud' => 'SEBI Fraud',
            'general' => 'General Issue',
            default => ucwords(str_replace(['_', '-'], ' ', $this->category ?? 'Other')),
        };
    }

    public function getCategoryBadgeClassAttribute(): string
    {
        return match (strtolower($this->category ?? 'other')) {
            'stock_broker', 'stock_broker_issue' => 'badge bg-primary text-white',
            'advisory', 'advisory_issue' => 'badge bg-purple text-white',
            'listed_company', 'listed_company_issue' => 'badge bg-warning text-dark',
            'existing_complaint' => 'badge bg-info text-white',
            'lawyer', 'legal_consultation' => 'badge bg-success text-white',
            default => 'badge bg-secondary text-white',
        };
    }
}
