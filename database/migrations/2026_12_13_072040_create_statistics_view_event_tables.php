<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (
            [
                'page_view_events' => true,
                'anonymous_view_events' => false,
                'bot_view_events' => false,
                'markdown_view_events' => false,
            ] as $tableName => $hasViewerKeyHash
        ) {
            Schema::create($tableName, static function (Blueprint $table) use ($tableName, $hasViewerKeyHash): void {
                $table->id();
                $table->string('viewable_type');
                $table->unsignedBigInteger('viewable_id');

                if ($hasViewerKeyHash) {
                    $table->char('viewer_key_hash', 64);
                }

                $table->uuid('idempotency_key')->unique();
                $table->timestamps();
                $table->index(
                    ['viewable_type', 'viewable_id', 'created_at'],
                    $tableName . '_viewable_created_at_index',
                );
                $table->index('created_at', $tableName . '_created_at_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (
            [
                'markdown_view_events',
                'bot_view_events',
                'anonymous_view_events',
                'page_view_events',
            ] as $tableName
        ) {
            Schema::dropIfExists($tableName);
        }
    }
};
