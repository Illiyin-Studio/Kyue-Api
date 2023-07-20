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
        Schema::create('booking_service', function (Blueprint $table) {
            $table->increments('id_booking_service');
            $table->unsignedInteger('id_booking');
            $table->foreign('id_booking')->references('id_booking')->on('booking');
            $table->unsignedInteger('id_partner_service');
            $table->foreign('id_partner_service')->references('id_partner_service')->on('partner_service');
            $table->string('range_time')->nullable();
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_service');
    }
};
