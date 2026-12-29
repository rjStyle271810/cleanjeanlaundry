<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('display_mode', 6)->default('light')->change());
    }

    public function down(): void
    {
        DB::table('users')->where('display_mode', 'system')->update(['display_mode' => 'light']);
        Schema::table('users', fn (Blueprint $table) => $table->string('display_mode', 5)->default('light')->change());
    }
};
