<?php

declare(strict_types=1);

namespace Tests\Unit\Casts;

use App\Casts\EncryptedJsonOptional;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EncryptedJsonOptionalTest extends TestCase
{
    private EncryptedJsonOptional $cast;
    private Model $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cast = new EncryptedJsonOptional();
        $this->model = new class extends Model
        {
            protected $fillable = ['test_field'];
        };
    }

    public function test_get_returns_null_for_null_value(): void
    {
        $result = $this->cast->get($this->model, 'test_field', null, []);

        $this->assertNull($result);
    }

    public function test_get_returns_null_for_empty_string(): void
    {
        $result = $this->cast->get($this->model, 'test_field', '', []);

        $this->assertNull($result);
    }

    public function test_get_decrypts_valid_encrypted_json(): void
    {
        $originalData = ['item1', 'item2', 'item3'];
        $json = json_encode($originalData);
        $encrypted = Crypt::encryptString($json);

        $result = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($originalData, $result);
    }

    public function test_get_handles_legacy_plaintext_json(): void
    {
        $originalData = ['legacy1', 'legacy2'];
        $plaintextJson = json_encode($originalData);

        $result = $this->cast->get($this->model, 'test_field', $plaintextJson, []);

        $this->assertEquals($originalData, $result);
    }

    public function test_get_handles_newline_separated_values(): void
    {
        $newlineSeparated = "value1\nvalue2\nvalue3\n\n"; // Including empty lines

        $result = $this->cast->get($this->model, 'test_field', $newlineSeparated, []);

        $this->assertEquals(['value1', 'value2', 'value3'], $result);
    }

    public function test_get_handles_encrypted_newline_separated_values(): void
    {
        $newlineSeparated = "encrypted1\nencrypted2\nencrypted3";
        $encrypted = Crypt::encryptString($newlineSeparated);

        $result = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals(['encrypted1', 'encrypted2', 'encrypted3'], $result);
    }

    public function test_get_returns_null_for_invalid_data(): void
    {
        $invalidData = 'this is not json and not newline separated';

        $result = $this->cast->get($this->model, 'test_field', $invalidData, []);

        $this->assertNull($result);
    }

    public function test_get_returns_null_for_corrupted_encrypted_data(): void
    {
        $corruptedEncrypted = 'corrupted_encrypted_data_that_cannot_be_decrypted';

        $result = $this->cast->get($this->model, 'test_field', $corruptedEncrypted, []);

        $this->assertNull($result);
    }

    public function test_set_returns_null_for_null_value(): void
    {
        $result = $this->cast->set($this->model, 'test_field', null, []);

        $this->assertNull($result);
    }

    public function test_set_encrypts_array_value(): void
    {
        $arrayValue = ['test1', 'test2', 'test3'];

        $result = $this->cast->set($this->model, 'test_field', $arrayValue, []);

        $this->assertIsString($result);
        
        // Verify we can decrypt it back
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals(json_encode($arrayValue), $decrypted);
    }

    public function test_set_converts_valid_json_string_to_array(): void
    {
        $jsonString = '["json1", "json2"]';
        $expectedArray = ['json1', 'json2'];

        $result = $this->cast->set($this->model, 'test_field', $jsonString, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals(json_encode($expectedArray), $decrypted);
    }

    public function test_set_converts_single_string_to_array(): void
    {
        $singleString = 'single_value';

        $result = $this->cast->set($this->model, 'test_field', $singleString, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals(json_encode(['single_value']), $decrypted);
    }

    public function test_set_converts_non_array_to_array(): void
    {
        $numberValue = 42;

        $result = $this->cast->set($this->model, 'test_field', $numberValue, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals(json_encode([42]), $decrypted);
    }

    public function test_set_preserves_array_values_only(): void
    {
        $mixedArray = ['string', 123, null, false, 'another'];

        $result = $this->cast->set($this->model, 'test_field', $mixedArray, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $decodedArray = json_decode($decrypted, true);
        
        // Verify it uses array_values to reindex
        $this->assertEquals(['string', 123, null, false, 'another'], $decodedArray);
    }

    public function test_roundtrip_encryption_decryption(): void
    {
        $originalData = ['item1', 'item2', 'item3'];

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $originalData, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($originalData, $decrypted);
    }

    public function test_roundtrip_with_unicode_characters(): void
    {
        $unicodeData = ['émojis: 🚗', 'special: áéíóú', 'chinese: 你好'];

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $unicodeData, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($unicodeData, $decrypted);
    }

    public function test_set_handles_empty_array(): void
    {
        $emptyArray = [];

        $result = $this->cast->set($this->model, 'test_field', $emptyArray, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals('[]', $decrypted);
    }

    public function test_get_handles_empty_encrypted_array(): void
    {
        $emptyJson = '[]';
        $encrypted = Crypt::encryptString($emptyJson);

        $result = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals([], $result);
    }
}