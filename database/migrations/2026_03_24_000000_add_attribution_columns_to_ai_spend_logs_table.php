<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addedBaseId = false;
        Schema::table('ai_spend_logs', function (Blueprint $table) use (&$addedBaseId): void {
            if (! Schema::hasColumn('ai_spend_logs', 'group_id')) {
                $table->string('group_id')->nullable()->index()->after('team_id');
            }
            if (! Schema::hasColumn('ai_spend_logs', 'base_id')) {
                $table->string('base_id')->nullable()->index()->after('group_id');
                $addedBaseId = true;
            }
            if (! Schema::hasColumn('ai_spend_logs', 'conversation_id')) {
                $table->string('conversation_id')->nullable()->index()->after('base_id');
            }
            if (! Schema::hasColumn('ai_spend_logs', 'origin')) {
                $table->string('origin')->nullable()->index()->after('conversation_id');
            }
            if (! Schema::hasColumn('ai_spend_logs', 'provider')) {
                $table->string('provider')->nullable()->index()->after('origin');
            }
        });

        if ($addedBaseId) {
            Schema::table('ai_spend_logs', function (Blueprint $table): void {
                $table->index(['created_at', 'base_id']);
            });
        }
    }

    public function down(): void
    {
        $columnsToDrop = [];
        foreach (['group_id', 'base_id', 'conversation_id', 'origin', 'provider'] as $col) {
            if (Schema::hasColumn('ai_spend_logs', $col)) {
                $columnsToDrop[] = $col;
            }
        }
        if ($columnsToDrop !== []) {
            Schema::table('ai_spend_logs', function (Blueprint $table) use ($columnsToDrop): void {
                if (in_array('base_id', $columnsToDrop, true)) {
                    $table->dropIndex(['created_at', 'base_id']);
                }
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
