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
        Schema::create('partner_category', function (Blueprint $table) {
            $table->increments('id_partner_category');
            $table->unsignedInteger('id_partner');
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->unsignedInteger('id_category');
            $table->foreign('id_category')->references('id_category')->on('categories');
            $table->string('color')->nullable();

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_category');
    }
};
