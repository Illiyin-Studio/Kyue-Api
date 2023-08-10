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
        Schema::create('transaction_history', function (Blueprint $table) {
            $table->increments('id_transaction_history');
            $table->smallInteger('transaction_type');
            $table->unsignedInteger('id_partner')->nullable();
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->unsignedInteger('id_booking')->nullable();
            $table->foreign('id_booking')->references('id_booking')->on('booking');
            $table->double('amount');
            $table->double('profit')->default(0);
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transaction_history');
    }
};
