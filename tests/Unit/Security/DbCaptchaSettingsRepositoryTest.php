<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Domain\Security\Infrastructure\Repositories\DbCaptchaSettingsRepository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DbCaptchaSettingsRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->longText('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_defaults_are_returned_when_no_row_exists(): void
    {
        $repo = new DbCaptchaSettingsRepository();

        $all = $repo->getAll();

        $this->assertIsArray($all);
        $this->assertFalse($all['enabled']);
        $this->assertSame('recaptcha_v3', $all['provider']);
        $this->assertArrayHasKey('actions', $all);
        $this->assertArrayHasKey('comment', $all['actions']);
        $this->assertArrayHasKey('contact', $all['actions']);
    }

    public function test_values_merge_with_defaults_and_nested_actions(): void
    {
        DB::table('settings')->insert([
            'key' => 'captcha',
            'value' => json_encode([
                'enabled' => true,
                'actions' => ['waitlist' => 'waitlist'],
                'v3_min_score' => 0.9,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $repo = new DbCaptchaSettingsRepository();
        $all = $repo->getAll();

        $this->assertTrue($all['enabled']);
        $this->assertSame(0.9, $all['v3_min_score']);
        $this->assertArrayHasKey('comment', $all['actions']);
        $this->assertArrayHasKey('contact', $all['actions']);
        $this->assertArrayHasKey('waitlist', $all['actions']);
    }

    public function test_setAll_upserts_settings(): void
    {
        $repo = new DbCaptchaSettingsRepository();

        $repo->setAll([
            'enabled' => true,
            'actions' => ['waitlist' => 'waitlist'],
        ]);

        $row = DB::table('settings')->where('key', 'captcha')->first();
        $this->assertNotNull($row);

        $payload = json_decode($row->value, true);
        $this->assertTrue($payload['enabled']);

        // Update again
        $repo->setAll([
            'enabled' => false,
            'actions' => ['contact' => 'contact'],
        ]);

        $row2 = DB::table('settings')->where('key', 'captcha')->first();
        $payload2 = json_decode($row2->value, true);
        $this->assertFalse($payload2['enabled']);
        $this->assertArrayHasKey('contact', $payload2['actions']);
    }
}
