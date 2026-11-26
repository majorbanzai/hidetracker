<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Local development sample data: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Local-only dev login. Production logins are created with `php artisan shop:login`.
        User::updateOrCreate(['email' => 'shop@example.test'], ['name' => 'Shop', 'password' => Hash::make('password1234')]);

        $status = fn (string $type, string $name) => Status::where('item_type', $type)->where('name', $name)->value('id');
        $tag = 17500;

        $rows = [
            ['Dale Hunter', '4065550101', [['hide', 'Elk', 'Hair-on tan', 'Tanning', 32000], ['skull', 'Elk', 'European mount', 'Degreasing', 18000]], 100],
            ['Marcy Fields', '4065550144', [['hide', 'Whitetail deer', 'Buckskin', 'Ready for pickup', 15000]], 50],
            ['Tom Albrecht', '4065550178', [['hide', 'Black bear', 'Rug', 'Fleshing', 65000], ['hide', 'Whitetail deer', 'Hair-on tan', 'Received', 15000], ['skull', 'Black bear', 'European mount', 'Ready for pickup', 15000]], 200],
            ['Jo Whitehorse', '4065550190', [['hide', 'Antelope', 'Hair-on tan', 'Drying/Finishing', 14000]], 0],
        ];

        foreach ($rows as $n => [$name, $phone, $items, $deposit]) {
            $customer = Customer::create(['name' => $name, 'phone' => $phone]);
            $batch = Batch::create(['customer_id' => $customer->id, 'received_on' => today()->subWeeks(6 - $n), 'due_on' => today()->addWeeks($n * 2 - 3)]);
            if ($deposit) {
                $batch->payments()->create(['amount_cents' => $deposit * 100, 'method' => 'cash', 'paid_on' => $batch->received_on, 'note' => 'Deposit']);
            }
            foreach ($items as [$type, $species, $service, $statusName, $price]) {
                $item = $batch->items()->create([
                    'tag_number' => str_pad((string) ++$tag, 8, '0', STR_PAD_LEFT),
                    'item_type' => $type, 'species' => $species, 'service' => $service, 'price_cents' => $price,
                    'status_id' => $status($type, $statusName), 'due_on' => $batch->due_on,
                ]);
                $item->log('Status → '.$statusName, $item->status_id);
            }
        }

        Batch::first()->items()->first()->sendOut('Valley Tannery');
    }
}
