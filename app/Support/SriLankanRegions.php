<?php

namespace App\Support;

/**
 * Canonical Sri Lankan 9 provinces and 25 official districts mapping.
 *
 * Kept strictly separate from the legacy `Vendor::LOCATIONS` list and existing
 * teammate-owned district arrays so shared modules remain untouched.
 */
final class SriLankanRegions
{
    /**
     * @var array<string, string>
     */
    public const PROVINCES = [
        'western' => 'Western Province',
        'central' => 'Central Province',
        'southern' => 'Southern Province',
        'northern' => 'Northern Province',
        'eastern' => 'Eastern Province',
        'north-western' => 'North Western Province',
        'north-central' => 'North Central Province',
        'uva' => 'Uva Province',
        'sabaragamuwa' => 'Sabaragamuwa Province',
    ];

    /**
     * @var array<string, string>
     */
    public const DISTRICTS = [
        'ampara' => 'Ampara',
        'anuradhapura' => 'Anuradhapura',
        'badulla' => 'Badulla',
        'batticaloa' => 'Batticaloa',
        'colombo' => 'Colombo',
        'galle' => 'Galle',
        'gampaha' => 'Gampaha',
        'hambantota' => 'Hambantota',
        'jaffna' => 'Jaffna',
        'kalutara' => 'Kalutara',
        'kandy' => 'Kandy',
        'kegalle' => 'Kegalle',
        'kilinochchi' => 'Kilinochchi',
        'kurunegala' => 'Kurunegala',
        'mannar' => 'Mannar',
        'matale' => 'Matale',
        'matara' => 'Matara',
        'monaragala' => 'Monaragala',
        'mullaitivu' => 'Mullaitivu',
        'nuwara-eliya' => 'Nuwara Eliya',
        'polonnaruwa' => 'Polonnaruwa',
        'puttalam' => 'Puttalam',
        'ratnapura' => 'Ratnapura',
        'trincomalee' => 'Trincomalee',
        'vavuniya' => 'Vavuniya',
    ];

    /**
     * Official district key => province key mapping.
     *
     * @var array<string, string>
     */
    public const DISTRICT_TO_PROVINCE = [
        'colombo' => 'western',
        'gampaha' => 'western',
        'kalutara' => 'western',
        'kandy' => 'central',
        'matale' => 'central',
        'nuwara-eliya' => 'central',
        'galle' => 'southern',
        'matara' => 'southern',
        'hambantota' => 'southern',
        'jaffna' => 'northern',
        'kilinochchi' => 'northern',
        'mannar' => 'northern',
        'vavuniya' => 'northern',
        'mullaitivu' => 'northern',
        'batticaloa' => 'eastern',
        'ampara' => 'eastern',
        'trincomalee' => 'eastern',
        'kurunegala' => 'north-western',
        'puttalam' => 'north-western',
        'anuradhapura' => 'north-central',
        'polonnaruwa' => 'north-central',
        'badulla' => 'uva',
        'monaragala' => 'uva',
        'ratnapura' => 'sabaragamuwa',
        'kegalle' => 'sabaragamuwa',
    ];

    /**
     * Legacy non-district keys mapped only when a genuine district is unambiguous.
     *
     * @var array<string, string>
     */
    private const LEGACY_ALIASES = [
        'negombo' => 'gampaha',
    ];

    public static function normalizeDistrict(?string $district): ?string
    {
        if ($district === null) {
            return null;
        }

        $key = strtolower(trim($district));

        if ($key === '') {
            return null;
        }

        $key = self::LEGACY_ALIASES[$key] ?? $key;

        return array_key_exists($key, self::DISTRICTS) ? $key : null;
    }

    public static function normalizeProvince(?string $province): ?string
    {
        if ($province === null) {
            return null;
        }

        $key = strtolower(trim($province));

        return array_key_exists($key, self::PROVINCES) ? $key : null;
    }

    public static function provinceForDistrict(?string $district): ?string
    {
        $normalized = self::normalizeDistrict($district);

        return $normalized !== null ? (self::DISTRICT_TO_PROVINCE[$normalized] ?? null) : null;
    }

    public static function isConsistent(?string $province, ?string $district): bool
    {
        $normDistrict = self::normalizeDistrict($district);
        $normProvince = self::normalizeProvince($province);

        if ($normDistrict === null) {
            return true;
        }

        if ($normProvince === null) {
            return true;
        }

        return self::DISTRICT_TO_PROVINCE[$normDistrict] === $normProvince;
    }

    public static function provinceLabel(?string $province): ?string
    {
        $key = self::normalizeProvince($province);

        return $key !== null ? self::PROVINCES[$key] : null;
    }

    public static function districtLabel(?string $district): ?string
    {
        $key = self::normalizeDistrict($district);

        return $key !== null ? self::DISTRICTS[$key] : null;
    }

    /**
     * Build a portable SQL CASE expression resolving a stored location to its
     * canonical official district key (NULL for unknown/unassigned locations).
     */
    public static function districtCaseSql(string $locationSqlExpression): string
    {
        $cases = [];
        $normalized = "LOWER(TRIM(COALESCE({$locationSqlExpression}, '')))";

        foreach (self::LEGACY_ALIASES as $alias => $canonicalDistrict) {
            $cases[] = "WHEN '{$alias}' THEN '{$canonicalDistrict}'";
        }

        foreach (array_keys(self::DISTRICTS) as $district) {
            $cases[] = "WHEN '{$district}' THEN '{$district}'";
        }

        return "CASE {$normalized} ".implode(' ', $cases).' ELSE NULL END';
    }

    /**
     * Build a portable SQL CASE expression resolving a district expression to
     * its official province key (NULL for unknown/unassigned locations).
     */
    public static function provinceCaseSql(string $districtSqlExpression): string
    {
        $cases = [];
        $normalized = "LOWER(TRIM(COALESCE({$districtSqlExpression}, '')))";

        foreach (self::LEGACY_ALIASES as $alias => $canonicalDistrict) {
            $province = self::DISTRICT_TO_PROVINCE[$canonicalDistrict];
            $cases[] = "WHEN '{$alias}' THEN '{$province}'";
        }

        foreach (self::DISTRICT_TO_PROVINCE as $district => $province) {
            $cases[] = "WHEN '{$district}' THEN '{$province}'";
        }

        return "CASE {$normalized} ".implode(' ', $cases).' ELSE NULL END';
    }
}
