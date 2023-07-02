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
        Schema::create('staff_specialization', function (Blueprint $table) {
            $table->increments('id_staff_specialization');
            $table->unsignedInteger('id_staff')->nullable();
            $table->foreign('id_staff')->references('id_staff')->on('staff');
            $table->unsignedInteger('id_partner_category')->nullable();
            $table->foreign('id_partner_category')->references('id_partner_category')->on('partner_category');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_specialization');
    }
};
