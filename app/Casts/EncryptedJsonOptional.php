<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class EncryptedJsonOptional implements CastsAttributes
{
    /**
     * Cast the given value on retrieval.
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        $payload = null;

        try {
            $payload = Crypt::decryptString((string) $value);
        } catch (DecryptException $e) {
            // Value may already be plaintext JSON (legacy). Use as-is.
            $payload = (string) $value;
        }

        $decoded = json_decode($payload, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // As a last resort, try to interpret newline-separated values
        if (str_contains((string) $payload, "\n")) {
            $arr = array_values(array_filter(array_map('trim', explode("\n", (string) $payload))));

            return $arr ?: null;
        }

        return null;
    }

    /**
     * Prepare the given value for storage.
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        // Accept array or JSON string
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                // treat as single string item
                $value = [$value];
            }
        }

        if (!is_array($value)) {
            $value = [$value];
        }

        $json = json_encode(array_values($value), JSON_UNESCAPED_UNICODE);

        return Crypt::encryptString($json);
    }
}
