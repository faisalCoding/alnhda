<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every record the AI agent deletes is copied here first, with the
     * records that depended on it, so the deletion can be undone.
     */
    public function up(): void
    {
        Schema::create('site_record_deletions', function (Blueprint $table) {
            $table->id();
            $table->string('data', 64);
            $table->unsignedBigInteger('record_id');
            $table->string('summary', 255);
            $table->json('records');
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();

            $table->index(['data', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_record_deletions');
    }
};
