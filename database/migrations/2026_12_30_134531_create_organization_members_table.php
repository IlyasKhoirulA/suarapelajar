<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organization_period_id')
                ->constrained('organization_periods')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('position');
            $table->string('department')->nullable();

            $table->string('photo_path')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(
                ['organization_period_id', 'sort_order'],
                'organization_members_period_order_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_members');
    }
};