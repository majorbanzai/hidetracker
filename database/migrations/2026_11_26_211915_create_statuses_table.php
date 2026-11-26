<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->string('item_type', 16); // hide | skull
            $table->string('name');
            $table->unsignedSmallInteger('sort_order')->default(0);
            // working = in the shop, ready = ready for pickup, done = picked up
            $table->string('stage', 16)->default('working');
            $table->timestamps();

            $table->unique(['item_type', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
