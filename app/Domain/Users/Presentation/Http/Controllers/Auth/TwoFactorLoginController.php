<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Auth;

use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorLoginController extends Controller
{
    /**
     * Show the two-factor challenge page.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $pendingId = $request->session()->get('two_factor:id');
        if (!$pendingId) {
            return redirect()->route('login');
        }

        $canResetPassword = Route::has('password.request');

        return Inertia::render('auth/TwoFactorChallenge', [
            'canResetPassword' => $canResetPassword,
        ]);
    }

    /**
     * Verify the provided TOTP or recovery code and complete login.
     */
    public function store(Request $request): RedirectResponse
    {
        $pendingId = $request->session()->get('two_factor:id');
        if (!$pendingId) {
            return redirect()->route('login');
        }

        /** @var User|null $user */
        $user = User::find($pendingId);
        if (!$user) {
            $this->clearPending($request);

            return redirect()->route('login');
        }

        // If user no longer has 2FA enabled, just log them in
        if (!$user->two_factor_enabled) {
            $remember = (bool) $request->session()->pull('two_factor:remember', false);
            $this->clearPending($request);
            Auth::login($user, $remember);
            $request->session()->regenerate();

            $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
                ? route('admin.dashboard', absolute: false)
                : route('dashboard', absolute: false);

            return redirect()->intended($target);
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'required_without:recovery_code'], // TOTP code (6 digits usually)
            'recovery_code' => ['nullable', 'string', 'required_without:code'],
        ]);

        $totp = trim((string) ($data['code'] ?? ''));
        $recovery = trim((string) ($data['recovery_code'] ?? ''));

        $verified = false;

        if ($totp !== '') {
            $totp = preg_replace('/\D+/', '', $totp);
            $secret = strtoupper(str_replace([' ', '-'], '', (string) $user->two_factor_secret));
            if ($secret && $this->verifyTotpCode($secret, $totp)) {
                $verified = true;
            }
        } elseif ($recovery !== '') {
            $verified = $this->attemptConsumeRecoveryCode($user, $recovery);
        }

        if (! $verified) {
            return back()->withErrors([
                'code' => 'The provided authentication code is invalid.',
            ]);
        }

        $remember = (bool) $request->session()->pull('two_factor:remember', false);
        $this->clearPending($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $target = ($user && $user->can('access-admin') && $user->can('view-dashboard'))
            ? route('admin.dashboard', absolute: false)
            : route('dashboard', absolute: false);

        return redirect()->intended($target);
    }

    private function clearPending(Request $request): void
    {
        $request->session()->forget(['two_factor:id', 'two_factor:remember']);
    }

    private function attemptConsumeRecoveryCode(User $user, string $input): bool
    {
        $inputNorm = strtoupper(str_replace([' ', '-'], '', $input));
        $codes = $user->two_factor_recovery_codes ?? [];
        if (!is_array($codes)) {
            $codes = [];
        }
        $normalized = array_map(fn ($c) => strtoupper(str_replace([' ', '-'], '', (string) $c)), $codes);
        $idx = array_search($inputNorm, $normalized, true);
        if ($idx === false) {
            return false;
        }
        // consume the code
        array_splice($codes, $idx, 1);
        $user->two_factor_recovery_codes = $codes;
        $user->save();

        return true;
    }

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

    private function generateTotp(string $secretBase32, int $timestamp, int $digits = 6, int $period = 30): string
    {
        $secret = $this->base32Decode($secretBase32);
        $counter = intdiv($timestamp, $period);
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $secret, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $segment = substr($hash, $offset, 4);
        $value = unpack('N', $segment)[1] & 0x7FFFFFFF;
        $mod = 10 ** $digits;

        return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
    }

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
