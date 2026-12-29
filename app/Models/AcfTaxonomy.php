<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcfTaxonomy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'plural_label',
        'singular_label',
        'taxonomy_key',
        'description',
        'post_types',
        'hierarchical',
        'is_public',
        'publicly_queryable',
        'base_slug',
        'is_active',
    ];

    protected $casts = [
        'post_types' => 'array',
        'hierarchical' => 'boolean',
        'is_public' => 'boolean',
        'publicly_queryable' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function effectiveBaseSlug(): string
    {
        $slug = trim((string) ($this->base_slug ?: $this->taxonomy_key), '/');
        return $slug !== '' ? $slug : $this->taxonomy_key;
    }
}
