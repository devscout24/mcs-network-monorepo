<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * Single source of truth for company details. Every value is managed in
 * Admin > Settings > General (site_settings table). No hardcoded fallbacks.
 */
class Company
{
    public static function get(string $key): string
    {
        return (string) (SiteSetting::get($key) ?? '');
    }

    public static function name(): string { return self::get('company_name'); }
    public static function phone(): string { return self::get('contact_phone'); }
    public static function email(): string { return self::get('contact_email'); }
    public static function tagline(): string { return self::get('company_tagline'); }
    public static function registrationNumber(): string { return self::get('company_registration_number'); }
    public static function address(): string { return self::get('company_registered_address'); }
    public static function country(): string { return self::get('company_registered_country'); }

    public static function logoUrl(): string
    {
        return self::get('email_logo_url') ?: rtrim(config('app.url'), '/') . '/logo.png';
    }

    /** e.g. "Registered in Scotland (Company No. SC123), 1 High St" */
    public static function legalLine(): string
    {
        $parts = [];
        if (self::name() !== '') $parts[] = self::name() . '.';
        if (self::country() !== '') {
            $line = 'Registered in ' . self::country();
            if (self::registrationNumber() !== '') $line .= ' (Company No. ' . self::registrationNumber() . ')';
            if (self::address() !== '') $line .= ', ' . self::address();
            $parts[] = $line . '.';
        }
        return implode(' ', $parts);
    }
}
