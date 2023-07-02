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
        Schema::create('partner_service', function (Blueprint $table) {
            $table->increments('id_partner_service');
            $table->string('name_service');
            $table->unsignedInteger('id_partner_category');
            $table->foreign('id_partner_category')->references('id_partner_category')->on('partner_category');
            $table->double('price');
            $table->string('duration');
            $table->string('description');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_service');
    }
};
