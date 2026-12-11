<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('imap_connections', function (Blueprint $table) {
            $table->timestamp('last_checked_at')->nullable()->after('security');
            $table->text('last_checked_status')->nullable()->after('last_checked_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('imap_connections', function (Blueprint $table) {
            $table->dropColumn(['last_checked_at', 'last_checked_status']);
        });
    }
};
