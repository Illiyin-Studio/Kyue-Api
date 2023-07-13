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
        Schema::create('partner_availability', function (Blueprint $table) {
            $table->increments('id_partner_availability');
            $table->unsignedInteger('id_partner');
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->integer('number_of_week');
            $table->string('day');
            $table->string('short_day');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->smallInteger('status')->default(0);
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_availability');
    }
};
