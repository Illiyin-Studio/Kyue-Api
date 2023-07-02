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
        Schema::create('partner_service_employee', function (Blueprint $table) {
            $table->increments('id_service_employee');
            $table->unsignedInteger('id_partner_service');
            $table->foreign('id_partner_service')->references('id_partner_service')->on('partner_service');
            $table->unsignedInteger('id_staff');
            $table->foreign('id_staff')->references('id_staff')->on('staff');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_service_employee');
    }
};
