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
        Schema::create('customer_category', function (Blueprint $table) {
            $table->increments('id_customer_category');
            $table->unsignedInteger('id_customer')->nullable();
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->unsignedInteger('id_category')->nullable();
            $table->foreign('id_category')->references('id_category')->on('categories');

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_category');
    }
};
