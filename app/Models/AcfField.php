<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcfField extends Model
{
    use HasFactory;

    protected $fillable = [
        'field_group_id',
        'parent_id',
        'label',
        'name',
        'key',
        'type',
        'instructions',
        'required',
        'default_value',
        'options',
        'sort_order',
    ];

    protected $casts = [
        'required' => 'boolean',
        'options' => 'array',
    ];

    protected static function booted()
    {
        static::creating(function ($field) {
            if (empty($field->key)) {
                $field->key = 'field_' . \Illuminate\Support\Str::random(12);
            }
        });
    }

    public function group()
    {
        return $this->belongsTo(AcfFieldGroup::class, 'field_group_id');
    }

    public function parent()
    {
        return $this->belongsTo(AcfField::class, 'parent_id');
    }

    public function subFields()
    {
        return $this->hasMany(AcfField::class, 'parent_id')->orderBy('sort_order');
    }

    public static function formatTextarea(string $text, ?string $newLines): string
    {
        if ($newLines === 'wpautop') {
            $parts = preg_split('/\r?\n\r?\n+/', trim($text)) ?: [];
            return implode('', array_map(
                fn ($p) => '<p>' . nl2br(e(trim($p))) . '</p>',
                array_filter($parts, fn ($p) => $p !== '')
            ));
        }
        if ($newLines === 'br') {
            return nl2br(e($text));
        }
        return $text;
    }

    public static function renderTextareaHtml(string $text, ?string $newLines): string
    {
        if ($newLines === 'wpautop' || $newLines === 'br') {
            return self::formatTextarea($text, $newLines);
        }
        return e($text);
    }
}
