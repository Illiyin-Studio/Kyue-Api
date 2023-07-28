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
        Schema::create('customer', function (Blueprint $table) {
            $table->increments('id_customer');
            $table->string('fullname');
            $table->string('email');
            $table->string('phone');
            $table->string('password');
            $table->date('birth');
            $table->string('profile_icon')->nullable();
            $table->smallInteger('status')->default(0);
            $table->string('email_code')->nullable();
            $table->string('forgot_password')->nullable();

            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer');
    }
};
