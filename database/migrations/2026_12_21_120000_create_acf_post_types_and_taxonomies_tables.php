<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acf_post_types', function (Blueprint $table) {
            $table->id();
            $table->string('plural_label', 120);
            $table->string('singular_label', 120);
            $table->string('post_type_key', 32)->unique();
            $table->text('description')->nullable();
            $table->json('taxonomies')->nullable();
            $table->boolean('is_public')->default(true);
            $table->boolean('hierarchical')->default(false);
            $table->boolean('publicly_queryable')->default(true);
            $table->json('supports')->nullable();
            $table->string('base_slug', 120)->nullable();
            $table->string('url_mode', 32)->default('post_only');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_builtin')->default(false);
            $table->integer('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('acf_taxonomies', function (Blueprint $table) {
            $table->id();
            $table->string('plural_label', 120);
            $table->string('singular_label', 120);
            $table->string('taxonomy_key', 32)->unique();
            $table->text('description')->nullable();
            $table->json('post_types')->nullable();
            $table->boolean('hierarchical')->default(true);
            $table->boolean('is_public')->default(true);
            $table->boolean('publicly_queryable')->default(true);
            $table->string('base_slug', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('custom_post_entries', function (Blueprint $table) {
            $table->id();
            $table->string('post_type_key', 32)->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->unsignedBigInteger('author_id')->nullable()->index();
            $table->string('title');
            $table->string('slug', 191)->index();
            $table->string('original_slug', 191)->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('content')->nullable();
            $table->string('image')->nullable();
            $table->json('categories')->nullable();
            $table->string('status', 20)->default('published')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->integer('sort_order')->default(0);
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('og_title')->nullable();
            $table->text('og_description')->nullable();
            $table->string('og_image')->nullable();
            $table->string('canonical_url')->nullable();
            $table->string('twitter_card', 40)->nullable();
            $table->string('twitter_title')->nullable();
            $table->text('twitter_description')->nullable();
            $table->string('twitter_image')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['post_type_key', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_post_entries');
        Schema::dropIfExists('acf_taxonomies');
        Schema::dropIfExists('acf_post_types');
    }
};
