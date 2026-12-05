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
        if (Schema::hasTable('recent_referrers')) {
            return;
        }

        Schema::create('recent_referrers', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 512)->nullable();
            $table->timestamp('visited_at');
            $table->index(['visited_at', 'id'], 'recent_referrers_visited_at_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recent_referrers');
    }
};
