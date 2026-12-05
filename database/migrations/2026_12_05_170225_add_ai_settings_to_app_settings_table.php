<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every column is nullable: an empty one means "as the server's .env says",
     * so a fresh install behaves exactly as before anyone opens the settings.
     */
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->string('ai_provider', 32)->nullable();
            $table->string('ai_model', 100)->nullable();
            $table->boolean('ai_visitor_chat_enabled')->nullable();
            $table->boolean('ai_drafts_enabled')->nullable();
            $table->boolean('ai_triage_enabled')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table) {
            $table->dropColumn(['ai_provider', 'ai_model', 'ai_visitor_chat_enabled', 'ai_drafts_enabled', 'ai_triage_enabled']);
        });
    }
};
