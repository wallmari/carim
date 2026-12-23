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
        Schema::create('imap_error_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('imap_connection_id')->constrained()->cascadeOnDelete();
            $table->timestamp('occurred_at');
            $table->enum('type', ['permanent', 'transient']);
            $table->string('error_message')->nullable();
            $table->text('error_details')->nullable();
            $table->boolean('acknowledged')->default(false);
            $table->timestamps();

            $table->index(['imap_connection_id', 'acknowledged']);
            $table->index(['imap_connection_id', 'occurred_at']);
        });

        Schema::table('imap_connections', function (Blueprint $table) {
            $table->boolean('last_run_failed')->default(false)->after('last_checked_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('imap_error_logs');

        Schema::table('imap_connections', function (Blueprint $table) {
            $table->dropColumn('last_run_failed');
        });
    }
};
