<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_spend_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('model')->index();
            $table->decimal('spend', 18, 10);
            $table->unsignedBigInteger('prompt_tokens')->default(0);
            $table->unsignedBigInteger('completion_tokens')->default(0);
            $table->json('completion_tokens_details')->nullable();
            $table->json('prompt_tokens_details')->nullable();
            $table->string('user_id')->nullable()->index();
            $table->string('team_id')->nullable()->index();
            $table->string('group_id')->nullable()->index();
            $table->string('base_id')->nullable()->index();
            $table->string('conversation_id')->nullable()->index();
            $table->string('origin')->nullable()->index();
            $table->string('provider')->nullable()->index();
            $table->string('request_id')->nullable()->index();
            $table->string('event_type')->default('agent_prompted');
            $table->json('tags')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');
            $table->index(['created_at', 'user_id']);
            $table->index(['created_at', 'team_id']);
            $table->index(['created_at', 'base_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_spend_logs');
    }
};
