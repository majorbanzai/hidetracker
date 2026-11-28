<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            // User-entered; displayed as "{name}-{id}", e.g. NOV26-37.
            $table->string('name', 50)->nullable()->after('customer_id');
        });

        DB::table('batches')->whereNull('name')->orderBy('id')->each(function ($batch) {
            DB::table('batches')->where('id', $batch->id)
                ->update(['name' => strtoupper(Carbon::parse($batch->received_on)->format('My'))]);
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
