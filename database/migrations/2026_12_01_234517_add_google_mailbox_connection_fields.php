<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mailbox_provider')->default('cpanel')->index();
            $table->text('google_access_token')->nullable();
            $table->text('google_refresh_token')->nullable();
            $table->timestamp('google_token_expires_at')->nullable();
            $table->timestamp('google_connected_at')->nullable();
        });

        Schema::table('inbox_messages', function (Blueprint $table) {
            $table->string('message_id')->nullable();
            $table->unique(['user_id', 'message_id']);
        });
    }

    public function down(): void
    {
        Schema::table('inbox_messages', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'message_id']);
            $table->dropColumn('message_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['mailbox_provider']);
            $table->dropColumn([
                'mailbox_provider',
                'google_access_token',
                'google_refresh_token',
                'google_token_expires_at',
                'google_connected_at',
            ]);
        });
    }
};
