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
         Schema::create('correction_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')
                ->constrained('correction_requests')
                ->cascadeOnDelete();
            $table->string('change_type', 30);
            $table->text('before_value')->nullable();
            $table->text('after_value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correction_request_items');
    }
};