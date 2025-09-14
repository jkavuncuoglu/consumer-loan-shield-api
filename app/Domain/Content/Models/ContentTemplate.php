<?php

namespace App\Domain\Content\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Domain\Security\Models\User;

class ContentTemplate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'type',
        'content',
        'fields_schema',
        'preview_image',
        'is_active',
        'is_system',
        'category',
        'tags',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'fields_schema' => 'array',
        'tags' => 'array',
        'is_active' => 'boolean',
        'is_system' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function getPreviewImageUrlAttribute(): ?string
    {
        if (!$this->preview_image) {
            return null;
        }

        return asset('storage/' . $this->preview_image);
    }

    public function renderContent(array $data = []): string
    {
        $content = $this->content;
        
        // Simple template variable replacement
        foreach ($data as $key => $value) {
            $content = str_replace("{{$key}}", $value, $content);
        }

        return $content;
    }

    public function getRequiredFields(): array
    {
        return collect($this->fields_schema ?? [])
            ->where('required', true)
            ->pluck('name')
            ->toArray();
    }

    public function validateData(array $data): array
    {
        $errors = [];
        $schema = $this->fields_schema ?? [];

        foreach ($schema as $field) {
            $name = $field['name'];
            $required = $field['required'] ?? false;
            $type = $field['type'] ?? 'text';

            if ($required && empty($data[$name])) {
                $errors[$name] = "The {$name} field is required.";
                continue;
            }

            if (!empty($data[$name])) {
                switch ($type) {
                    case 'email':
                        if (!filter_var($data[$name], FILTER_VALIDATE_EMAIL)) {
                            $errors[$name] = "The {$name} must be a valid email address.";
                        }
                        break;
                    case 'url':
                        if (!filter_var($data[$name], FILTER_VALIDATE_URL)) {
                            $errors[$name] = "The {$name} must be a valid URL.";
                        }
                        break;
                    case 'number':
                        if (!is_numeric($data[$name])) {
                            $errors[$name] = "The {$name} must be a number.";
                        }
                        break;
                }
            }
        }

        return $errors;
    }
}