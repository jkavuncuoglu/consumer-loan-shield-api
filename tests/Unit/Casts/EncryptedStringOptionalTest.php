<?php

declare(strict_types=1);

namespace Tests\Unit\Casts;

use App\Casts\EncryptedStringOptional;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class EncryptedStringOptionalTest extends TestCase
{
    private EncryptedStringOptional $cast;
    private Model $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cast = new EncryptedStringOptional();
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

    public function test_get_decrypts_valid_encrypted_string(): void
    {
        $originalString = 'secret_password_123';
        $encrypted = Crypt::encryptString($originalString);

        $result = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($originalString, $result);
    }

    public function test_get_handles_legacy_plaintext_value(): void
    {
        $plaintextValue = 'legacy_plaintext_value';

        $result = $this->cast->get($this->model, 'test_field', $plaintextValue, []);

        $this->assertEquals($plaintextValue, $result);
    }

    public function test_get_handles_corrupted_encrypted_data_gracefully(): void
    {
        $corruptedData = 'definitely_not_valid_encrypted_data_12345';

        $result = $this->cast->get($this->model, 'test_field', $corruptedData, []);

        // Should return the corrupted data as-is rather than crashing
        $this->assertEquals($corruptedData, $result);
    }

    public function test_set_returns_null_for_null_value(): void
    {
        $result = $this->cast->set($this->model, 'test_field', null, []);

        $this->assertNull($result);
    }

    public function test_set_encrypts_string_value(): void
    {
        $stringValue = 'test_string_to_encrypt';

        $result = $this->cast->set($this->model, 'test_field', $stringValue, []);

        $this->assertIsString($result);
        $this->assertNotEquals($stringValue, $result); // Should be encrypted
        
        // Verify we can decrypt it back
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals($stringValue, $decrypted);
    }

    public function test_set_converts_number_to_string_and_encrypts(): void
    {
        $numberValue = 12345;

        $result = $this->cast->set($this->model, 'test_field', $numberValue, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals('12345', $decrypted);
    }

    public function test_set_converts_float_to_string_and_encrypts(): void
    {
        $floatValue = 123.456;

        $result = $this->cast->set($this->model, 'test_field', $floatValue, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals('123.456', $decrypted);
    }

    public function test_set_converts_boolean_to_string_and_encrypts(): void
    {
        $boolValue = true;

        $result = $this->cast->set($this->model, 'test_field', $boolValue, []);

        $this->assertIsString($result);
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals('1', $decrypted); // PHP converts true to '1'
    }

    public function test_roundtrip_encryption_decryption(): void
    {
        $originalString = 'sensitive_user_data_12345';

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $originalString, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($originalString, $decrypted);
    }

    public function test_roundtrip_with_unicode_characters(): void
    {
        $unicodeString = 'Special chars: áéíóú ñ 你好 🚗 émojis';

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $unicodeString, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($unicodeString, $decrypted);
    }

    public function test_roundtrip_with_special_characters(): void
    {
        $specialString = 'Password: $ecr3t!@#$%^&*()_+-=[]{}|;:,.<>?';

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $specialString, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($specialString, $decrypted);
    }

    public function test_roundtrip_with_newlines_and_whitespace(): void
    {
        $stringWithWhitespace = "Line 1\nLine 2\n\tTabbed line\n  Spaced line  ";

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $stringWithWhitespace, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($stringWithWhitespace, $decrypted);
    }

    public function test_set_handles_empty_string(): void
    {
        $emptyString = '';

        $result = $this->cast->set($this->model, 'test_field', $emptyString, []);

        $this->assertIsString($result);
        $this->assertNotEmpty($result); // Should still be encrypted
        
        $decrypted = Crypt::decryptString($result);
        $this->assertEquals('', $decrypted);
    }

    public function test_get_handles_empty_encrypted_string(): void
    {
        $encrypted = Crypt::encryptString('');

        $result = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals('', $result);
    }

    public function test_encryption_produces_different_results_for_same_input(): void
    {
        $sameString = 'identical_input';

        $encrypted1 = $this->cast->set($this->model, 'test_field', $sameString, []);
        $encrypted2 = $this->cast->set($this->model, 'test_field', $sameString, []);

        // Laravel's encryption includes random elements, so same input produces different encrypted values
        $this->assertNotEquals($encrypted1, $encrypted2);
        
        // But both should decrypt to the same value
        $decrypted1 = Crypt::decryptString($encrypted1);
        $decrypted2 = Crypt::decryptString($encrypted2);
        $this->assertEquals($decrypted1, $decrypted2);
        $this->assertEquals($sameString, $decrypted1);
    }

    public function test_handles_very_long_strings(): void
    {
        $longString = str_repeat('This is a very long string. ', 1000); // ~28KB string

        // Encrypt
        $encrypted = $this->cast->set($this->model, 'test_field', $longString, []);
        
        // Decrypt
        $decrypted = $this->cast->get($this->model, 'test_field', $encrypted, []);

        $this->assertEquals($longString, $decrypted);
        $this->assertEquals(28000, strlen($longString), 'String should be approximately 28KB');
    }
}