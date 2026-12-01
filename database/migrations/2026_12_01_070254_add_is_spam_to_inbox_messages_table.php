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
        Schema::table('inbox_messages', function (Blueprint $table) {
            $table->boolean('is_spam')->default(false)->after('read_at')->index();
        });

        DB::table('inbox_messages')
            ->where('subject', 'like', '[SPAM]%')
            ->update(['is_spam' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inbox_messages', function (Blueprint $table) {
            $table->dropIndex(['is_spam']);
            $table->dropColumn('is_spam');
        });
    }
};
