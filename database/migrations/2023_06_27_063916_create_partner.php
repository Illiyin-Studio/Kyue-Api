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
        Schema::create('partner', function (Blueprint $table) {
            $table->increments('id_partner');
            $table->string('email');
            $table->string('company_name')->nullable();
            $table->string('address')->nullable();
            $table->string('postcode')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('fullname')->nullable();
            $table->string('phone')->nullable();
            $table->date('birth')->nullable();
            $table->string('password')->nullable();
            $table->string('profile_icon')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->double('balance')->default(0);
            $table->float('star_rating')->default(0);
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
        Schema::dropIfExists('partner');
    }
};
