<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vto_sessions', function (Blueprint $table) {
            $table->string('client_idempotency_key', 128)->nullable()->after('idempotency_key');
            $table->string('thumbnail_path')->nullable()->after('result_path');

            $table->unique(['requester_id', 'client_idempotency_key'], 'vto_sessions_client_idem_unique');
            $table->index(['status', 'result_expires_at'], 'vto_sessions_expiry_index');
            $table->index(['group_id', 'created_at'], 'vto_sessions_group_created_index');
            $table->index(['garment_id', 'status'], 'vto_sessions_garment_status_index');
            $table->index(['group_id', 'shared_to_group_at'], 'vto_sessions_shared_index');
        });

        Schema::table('group_members', function (Blueprint $table) {
            $table->index(['group_id', 'status'], 'group_members_group_status_index');
        });

        Schema::table('outcomes', function (Blueprint $table) {
            $table->string('decision')->default('undecided')->change();
            $table->timestamp('decided_at')->nullable()->change();
        });

        Schema::table('look_garments', function (Blueprint $table) {
            $table->unique(['look_id', 'slot'], 'look_garments_look_slot_unique');
        });

        Schema::table('garments', function (Blueprint $table) {
            $table->index('category', 'garments_category_index');
        });

        // Postgres-only hardening: partial unique index, value checks and the
        // self-referencing / look foreign keys that SQLite cannot alter in place.
        if (DB::getDriverName() === 'pgsql') {
            // Collapse any duplicate active photos before enforcing the invariant.
            DB::table('profile_photos')
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->get()
                ->groupBy('user_id')
                ->each(function ($photos) {
                    $keep = $photos->sortByDesc('created_at')->first();

                    DB::table('profile_photos')
                        ->whereIn('id', $photos->pluck('id')->reject(fn ($id) => $id === $keep->id))
                        ->update(['is_active' => false]);
                });

            DB::statement(
                'CREATE UNIQUE INDEX profile_photos_one_active_per_user
                 ON profile_photos (user_id)
                 WHERE is_active AND deleted_at IS NULL'
            );

            DB::statement(
                'ALTER TABLE votes ADD CONSTRAINT votes_value_check CHECK (value IN (-1, 1))'
            );

            Schema::table('looks', function (Blueprint $table) {
                $table->foreign('parent_look_id')->references('id')->on('looks')->nullOnDelete();
            });

            Schema::table('votes', function (Blueprint $table) {
                $table->foreign('look_id')->references('id')->on('looks')->nullOnDelete();
            });

            Schema::table('comments', function (Blueprint $table) {
                $table->foreign('look_id')->references('id')->on('looks')->nullOnDelete();
            });

            Schema::table('vto_sessions', function (Blueprint $table) {
                $table->foreign('look_id')->references('id')->on('looks')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('vto_sessions', function (Blueprint $table) {
                $table->dropForeign(['look_id']);
            });

            Schema::table('comments', function (Blueprint $table) {
                $table->dropForeign(['look_id']);
            });

            Schema::table('votes', function (Blueprint $table) {
                $table->dropForeign(['look_id']);
            });

            Schema::table('looks', function (Blueprint $table) {
                $table->dropForeign(['parent_look_id']);
            });

            DB::statement('ALTER TABLE votes DROP CONSTRAINT votes_value_check');
            DB::statement('DROP INDEX IF EXISTS profile_photos_one_active_per_user');
        }

        Schema::table('garments', function (Blueprint $table) {
            $table->dropIndex('garments_category_index');
        });

        Schema::table('look_garments', function (Blueprint $table) {
            $table->dropUnique('look_garments_look_slot_unique');
        });

        Schema::table('outcomes', function (Blueprint $table) {
            $table->string('decision')->default('undecided')->change();
            $table->timestamp('decided_at')->nullable(false)->change();
        });

        Schema::table('group_members', function (Blueprint $table) {
            $table->dropIndex('group_members_group_status_index');
        });

        Schema::table('vto_sessions', function (Blueprint $table) {
            $table->dropUnique('vto_sessions_client_idem_unique');
            $table->dropIndex('vto_sessions_expiry_index');
            $table->dropIndex('vto_sessions_group_created_index');
            $table->dropIndex('vto_sessions_garment_status_index');
            $table->dropIndex('vto_sessions_shared_index');
            $table->dropColumn(['client_idempotency_key', 'thumbnail_path']);
        });
    }
};
