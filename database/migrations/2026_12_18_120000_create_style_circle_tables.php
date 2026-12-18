<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('storage_path');
            $table->char('sha256', 64);
            $table->string('clothsy_image_id')->nullable();
            $table->timestamp('clothsy_image_expires_at')->nullable();
            $table->timestamp('consent_at');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        Schema::create('garments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('source')->default('upload');
            $table->string('merchant')->nullable();
            $table->string('product_url')->nullable();
            $table->string('title', 120);
            $table->string('category');
            $table->integer('price_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('image_path');
            $table->char('image_sha256', 64);
            $table->boolean('vto_supported')->default(true);
            $table->timestamps();

            $table->index('image_sha256');
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->char('invite_code', 10)->unique();
            $table->string('join_mode')->default('open');
            $table->string('status')->default('active');
            $table->ulid('current_look_id')->nullable()->index();
            $table->unsignedBigInteger('event_seq')->default(0);
            $table->unsignedInteger('member_cap')->default(200);
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('group_members', function (Blueprint $table) {
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('member');
            $table->string('status')->default('active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->primary(['group_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('looks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->ulid('parent_look_id')->nullable()->index();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('note')->nullable();
            $table->string('status')->default('rendering');
            $table->ulid('vto_session_id')->nullable()->index();
            $table->string('result_path')->nullable();
            $table->timestamps();

            $table->unique(['group_id', 'version']);
        });

        Schema::create('look_garments', function (Blueprint $table) {
            $table->foreignUlid('look_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('garment_id')->constrained()->cascadeOnDelete();
            $table->string('slot');
            $table->unsignedSmallInteger('position')->default(0);

            $table->primary(['look_id', 'garment_id']);
        });

        Schema::create('votes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('garment_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->ulid('look_id')->nullable()->index();
            $table->smallInteger('value');
            $table->timestamps();

            $table->unique(['group_id', 'garment_id', 'user_id']);
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('garment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->ulid('look_id')->nullable()->index();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->ulid('parent_id')->nullable();
            $table->text('body');
            $table->softDeletes();
            $table->timestamps();

            $table->index(['group_id', 'created_at']);
        });

        // Self-referencing FK must be added after the primary key exists, since
        // Laravel emits "add primary key" after the create statement on Postgres.
        Schema::table('comments', function (Blueprint $table) {
            $table->foreign('parent_id')->references('id')->on('comments')->cascadeOnDelete();
        });

        Schema::create('vto_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('kind');
            $table->foreignUlid('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUlid('group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->ulid('look_id')->nullable()->index();
            $table->foreignUlid('garment_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('profile_photo_id')->constrained()->cascadeOnDelete();
            $table->char('cache_key', 64);
            $table->string('idempotency_key')->unique();
            $table->string('clothsy_tryon_id')->nullable();
            $table->string('status')->default('queued');
            $table->smallInteger('priority')->default(5);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->string('result_path')->nullable();
            $table->timestamp('result_expires_at')->nullable();
            $table->timestamp('shared_to_group_at')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['cache_key', 'status']);
            $table->index(['status', 'priority', 'queued_at']);
            $table->index(['requester_id', 'created_at']);
        });

        Schema::create('group_events', function (Blueprint $table) {
            $table->foreignUlid('group_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('seq');
            $table->string('type');
            $table->jsonb('payload');
            $table->timestamp('created_at')->nullable();

            $table->primary(['group_id', 'seq']);
        });

        Schema::create('outcomes', function (Blueprint $table) {
            $table->ulid('group_id')->primary();
            $table->string('decision');
            $table->foreignUlid('garment_id')->nullable()->constrained()->nullOnDelete();
            $table->smallInteger('confidence_before')->nullable();
            $table->smallInteger('confidence_after')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outcomes');
        Schema::dropIfExists('group_events');
        Schema::dropIfExists('vto_sessions');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('look_garments');
        Schema::dropIfExists('looks');
        Schema::dropIfExists('group_members');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('garments');
        Schema::dropIfExists('profile_photos');
    }
};
