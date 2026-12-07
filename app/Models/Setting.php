<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Default store profile values when keys are not yet configured.
     *
     * @return array{store_name: string, store_address: string, store_phone: string, store_city: string}
     */
    public static function defaultStoreProfile(): array
    {
        return [
            'store_name' => 'Aqua Laundry',
            'store_address' => 'Jl. Karet Pasar Baru Barat No. 31, RT.13/RW.4, Karet Tengsin, Kecamatan Tanah Abang, Jakarta Pusat, Daerah Khusus Ibukota Jakarta 10220',
            'store_phone' => '0812-1817-8150',
            'store_city' => 'Jakarta',
        ];
    }

    /**
     * Retrieve the store profile from settings with fallback defaults.
     *
     * @return array{store_name: string, store_address: string, store_phone: string, store_city: string}
     */
    public static function storeProfile(): array
    {
        $defaults = self::defaultStoreProfile();
        $stored = self::whereIn('key', array_keys($defaults))->pluck('value', 'key');

        $profile = [];
        foreach ($defaults as $key => $defaultValue) {
            $value = $stored->get($key);
            $profile[$key] = filled($value) ? (string) $value : $defaultValue;
        }

        return $profile;
    }
}
