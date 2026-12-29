<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('blog_tags', 'sort_order')) {
            Schema::table('blog_tags', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('description');
            });
        }
        if (!Schema::hasColumn('terms', 'sort_order')) {
            Schema::table('terms', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('blog_tags', 'sort_order')) {
            Schema::table('blog_tags', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
        if (Schema::hasColumn('terms', 'sort_order')) {
            Schema::table('terms', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
