<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('acf_post_types', 'menu_icon')) {
            Schema::table('acf_post_types', function (Blueprint $table) {
                $table->string('menu_icon', 120)->nullable()->after('description');
            });
        }

        $builtinIcons = [
            'banners' => 'fa-solid fa-images',
            'blog' => 'fa-solid fa-newspaper',
            'services' => 'fa-solid fa-briefcase',
            'faqs' => 'fa-solid fa-circle-question',
            'testimonials' => 'fa-solid fa-quote-left',
            'products' => 'fa-solid fa-box-open',
        ];

        foreach ($builtinIcons as $key => $icon) {
            DB::table('acf_post_types')
                ->where('post_type_key', $key)
                ->whereNull('menu_icon')
                ->update(['menu_icon' => $icon]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('acf_post_types', 'menu_icon')) {
            Schema::table('acf_post_types', function (Blueprint $table) {
                $table->dropColumn('menu_icon');
            });
        }
    }
};
