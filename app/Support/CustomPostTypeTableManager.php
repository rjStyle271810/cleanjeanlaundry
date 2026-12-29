<?php

namespace App\Support;

use App\Models\AcfPostType;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CustomPostTypeTableManager
{
    public static function tableName(AcfPostType $postType): string
    {
        $clean = preg_replace('/[^a-z0-9_]/', '_', strtolower($postType->post_type_key));
        return 'cpt_' . trim((string) $clean, '_');
    }

    public static function ensureTable(AcfPostType $postType): string
    {
        $table = self::tableName($postType);
        $hasTax = !empty(array_filter((array) $postType->taxonomies));

        if (!Schema::hasTable($table)) {
            Schema::create($table, function (Blueprint $t) use ($postType, $hasTax) {
                $t->id();
                if ($postType->hierarchical) {
                    $t->unsignedBigInteger('parent_id')->nullable()->index();
                }
                $t->unsignedBigInteger('author_id')->nullable()->index();
                $t->string('title');
                $t->string('slug', 191)->unique();
                $t->string('original_slug', 191)->nullable();
                if ($postType->supportsFeature('excerpt')) {
                    $t->text('excerpt')->nullable();
                }
                if ($postType->supportsFeature('editor')) {
                    $t->longText('content')->nullable();
                }
                if ($postType->supportsFeature('featured_image')) {
                    $t->string('image')->nullable();
                }
                if ($postType->supportsFeature('banner_image')) {
                    $t->string('banner_image')->nullable();
                }
                if ($postType->supportsFeature('mobile_banner')) {
                    $t->string('mobile_image')->nullable();
                }
                if ($hasTax) {
                    $t->json('categories')->nullable();
                }
                $t->string('status', 20)->default('published')->index();
                $t->timestamp('published_at')->nullable()->index();
                $t->integer('sort_order')->default(0);
                if ($postType->publicly_queryable) {
                    $t->string('meta_title')->nullable();
                    $t->text('meta_description')->nullable();
                    $t->string('meta_keywords')->nullable();
                    $t->string('og_title')->nullable();
                    $t->text('og_description')->nullable();
                    $t->string('og_image')->nullable();
                    $t->string('canonical_url')->nullable();
                    $t->string('twitter_card', 40)->nullable();
                    $t->string('twitter_title')->nullable();
                    $t->text('twitter_description')->nullable();
                    $t->string('twitter_image')->nullable();
                }
                $t->softDeletes();
                $t->timestamps();
            });

            return $table;
        }

        // Non-destructively add any newly enabled columns to existing table
        Schema::table($table, function (Blueprint $t) use ($table, $postType, $hasTax) {
            if ($postType->hierarchical && !Schema::hasColumn($table, 'parent_id')) {
                $t->unsignedBigInteger('parent_id')->nullable()->index();
            }
            if ($postType->supportsFeature('excerpt') && !Schema::hasColumn($table, 'excerpt')) {
                $t->text('excerpt')->nullable();
            }
            if ($postType->supportsFeature('editor') && !Schema::hasColumn($table, 'content')) {
                $t->longText('content')->nullable();
            }
            if ($postType->supportsFeature('featured_image') && !Schema::hasColumn($table, 'image')) {
                $t->string('image')->nullable();
            }
            if ($postType->supportsFeature('banner_image') && !Schema::hasColumn($table, 'banner_image')) {
                $t->string('banner_image')->nullable();
            }
            if ($postType->supportsFeature('mobile_banner') && !Schema::hasColumn($table, 'mobile_image')) {
                $t->string('mobile_image')->nullable();
            }
            if ($hasTax && !Schema::hasColumn($table, 'categories')) {
                $t->json('categories')->nullable();
            }
            if ($postType->publicly_queryable) {
                foreach ([
                    'meta_title' => 'string',
                    'meta_description' => 'text',
                    'meta_keywords' => 'string',
                    'og_title' => 'string',
                    'og_description' => 'text',
                    'og_image' => 'string',
                    'canonical_url' => 'string',
                    'twitter_card' => 'string',
                    'twitter_title' => 'string',
                    'twitter_description' => 'text',
                    'twitter_image' => 'string',
                ] as $col => $colType) {
                    if (!Schema::hasColumn($table, $col)) {
                        $t->{$colType}($col)->nullable();
                    }
                }
            }
        });

        return $table;
    }

    public static function dropTable(AcfPostType $postType): void
    {
        Schema::dropIfExists(self::tableName($postType));
    }
}
