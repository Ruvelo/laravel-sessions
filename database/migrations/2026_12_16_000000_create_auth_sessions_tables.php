<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection(): ?string
    {
        $connection = config('sessions.connection');

        return is_string($connection) && $connection !== '' ? $connection : null;
    }

    public function up(): void
    {
        $prefix = (string) config('sessions.table_prefix', 'auth_');

        // One row per signed-in browser. The browser holds a random token in
        // its session; only its hash is stored.
        Schema::create($prefix.'sessions', function (Blueprint $table) {
            $table->id();
            $table->string('user_type');
            $table->string('user_id', 64);
            $table->string('guard', 64);
            $table->char('token_hash', 64)->unique();
            $table->char('device_hash', 64)->nullable();
            $table->text('device')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('location')->nullable();
            $table->boolean('remembered')->default(false);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 32)->nullable();
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'ended_at']);
            $table->index('ended_at');
        });

        // Each sign-in, and each failed password for an existing account.
        Schema::create($prefix.'sign_ins', function (Blueprint $table) {
            $table->id();
            $table->string('user_type');
            $table->string('user_id', 64);
            $table->string('guard', 64);
            $table->unsignedBigInteger('session_id')->nullable();
            $table->boolean('succeeded');
            $table->boolean('new_device')->default(false);
            $table->boolean('via_remember')->default(false);
            $table->char('device_hash', 64)->nullable();
            $table->text('device')->nullable();
            $table->text('user_agent')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('location')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['user_type', 'user_id', 'created_at']);
            $table->index(['user_type', 'user_id', 'device_hash']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        $prefix = (string) config('sessions.table_prefix', 'auth_');

        Schema::dropIfExists($prefix.'sign_ins');
        Schema::dropIfExists($prefix.'sessions');
    }
};
