<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('saw_calculation_results');
        Schema::dropIfExists('saw_calculations');
    }

    public function down(): void
    {
    }
};
