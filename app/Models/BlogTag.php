<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class BlogTag extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'meta_title', 'meta_description', 'meta_keywords', 'og_title', 'og_description', 'og_image', 'twitter_card', 'canonical_url', 'page_index',
    ];

    protected $casts = [
        'page_index' => 'boolean',
    ];

    public function posts()
    {
        return SectionPost::where('kind', 'blog')
            ->where(function ($query) {
                $query->whereJsonContains('tags', $this->slug)
                    ->orWhereJsonContains('tags', $this->name);
            });
    }

    public function getPostsCountAttribute(): int
    {
        return SectionPost::where('kind', 'blog')
            ->withoutTrashed()
            ->where(function ($query) {
                $query->whereJsonContains('tags', $this->slug)
                    ->orWhereJsonContains('tags', $this->name);
            })
            ->count();
    }

    public static function syncFromNames(array $tags): void
    {
        foreach ($tags as $tag) {
            $name = trim((string) $tag);
            if ($name === '') {
                continue;
            }
            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }

            static::firstOrCreate(
                ['slug' => $slug],
                ['name' => Str::headline($name), 'description' => null]
            );
        }
    }
}
