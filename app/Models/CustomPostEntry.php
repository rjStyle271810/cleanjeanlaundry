<?php

namespace App\Models;

use App\Support\CustomPostTypeTableManager;
use App\Traits\HasCustomFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomPostEntry extends Model
{
    use HasFactory, SoftDeletes, HasCustomFields;

    protected $table = 'custom_post_entries';

    protected $fillable = [
        'parent_id',
        'author_id',
        'title',
        'slug',
        'original_slug',
        'excerpt',
        'content',
        'image',
        'banner_image',
        'categories',
        'status',
        'published_at',
        'sort_order',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_title',
        'og_description',
        'og_image',
        'canonical_url',
        'twitter_card',
        'twitter_title',
        'twitter_description',
        'twitter_image',
        'page_index',
    ];

    protected $casts = [
        'categories' => 'array',
        'published_at' => 'datetime',
        'page_index' => 'boolean',
    ];

    public static function forType(AcfPostType $postType, array $attributes = []): self
    {
        $table = CustomPostTypeTableManager::ensureTable($postType);
        $instance = new static($attributes);
        $instance->setTable($table);
        return $instance;
    }

    public static function queryForType(AcfPostType $postType)
    {
        return self::forType($postType)->newQuery();
    }

    public function getAcfEntityType(): string
    {
        return $this->getTable();
    }

    public function newInstance($attributes = [], $exists = false)
    {
        $model = parent::newInstance($attributes, $exists);
        $model->setTable($this->getTable());
        return $model;
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->publicationDue();
    }

    public function scopePublicationDue($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('published_at')->orWhere('published_at', '<=', now());
        });
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->isFuture();
    }
}
