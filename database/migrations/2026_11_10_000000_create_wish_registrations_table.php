<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wish_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_wish_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('dietary_restrictions')->nullable();
            $table->text('health_notes')->nullable();
            $table->text('special_requests')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['trip_wish_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wish_registrations');
    }
};
