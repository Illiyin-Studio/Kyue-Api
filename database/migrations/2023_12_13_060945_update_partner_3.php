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
            $table->float('tax_percentage')->default(0.75)->after('star_rating');
            $table->integer('tax_peni')->default(50)->after('tax_percentage');
            $table->integer('cancellation_policy')->default(12)->after('tax_peni');
            $table->string('other_policy')->nullable()->after('cancellation_policy');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partner', function($table) {
            $table->dropColumn('tax_percentage');
            $table->dropColumn('tax_peni');
            $table->dropColumn('cancellation_policy');
            $table->dropColumn('other_policy');
        });
    }
};
