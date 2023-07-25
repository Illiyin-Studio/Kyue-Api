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
        Schema::create('booking', function (Blueprint $table) {
            $table->increments('id_booking');
            $table->unsignedInteger('id_customer');
            $table->foreign('id_customer')->references('id_customer')->on('customer');
            $table->unsignedInteger('id_partner');
            $table->foreign('id_partner')->references('id_partner')->on('partner');
            $table->unsignedInteger('id_staff');
            $table->foreign('id_staff')->references('id_staff')->on('staff');
            $table->dateTime('datetime')->nullable();
            $table->dateTime('end_datetime')->nullable();
            $table->string('comment')->nullable();
            $table->string('discount_code')->nullable();
            $table->double('total_discount')->default(0);
            $table->double('total_booking')->default(0);
            $table->double('total_payment')->default(0);
            $table->smallInteger('status')->default(1);
            $table->string('booking_code')->nullable();
            $table->smallInteger('payment_type')->nullable();
            $table->string('payment_ref')->nullable();
            $table->smallInteger('notification')->default(1);
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};
