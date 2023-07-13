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
        Schema::create('staff', function (Blueprint $table) {
            $table->increments('id_staff');
            $table->unsignedInteger('id_partner');
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->string('name');
            $table->string('email');
            $table->string('position');
            $table->text('description');
            $table->float('star_rating')->default(0);
            $table->string('profile_icon')->nullable();

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff');
    }
};
