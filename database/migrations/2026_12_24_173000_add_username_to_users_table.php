<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 80)->nullable()->unique()->after('name');
            });
        }

        // Backfill unique usernames for existing users that don't have one yet
        DB::table('users')->whereNull('username')->orderBy('id')->get(['id', 'name', 'email'])->each(function ($row) {
            $base = Str::slug(Str::before((string) $row->email, '@') ?: (string) $row->name, '_');
            $base = $base !== '' ? substr($base, 0, 60) : 'user';
            $candidate = $base;
            $i = 2;
            while (DB::table('users')->where('username', $candidate)->where('id', '!=', $row->id)->exists()) {
                $candidate = substr($base, 0, 54) . '_' . $i;
                $i++;
            }
            DB::table('users')->where('id', $row->id)->update(['username' => $candidate]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }
    }
};
