<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $isPostgres = DB::getDriverName() == 'pgsql';
        Schema::create('user_ratings', function (Blueprint $table) use ($isPostgres) {
            $table->id();

            // One review per Supabase Auth user. Deleting the auth user removes the review too.
            $table->uuid('user_id')->unique();
            $table->foreign('user_id')->references('id')->on('auth.users')->cascadeOnDelete();

            // Copied from the user's name at write time, because the browser (anon key)
            // cannot read the auth schema.
            $table->string('author_name', 60);
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->timestamps();

            if($isPostgres) {
                $table->foreign('user_id')->references('id')->on('auth.users')->cascadeOnDelete();
            }
        });

        if(!$isPostgres) {
            return;
        }

        DB::statement('alter table user_ratings add constraint reviews_rating_range check (rating between 1 and 5)');

        // Row Level Security: everyone may READ (needed for Realtime with the anon key),
        // but there are no insert/update/delete policies, so the browser can never write.
        // All writes go through Laravel, which checks the logged-in user first.
        DB::statement('alter table user_ratings enable row level security');
        DB::statement('create policy "user_ratings are publicly readable" on user_ratings for select to anon, authenticated using (true)');

        // Turn on Realtime for this table (skipped safely if the publication does not exist).
        DB::unprepared(<<<'SQL'
            do $$
            begin
                if exists (select 1 from pg_publication where pubname = 'supabase_realtime') then
                    alter publication supabase_realtime add table public.user_ratings;
                end if;
            end
            $$;
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_ratings');
    }
};
