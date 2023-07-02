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
        Schema::create('partner_hear_about', function (Blueprint $table) {
            $table->increments('id_partner_hear_about');
            $table->unsignedInteger('id_partner')->nullable();
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->string('hear_about_kyue');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_hear_about');
    }
};
