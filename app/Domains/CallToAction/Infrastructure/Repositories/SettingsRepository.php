<?php

namespace App\Domains\CallToAction\Infrastructure\Repositories;

use Illuminate\Support\Facades\DB;

class SettingsRepository
{
    private const KEY = 'cta';

    public function getAll(): array
    {
        $row = DB::table('settings')->where('key', self::KEY)->first();
        $defaults = [
            'max_per_post' => 3,
            'auto_inject_enabled' => true,
            'tracking_enabled' => true,
            'disclosure_enabled' => false,
            'disclosure_text' => 'Some links may be affiliate links. We may earn a commission at no extra cost to you.',
        ];
        if (!$row) {
            return $defaults;
        }
        $val = json_decode($row->value ?? '{}', true) ?: [];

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
