<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'services', 'section_posts', 'custom_post_entries'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'page_index')) {
                    $table->boolean('page_index')->default(true);
                }
                if (!Schema::hasColumn($tableName, 'meta_keywords')) {
                    $table->string('meta_keywords', 255)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'canonical_url')) {
                    $table->string('canonical_url', 500)->nullable();
                }
            });
        }

        foreach (['blog_categories', 'blog_tags', 'terms'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'meta_title')) {
                    $table->string('meta_title', 255)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'meta_description')) {
                    $table->text('meta_description')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'meta_keywords')) {
                    $table->string('meta_keywords', 255)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'og_title')) {
                    $table->string('og_title', 255)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'og_description')) {
                    $table->text('og_description')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'og_image')) {
                    $table->string('og_image', 500)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'twitter_card')) {
                    $table->string('twitter_card', 50)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'canonical_url')) {
                    $table->string('canonical_url', 500)->nullable();
                }
                if (!Schema::hasColumn($tableName, 'page_index')) {
                    $table->boolean('page_index')->default(true);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['pages', 'services', 'section_posts', 'custom_post_entries'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = array_filter(['page_index'], fn ($c) => Schema::hasColumn($tableName, $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        foreach (['blog_categories', 'blog_tags', 'terms'] as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $cols = array_filter([
                    'meta_title', 'meta_description', 'meta_keywords', 'og_title',
                    'og_description', 'og_image', 'twitter_card', 'canonical_url', 'page_index',
                ], fn ($c) => Schema::hasColumn($tableName, $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
