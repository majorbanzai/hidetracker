<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('tag_number', 32)->unique(); // inventory seal barcode, keep leading zeros
            $table->string('item_type', 16); // hide | skull
            $table->string('species')->nullable();
            $table->string('service')->nullable(); // e.g. hair-on tan, buckskin, European mount
            $table->string('game_tag')->nullable(); // state harvest tag / license / confirmation #
            $table->unsignedInteger('price_cents')->nullable();
            $table->foreignId('status_id')->constrained()->restrictOnDelete();
            $table->date('due_on')->nullable();
            $table->string('sent_out_to')->nullable();
            $table->date('sent_out_on')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
