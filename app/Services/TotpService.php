<?php

namespace App\Services;

use App\Models\UserSecuritySetting;
use Illuminate\Support\Facades\Hash;

/**
 * Zero-dependency RFC 6238 TOTP and single-use recovery code helper.
 *
 * Works fully offline without external services or PHP image extensions.
 */
final class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const DEFAULT_PERIOD = 30;

    private const DEFAULT_DIGITS = 6;

    /**
     * Generate a cryptographically random Base32 TOTP secret (160 bits by default).
     */
    public function generateSecret(int $byteLength = 20): string
    {
        return self::base32Encode(random_bytes($byteLength));
    }

    /**
     * Format a Base32 secret in groups of 4 characters for easier manual entry.
     */
    public function formatSecret(string $secret): string
    {
        return trim(chunk_split($this->normaliseSecret($secret), 4, ' '));
    }

    /**
     * Build a standard otpauth:// URI compatible with Google Authenticator, Authy,
     * 1Password, Apple Passwords, and similar TOTP apps.
     */
    public function provisioningUri(
        string $secret,
        string $accountName,
        string $issuer = 'WeddingSphere',
    ): string {
        $label = rawurlencode($issuer.':'.$accountName);
        $query = http_build_query([
            'secret' => $this->normaliseSecret($secret),
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => self::DEFAULT_DIGITS,
            'period' => self::DEFAULT_PERIOD,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'otpauth://totp/'.$label.'?'.$query;
    }

    /**
     * Compute the 6-digit TOTP code for the given secret and Unix timestamp.
     */
    public function codeAt(
        string $secret,
        ?int $timestamp = null,
        int $period = self::DEFAULT_PERIOD,
        int $digits = self::DEFAULT_DIGITS,
    ): string {
        $key = self::base32Decode($this->normaliseSecret($secret));

        if ($key === '') {
            return str_repeat('0', $digits);
        }

        $counter = intdiv($timestamp ?? time(), $period);
        $binaryCounter = pack('J', $counter);
        $hmac = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hmac[strlen($hmac) - 1]) & 0x0F;

        $value = ((ord($hmac[$offset]) & 0x7F) << 24)
            | ((ord($hmac[$offset + 1]) & 0xFF) << 16)
            | ((ord($hmac[$offset + 2]) & 0xFF) << 8)
            | (ord($hmac[$offset + 3]) & 0xFF);

        $mod = 10 ** $digits;

        return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a user-supplied TOTP code allowing a ±$window time-step drift.
     */
    public function verify(
        string $secret,
        string $code,
        int $window = 1,
        ?int $timestamp = null,
    ): bool {
        $cleanCode = preg_replace('/\s+|-/', '', $code) ?? '';

        if (! preg_match('/^\d{'.self::DEFAULT_DIGITS.'}$/', $cleanCode)) {
            return false;
        }

        $now = $timestamp ?? time();

        for ($step = -$window; $step <= $window; $step++) {
            $candidate = $this->codeAt($secret, $now + ($step * self::DEFAULT_PERIOD));

            if (hash_equals($candidate, $cleanCode)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate plain-text single-use recovery codes (e.g. A1B2-C3D4).
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $hex = strtoupper(bin2hex(random_bytes(4)));
            $codes[] = substr($hex, 0, 4).'-'.substr($hex, 4, 4);
        }

        return $codes;
    }

    /**
     * Hash recovery codes before storing them in user_security_settings.
     *
     * @param  list<string>  $plainCodes
     * @return list<string>
     */
    public function hashRecoveryCodes(array $plainCodes): array
    {
        return array_values(array_map(
            fn (string $code): string => Hash::make($this->normaliseRecoveryCode($code)),
            $plainCodes,
        ));
    }

    /**
     * Verify and consume a single recovery code so it cannot be reused.
     */
    public function consumeRecoveryCode(UserSecuritySetting $settings, string $code): bool
    {
        $normalised = $this->normaliseRecoveryCode($code);

        if ($normalised === '') {
            return false;
        }

        $stored = is_array($settings->recovery_codes) ? array_values($settings->recovery_codes) : [];

        foreach ($stored as $index => $hashed) {
            if (! is_string($hashed) || $hashed === '') {
                continue;
            }

            if (Hash::check($normalised, $hashed)) {
                unset($stored[$index]);
                $settings->recovery_codes = array_values($stored);
                $settings->save();

                return true;
            }
        }

        return false;
    }

    public function normaliseRecoveryCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private function normaliseSecret(string $secret): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $secret));
    }

    private static function base32Encode(string $data): string
    {
        $bits = '';

        for ($i = 0, $len = strlen($data); $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $output = '';

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }

            $output .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $output;
    }

    private static function base32Decode(string $encoded): string
    {
        $bits = '';

        for ($i = 0, $len = strlen($encoded); $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $encoded[$i]);

            if ($pos === false) {
                continue;
            }

            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $output = '';

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}
