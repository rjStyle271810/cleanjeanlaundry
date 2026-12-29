<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcfPostType extends Model
{
    use HasFactory, SoftDeletes;

    public const DEFAULT_SUPPORTS = ['title', 'editor', 'featured_image'];

    public const AVAILABLE_SUPPORTS = [
        'title' => 'Title',
        'editor' => 'Editor',
        'featured_image' => 'Featured Image',
        'banner_image' => 'Banner Image',
        'author' => 'Author',
        'excerpt' => 'Excerpt',
        'mobile_banner' => 'Mobile Banner',
        'page_attributes' => 'Page Attributes',
    ];

    protected $fillable = [
        'plural_label',
        'singular_label',
        'post_type_key',
        'description',
        'menu_icon',
        'taxonomies',
        'is_public',
        'hierarchical',
        'publicly_queryable',
        'supports',
        'base_slug',
        'url_mode',
        'is_active',
        'is_builtin',
        'sort_order',
    ];

    protected $casts = [
        'taxonomies' => 'array',
        'supports' => 'array',
        'is_public' => 'boolean',
        'hierarchical' => 'boolean',
        'publicly_queryable' => 'boolean',
        'is_active' => 'boolean',
        'is_builtin' => 'boolean',
    ];

    public function supports(string $feature): bool
    {
        return in_array($feature, (array) ($this->supports ?? []), true);
    }

    public function supportsFeature(string $feature): bool
    {
        $list = $this->supports;
        if (!is_array($list)) {
            $list = self::DEFAULT_SUPPORTS;
        }
        return in_array($feature, $list, true);
    }

    public function effectiveBaseSlug(): string
    {
        $slug = trim((string) ($this->base_slug ?: $this->post_type_key), '/');
        return $slug !== '' ? $slug : $this->post_type_key;
    }

    public function tableName(): string
    {
        return \App\Support\CustomPostTypeTableManager::tableName($this);
    }

    public function linkedTaxonomies()
    {
        $keys = array_values(array_filter((array) $this->taxonomies));
        if (empty($keys)) {
            return collect();
        }
        return AcfTaxonomy::whereIn('taxonomy_key', $keys)
            ->where('is_active', true)
            ->orderBy('plural_label')
            ->get();
    }
}
