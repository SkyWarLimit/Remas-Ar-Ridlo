<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    public const BRANDING_CACHE_KEY = 'shared.branding';

    protected $fillable = [
        'key',
        'value',
        'description',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function branding(): array
    {
        return Cache::rememberForever(self::BRANDING_CACHE_KEY, function (): array {
            $profile = static::query()->where('key', 'org_profile')->value('value');
            $profile = is_array($profile) ? $profile : [];

            $logoPath = $profile['logo_path'] ?? null;
            $mosqueLogoPath = $profile['mosque_logo_path'] ?? null;

            return [
                'organization_name' => (string) ($profile['organization_name'] ?? 'Remas Ar-Ridlo'),
                'mosque_name' => (string) ($profile['mosque_name'] ?? 'Masjid Ar-Ridlo'),
                'address' => (string) ($profile['address'] ?? ''),
                'whatsapp_committee' => (string) ($profile['whatsapp_committee'] ?? ''),
                // URL relatif agar aman dipakai di 127.0.0.1, localhost, maupun domain produksi
                'logo_url' => is_string($logoPath) && $logoPath !== ''
                    ? '/storage/'.ltrim($logoPath, '/')
                    : null,
                'mosque_logo_url' => is_string($mosqueLogoPath) && $mosqueLogoPath !== ''
                    ? '/storage/'.ltrim($mosqueLogoPath, '/')
                    : null,
            ];
        });
    }

    public static function forgetBrandingCache(): void
    {
        Cache::forget(self::BRANDING_CACHE_KEY);
    }
}