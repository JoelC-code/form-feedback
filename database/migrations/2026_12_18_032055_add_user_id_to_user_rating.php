<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FK_NAME = 'user_ratings_user_id_foreign';

    public function up(): void
    {
        // 1) The column. Skipped if it is already there (your live Supabase table has it).
        if (! Schema::hasColumn('user_ratings', 'user_id')) {
            Schema::table('user_ratings', function (Blueprint $table) {
                $table->uuid('user_id')->unique();
            });
        }

        // 2) The link to Supabase Auth. Only Postgres/Supabase has auth.users,
        //    so MySQL/SQLite (CI) skip this. Also skipped if the constraint already exists.
        if (DB::getDriverName() === 'pgsql') {
            $exists = DB::selectOne('select 1 from pg_constraint where conname = ?', [self::FK_NAME]);

            if (! $exists) {
                DB::statement(
                    'alter table user_ratings add constraint ' . self::FK_NAME
                    . ' foreign key (user_id) references auth.users (id) on delete cascade'
                );
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('alter table user_ratings drop constraint if exists ' . self::FK_NAME);
        }

        if (Schema::hasColumn('user_ratings', 'user_id')) {
            Schema::table('user_ratings', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }
    }
};
