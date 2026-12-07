<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const STORE_PROFILE_CACHE_KEY = 'store_profile';

    public const DEFAULT_LOGO_PATH = 'aquaLaundry_logo.png';

    public const DEFAULT_FAVICON_PATH = 'template/dist/assets/static/images/logo/favicon.svg';

    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => self::clearStoreProfileCache());
        static::deleted(fn () => self::clearStoreProfileCache());
    }

    public static function clearStoreProfileCache(): void
    {
        Cache::forget(self::STORE_PROFILE_CACHE_KEY);
    }

    /**
     * Default store profile values when keys are not yet configured.
     *
     * @return array{store_name: string, store_address: string, store_phone: string, store_city: string, store_logo: ?string}
     */
    public static function defaultStoreProfile(): array
    {
        return [
            'store_name' => 'Aqua Laundry',
            'store_address' => 'Jl. Karet Pasar Baru Barat No. 31, RT.13/RW.4, Karet Tengsin, Kecamatan Tanah Abang, Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10220',
            'store_phone' => '0812-1817-8150',
            'store_city' => 'Jakarta',
            'store_logo' => null,
        ];
    }

    /**
     * Retrieve the store profile from settings with fallback defaults.
     *
     * @return array{store_name: string, store_address: string, store_phone: string, store_city: string, store_logo: ?string}
     */
    public static function storeProfile(): array
    {
        return Cache::rememberForever(self::STORE_PROFILE_CACHE_KEY, function (): array {
            $defaults = self::defaultStoreProfile();
            $stored = self::whereIn('key', array_keys($defaults))->pluck('value', 'key');

            $profile = [];
            foreach ($defaults as $key => $defaultValue) {
                $value = $stored->get($key);
                $profile[$key] = filled($value) ? (string) $value : $defaultValue;
            }

            return $profile;
        });
    }

    /**
     * Retrieve store profile safely for global view sharing (e.g., error pages).
     *
     * @return array{store_name: string, store_address: string, store_phone: string, store_city: string, store_logo: ?string}
     */
    public static function storeProfileSafe(): array
    {
        try {
            return self::storeProfile();
        } catch (\Throwable) {
            return self::defaultStoreProfile();
        }
    }

    /**
     * Check whether a custom uploaded store logo exists on disk.
     */
    public static function hasCustomLogo(?string $logoPath = null): bool
    {
        if (blank($logoPath)) {
            return false;
        }

        $normalized = ltrim($logoPath, '/');

        return is_file(public_path($normalized));
    }

    /**
     * Resolve the public URL for the store logo, falling back to the default logo.
     */
    public static function storeLogoUrl(?string $logoPath = null): string
    {
        if (self::hasCustomLogo($logoPath)) {
            return asset(ltrim((string) $logoPath, '/'));
        }

        return asset(self::DEFAULT_LOGO_PATH);
    }

    /**
     * Resolve the public URL for the browser favicon, using custom logo when set.
     */
    public static function storeFaviconUrl(?string $logoPath = null): string
    {
        if (self::hasCustomLogo($logoPath)) {
            return asset(ltrim((string) $logoPath, '/'));
        }

        return asset(self::DEFAULT_FAVICON_PATH);
    }
}
