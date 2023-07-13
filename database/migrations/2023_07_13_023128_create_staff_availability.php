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
        Schema::create('staff_availability', function (Blueprint $table) {
            $table->increments('id_staff_availability');
            $table->unsignedInteger('id_staff');
            $table->foreign('id_staff')->references('id_staff')->on('staff');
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
        Schema::dropIfExists('staff_availability');
    }
};
