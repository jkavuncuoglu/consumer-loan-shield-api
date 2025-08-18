<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\DB;

class CaptchaSettingsRepository
{
    private const KEY = 'captcha';

    public function getAll(): array
    {
        $row = DB::table('settings')->where('key', self::KEY)->first();
        $defaults = [
            'enabled' => false,
            'provider' => 'recaptcha_v3', // recaptcha_v3 | hcaptcha
            'site_key' => '',
            'secret_key' => '',
            'v3_min_score' => 0.5,
            'actions' => [
                'comment' => 'comment',
                'contact' => 'contact',
            ],
            'honeypot_enabled' => true,
            'honeypot_field' => 'company',
            'min_submit_seconds' => 2,
        ];
        if (!$row) return $defaults;
        $val = json_decode($row->value ?? '{}', true) ?: [];
        // merge nested 'actions' defaults
        if (!isset($val['actions']) || !is_array($val['actions'])) {
            $val['actions'] = [];
        }
        $val['actions'] = array_merge($defaults['actions'], $val['actions']);
        return array_merge($defaults, $val);
    }

    public function setAll(array $values): void
    {
        $existing = DB::table('settings')->where('key', self::KEY)->first();
        $payload = json_encode($values);
        if ($existing) {
            DB::table('settings')->where('key', self::KEY)->update([
                'value' => $payload,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('settings')->insert([
                'key' => self::KEY,
                'value' => $payload,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
