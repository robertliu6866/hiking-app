<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experience_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('requested_level');
            $table->string('hiking_years');
            $table->unsignedInteger('activity_count')->nullable();
            $table->unsignedInteger('longest_distance_km')->nullable();
            $table->unsignedInteger('highest_elevation_gain_m')->nullable();
            $table->text('experience_summary');
            $table->text('evidence_url')->nullable();
            $table->string('status')->default('pending');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experience_applications');
    }
};
