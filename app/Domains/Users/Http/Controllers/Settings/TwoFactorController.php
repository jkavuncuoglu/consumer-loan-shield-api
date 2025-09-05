<?php

namespace App\Domains\Users\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorController extends Controller
{
    /**
     * Show the user's two-factor authentication settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        $data = [
            'enabled' => (bool) $user->two_factor_enabled,
            // Expose whether recovery codes exist (but not the actual codes)
            'hasRecoveryCodes' => !empty($user->two_factor_recovery_codes),
        ];

        // Show recovery codes only once (after enable/regenerate) using flash data
        if ($request->session()->has('recovery_codes')) {
            $data['recoveryCodes'] = $request->session()->get('recovery_codes');
        }

        // If 2FA is not enabled yet, provide an otpauth URL preview so client can render QR during setup.
        if (!$data['enabled']) {
            $secret = $this->generateBase32Secret();
            $data['provisioning'] = [
                'secret' => $secret,
                'otpauth_url' => $this->makeOtpAuthUrl($user->email, $secret),
            ];
            // Note: We do not persist this temporary secret. The client should send the secret back on enable.
        }

        return Inertia::render('profile/TwoFactor', $data);
    }

    /**
     * Enable two-factor authentication for the user.
     * Minimal flow: expects current_password, secret (base32), and a code (ignored for now).
     */
    public function enable(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'secret' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        // Validate the TOTP code against the provided secret; only enable if correct
        $secret = strtoupper(str_replace([' ', '-'], '', $validated['secret']));
        $code = preg_replace('/\D+/', '', $validated['code']);
        if (!$this->verifyTotpCode($secret, $code)) {
            return back()->withErrors(['code' => 'The provided authentication code is invalid.']);
        }

        $user = $request->user();

        $codes = $this->generateRecoveryCodes();
        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = $codes; // encrypted:array cast will handle serialization/encryption
        $user->two_factor_enabled = true;
        $user->save();

        // Flash recovery codes so they are visible once after redirect
        $request->session()->flash('recovery_codes', $codes);

        return to_route('profile.two-factor.edit');
    }

    /**
     * Disable two-factor authentication for the user.
     */
    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $user->two_factor_enabled = false;
        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->save();

        return to_route('profile.two-factor.edit');
    }

    /**
     * Regenerate two-factor recovery codes.
     */
    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        if (!$user->two_factor_enabled) {
            return to_route('profile.two-factor.edit');
        }

        $codes = $this->generateRecoveryCodes();
        $user->two_factor_recovery_codes = $codes; // encrypted:array cast will handle serialization/encryption
        $user->save();

        // Flash new codes so they are shown once
        $request->session()->flash('recovery_codes', $codes);

        return to_route('profile.two-factor.edit');
    }

    /**
     * Build an otpauth URL for TOTP apps.
     */
    private function makeOtpAuthUrl(string $email, string $secret): string
    {
        $issuer = rawurlencode(config('app.name', 'App'));
        $label = rawurlencode($email);

        // Standard TOTP otpauth URL
        return sprintf('otpauth://totp/%s:%s?secret=%s&issuer=%s', $issuer, $label, $secret, $issuer);
    }

    /**
     * Generate a base32 encoded random secret (compatible with TOTP apps).
     */
    private function generateBase32Secret(int $length = 20): string
    {
        // 20 bytes ~ 160 bits, typical for TOTP
        $random = random_bytes($length);

        return $this->base32Encode($random);
    }

    /**
     * Generate a set of human-readable recovery codes.
     */
    private function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            // 10 random bytes -> 20 hex chars, split by hyphen for readability
            $code = strtoupper(bin2hex(random_bytes(5)));
            $codes[] = substr($code, 0, 5) . '-' . substr($code, 5, 5);
        }

        return $codes;
    }

    /**
     * Base32 encode (RFC 4648) without padding.
     */
    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $binaryString = '';
        foreach (str_split($data) as $c) {
            $binaryString .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $chunks = str_split($binaryString, 5);
        $base32 = '';
        foreach ($chunks as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $base32 .= $alphabet[bindec($chunk)];
        }

        return $base32; // no padding for simplicity
    }

    /**
     * Base32 decode (RFC 4648) without padding.
     */
    private function base32Decode(string $base32): string
    {
        $base32 = strtoupper($base32);
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $lookup = array_flip(str_split($alphabet));
        $bits = '';
        $base32 = preg_replace('/[^A-Z2-7]/', '', $base32 ?? '');
        foreach (str_split($base32) as $char) {
            if (!isset($lookup[$char])) {
                continue;
            }
            $bits .= str_pad(decbin($lookup[$char]), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $bytes .= chr(bindec($chunk));
            }
        }

        return $bytes;
    }

    /**
     * Generate a TOTP for a given timestamp.
     */
    private function generateTotp(string $secretBase32, int $timestamp, int $digits = 6, int $period = 30): string
    {
        $secret = $this->base32Decode($secretBase32);
        $counter = intdiv($timestamp, $period);
        $binaryCounter = pack('N*', 0) . pack('N*', $counter); // 64-bit big-endian
        $hash = hash_hmac('sha1', $binaryCounter, $secret, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $segment = substr($hash, $offset, 4);
        $value = unpack('N', $segment)[1] & 0x7FFFFFFF;
        $mod = 10 ** $digits;

        return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a TOTP code with a small time-window tolerance.
     */
    private function verifyTotpCode(string $secretBase32, string $code, int $window = 1, int $digits = 6, int $period = 30): bool
    {
        $now = time();
        for ($i = -$window; $i <= $window; $i++) {
            $ts = $now + ($i * $period);
            if (hash_equals($this->generateTotp($secretBase32, $ts, $digits, $period), str_pad($code, $digits, '0', STR_PAD_LEFT))) {
                return true;
            }
        }

        return false;
    }
}
