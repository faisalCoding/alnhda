<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->text('message')->nullable()->after('form_name');
            $table->string('ai_category')->nullable()->after('message');
            $table->string('ai_priority')->nullable()->after('ai_category');
            $table->text('ai_summary')->nullable()->after('ai_priority');
            $table->timestamp('triaged_at')->nullable()->after('ai_summary');
        });
    }

    public function down(): void
    {
        Schema::table('visitors', function (Blueprint $table) {
            $table->dropColumn(['message', 'ai_category', 'ai_priority', 'ai_summary', 'triaged_at']);
        });
    }
};
