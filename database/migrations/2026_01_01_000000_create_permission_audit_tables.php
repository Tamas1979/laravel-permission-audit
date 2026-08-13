<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $audits = config('permission-audit.tables.audits', 'permission_audits');
        $blocks = config('permission-audit.tables.blocks', 'permission_blocks');

        Schema::create($audits, function (Blueprint $table) {
            $table->id();
            $table->string('action', 50);
            /** permission | role */
            $table->string('ability_type', 50);
            $table->string('ability_name');
            $table->nullableMorphs('subject');
            $table->nullableMorphs('actor');
            $table->string('reason')->nullable();
            $table->json('meta')->nullable();
            $table->string('source', 50)->default('manual');
            $table->timestamps();

            $table->index(['ability_type', 'ability_name']);
            $table->index(['action', 'created_at']);
        });

        Schema::create($blocks, function (Blueprint $table) {
            $table->id();
            /** permission | role */
            $table->string('ability_type', 50);
            $table->string('ability_name');
            $table->morphs('subject');
            $table->nullableMorphs('blocked_by');
            $table->string('reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('blocked_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->nullableMorphs('lifted_by');
            $table->timestamps();

            $table->index(['ability_type', 'ability_name', 'lifted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission-audit.tables.blocks', 'permission_blocks'));
        Schema::dropIfExists(config('permission-audit.tables.audits', 'permission_audits'));
    }
};
