<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

/**
 * Standard RFC 6238 TOTP (HMAC-SHA1, 6 digits, 30-second window) + hashed recovery codes.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes($length);
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[ord($bytes[$i]) & 31];
        }

        return $secret;
    }

    public static function otpAuthUri(string $issuer, string $account, string $secret): string
    {
        $label = rawurlencode($issuer.':'.$account);

        return 'otpauth://totp/'.$label
            .'?secret='.rawurlencode($secret)
            .'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits=6&period=30';
    }

    public static function codeAt(string $base32Secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
    {
        $key = self::base32Decode($base32Secret);
        $counter = (int) floor(($timestamp ?? time()) / $period);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function verify(string $base32Secret, string $code, ?int $timestamp = null, int $window = 1): bool
    {
        $clean = preg_replace('/\s+/', '', trim($code)) ?? '';
        if (! preg_match('/^\d{6}$/', $clean)) {
            return false;
        }

        $now = $timestamp ?? time();
        for ($drift = -$window; $drift <= $window; $drift++) {
            $expected = self::codeAt($base32Secret, $now + ($drift * 30));
            if (hash_equals($expected, $clean)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generate plaintext recovery codes + their bcrypt hashes.
     *
     * @return array{plain: array<int, string>, hashed: array<int, string>}
     */
    public static function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(bin2hex(random_bytes(3)).'-'.bin2hex(random_bytes(3)));
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return ['plain' => $plain, 'hashed' => $hashed];
    }

    /**
     * Verify & consume a single-use recovery code. Returns remaining hashes or null if invalid.
     *
     * @param  array<int, string>  $hashedCodes
     * @return array<int, string>|null
     */
    public static function consumeRecoveryCode(array $hashedCodes, string $submitted): ?array
    {
        $normalized = strtoupper(trim($submitted));
        foreach ($hashedCodes as $idx => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($hashedCodes[$idx]);

                return array_values($hashedCodes);
            }
        }

        return null;
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $bits = '';
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($val === false) {
                continue;
            }
            $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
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
