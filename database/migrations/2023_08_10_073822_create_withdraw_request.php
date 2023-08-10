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
        Schema::create('withdraw_request', function (Blueprint $table) {
            $table->increments('id_withdraw_request');
            $table->unsignedInteger('id_partner');
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->double('amount');
            $table->smallInteger('status')->default(0);
            $table->string('note')->nullable();
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('withdraw_request');
    }
};
