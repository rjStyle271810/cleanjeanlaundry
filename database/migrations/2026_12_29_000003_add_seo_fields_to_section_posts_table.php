<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('section_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('section_posts', 'meta_title')) {
                $table->string('meta_title', 255)->nullable()->after('excerpt');
            }
            if (!Schema::hasColumn('section_posts', 'meta_description')) {
                $table->text('meta_description')->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('section_posts', 'og_title')) {
                $table->string('og_title', 255)->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('section_posts', 'og_description')) {
                $table->text('og_description')->nullable()->after('og_title');
            }
            if (!Schema::hasColumn('section_posts', 'og_image')) {
                $table->string('og_image', 500)->nullable()->after('og_description');
            }
            if (!Schema::hasColumn('section_posts', 'twitter_card')) {
                $table->string('twitter_card', 50)->nullable()->after('og_image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('section_posts', function (Blueprint $table) {
            $cols = array_filter(
                ['meta_title', 'meta_description', 'og_title', 'og_description', 'og_image', 'twitter_card'],
                fn ($c) => Schema::hasColumn('section_posts', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
