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
        Schema::create('review_asset', function (Blueprint $table) {
            $table->increments('id_review_asset');
            $table->unsignedInteger('id_review');
            $table->foreign('id_review')->references('id_review')->on('review');
            $table->string('asset_url')->nullable();
            $table->string('asset_path')->nullable();
            
            $table->smallInteger('soft_delete')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_asset');
    }
};
