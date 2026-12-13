<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement(
                'CREATE TABLE statistics_metadata (
                id INTEGER NOT NULL PRIMARY KEY CHECK (id = 1),
                complete_from DATETIME NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL
            )',
            );

            return;
        }

        Schema::create('statistics_metadata', static function (Blueprint $table) {
            $table->bigInteger('id')->primary();
            $table->timestamp('complete_from')->nullable();
            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE statistics_metadata ADD CONSTRAINT statistics_metadata_singleton_id_check CHECK (id = 1)',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('statistics_metadata');
    }
};
