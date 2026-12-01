<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('mailbox_password')->nullable();
            $table->string('provisioning_status')->default('demo')->index();
            $table->text('provisioning_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['provisioning_status']);
            $table->dropColumn(['mailbox_password', 'provisioning_status', 'provisioning_error']);
        });
    }
};
