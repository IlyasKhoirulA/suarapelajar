<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_periods', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organizational_unit_id')
                ->constrained('organizational_units')
                ->restrictOnDelete();

            $table->string('name', 100);
            $table->date('start_date');
            $table->date('end_date');

            $table->boolean('is_active')->default(false);

            $table->timestamps();

            $table->unique(
                ['organizational_unit_id', 'name'],
                'organization_periods_unit_name_unique'
            );

            $table->index(
                ['organizational_unit_id', 'is_active'],
                'organization_periods_unit_active_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_periods');
    }
};