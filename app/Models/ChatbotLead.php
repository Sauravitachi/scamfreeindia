<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ChatbotLead extends Model
{
    public const PLATFORM_SCAMFREE = 'scamfree';
    public const PLATFORM_VELANTRIO = 'velantrio';

    public const DOMAIN_SCAMFREE = 'scamfreeindia.com';
    public const DOMAIN_VELANTRIO = 'velantrio.com';

    protected $table = 'chatbot_leads';

    protected $fillable = [
        'platform',
        'name',
        'phone',
        'email',
        'service_interest',
        'requirements',
        'source_page',
        'conversation_log',
    ];

    protected $casts = [
        'conversation_log' => 'array',
    ];

    /**
     * Resolve platform from source_page domain (scamfreeindia.com vs velantrio.com).
     */
    public static function resolvePlatform(?string $sourcePage, string $fallback = self::PLATFORM_VELANTRIO): string
    {
        $source = strtolower((string) $sourcePage);

        if (str_contains($source, self::DOMAIN_SCAMFREE) || str_contains($source, 'scamfree')) {
            return self::PLATFORM_SCAMFREE;
        }

        if (str_contains($source, self::DOMAIN_VELANTRIO) || str_contains($source, 'velantrio')) {
            return self::PLATFORM_VELANTRIO;
        }

        return $fallback;
    }

    public function scopePlatform(Builder $query, ?string $platform): Builder
    {
        return match ($platform) {
            self::PLATFORM_SCAMFREE => $query->where(function (Builder $q) {
                $q->where('source_page', 'like', '%' . self::DOMAIN_SCAMFREE . '%')
                    ->orWhere(function (Builder $inner) {
                        $inner->where('platform', self::PLATFORM_SCAMFREE)
                            ->where(function (Builder $src) {
                                $src->whereNull('source_page')
                                    ->orWhere('source_page', 'not like', '%' . self::DOMAIN_VELANTRIO . '%');
                            });
                    });
            }),
            self::PLATFORM_VELANTRIO => $query->where(function (Builder $q) {
                $q->where('source_page', 'like', '%' . self::DOMAIN_VELANTRIO . '%')
                    ->orWhere(function (Builder $inner) {
                        $inner->where('platform', self::PLATFORM_VELANTRIO)
                            ->where(function (Builder $src) {
                                $src->whereNull('source_page')
                                    ->orWhere('source_page', 'not like', '%' . self::DOMAIN_SCAMFREE . '%');
                            });
                    });
            }),
            default => $query,
        };
    }

    public function getResolvedPlatformAttribute(): string
    {
        return self::resolvePlatform(
            $this->source_page,
            $this->platform ?: self::PLATFORM_VELANTRIO
        );
    }

    public function getPlatformLabelAttribute(): string
    {
        return match ($this->resolved_platform) {
            self::PLATFORM_SCAMFREE => 'ScamFree India',
            self::PLATFORM_VELANTRIO => 'Velantrio Ventures',
            default => ucfirst($this->resolved_platform ?: 'Unknown'),
        };
    }

    public function getPlatformAiLabelAttribute(): string
    {
        return match ($this->resolved_platform) {
            self::PLATFORM_SCAMFREE => 'ScamFree AI',
            self::PLATFORM_VELANTRIO => 'Velantrio AI',
            default => 'AI Assistant',
        };
    }
}
