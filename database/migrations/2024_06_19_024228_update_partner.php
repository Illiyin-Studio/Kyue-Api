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
        Schema::table('partner', function (Blueprint $table) {
            $table->renameColumn('tax_percentage', 'fee_percentage');
            $table->renameColumn('tax_peni', 'fee_peni');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner', function (Blueprint $table) {
            $table->renameColumn('fee_percentage', 'tax_percentage');
            $table->renameColumn('fee_peni', 'tax_peni');
        });
    }
};
