<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DEFAULTS = [
        'hide' => [
            ['Received', 'working'],
            ['Fleshing', 'working'],
            ['Tanning', 'working'],
            ['Drying/Finishing', 'working'],
            ['Ready for pickup', 'ready'],
            ['Picked up', 'done'],
        ],
        'skull' => [
            ['Received', 'working'],
            ['Cleaning', 'working'],
            ['Degreasing', 'working'],
            ['Whitening', 'working'],
            ['Ready for pickup', 'ready'],
            ['Picked up', 'done'],
        ],
    ];

    public function up(): void
    {
        $now = now();
        foreach (self::DEFAULTS as $type => $statuses) {
            foreach ($statuses as $i => [$name, $stage]) {
                DB::table('statuses')->insertOrIgnore([
                    'item_type' => $type,
                    'name' => $name,
                    'sort_order' => ($i + 1) * 10,
                    'stage' => $stage,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Statuses may have been edited and be in use; leave them.
    }
};
