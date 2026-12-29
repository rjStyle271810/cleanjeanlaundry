<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class BlogCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'parent_id',
        'banner_image',
        'thumbnail_image',
        'sort_order',
        'meta_title', 'meta_description', 'meta_keywords', 'og_title', 'og_description', 'og_image', 'twitter_card', 'canonical_url', 'page_index',
    ];

    protected $casts = [
        'page_index' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function posts()
    {
        return SectionPost::where('kind', 'blog')
            ->whereJsonContains('categories', $this->slug);
    }

    public function getPostsCountAttribute(): int
    {
        return SectionPost::where('kind', 'blog')
            ->withoutTrashed()
            ->whereJsonContains('categories', $this->slug)
            ->count();
    }

    public static function listForOptions(): array
    {
        $fromDb = static::orderBy('name')->pluck('name', 'slug')->all();
        $fromConfig = config('blog-categories', []);

        return array_replace($fromConfig, $fromDb);
    }
}
