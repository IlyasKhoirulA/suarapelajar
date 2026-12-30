<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            // Relasi organisasi dan pembuat agenda
            $table->foreignId('organizational_unit_id')
                ->constrained('organizational_units')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // Informasi agenda
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('location')->nullable();
            $table->string('organizer')->nullable();
            $table->string('featured_image_path')->nullable();

            // Waktu pelaksanaan
            $table->timestamp('start_at');
            $table->timestamp('end_at')->nullable();

            // Status publikasi
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            // Timestamp dan soft delete
            $table->timestamps();
            $table->softDeletes();

            // Index untuk kebutuhan query
            $table->index('organizational_unit_id');
            $table->index('user_id');
            $table->index('start_at');
            $table->index('status');
            $table->index('published_at');
            $table->index(['status', 'published_at']);
            $table->index(['start_at', 'end_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
