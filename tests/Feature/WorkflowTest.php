<?php

namespace Tests\Feature;

use App\Livewire\BatchShow;
use App\Livewire\Intake;
use App\Livewire\ItemShow;
use App\Livewire\Ready;
use App\Livewire\Settings;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('photos');
        $this->actingAs(User::factory()->create());
    }

    private function makeItem(string $tag = '00017522', string $type = 'hide', string $statusName = 'Received'): Item
    {
        $customer = Customer::firstOrCreate(['name' => 'Dale Hunter'], ['phone' => '(406) 555-0101']);
        $batch = Batch::create(['customer_id' => $customer->id, 'name' => 'NOV26', 'received_on' => today()]);

        return $batch->items()->create([
            'tag_number' => $tag,
            'item_type' => $type,
            'species' => 'Elk',
            'price_cents' => 25000,
            'status_id' => Status::where('item_type', $type)->where('name', $statusName)->value('id'),
        ]);
    }

    public function test_guests_are_sent_to_login(): void
    {
        auth()->logout();
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_every_page_renders(): void
    {
        $item = $this->makeItem();

        foreach (['/', '/board', '/ready', '/intake', '/customers', '/settings',
            "/customers/{$item->batch->customer_id}", "/batches/{$item->batch_id}", "/items/{$item->id}"] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_intake_creates_customer_batch_items_photos_and_deposit(): void
    {
        Livewire::test(Intake::class)
            ->call('startNewCustomer')
            ->set('customer.name', 'Dale Hunter')
            ->set('customer.phone', '(406) 555-0101')
            ->set('items.0.tag', '00017522')
            ->set('items.0.species', 'Whitetail deer')
            ->set('items.0.price', '$150')
            ->set('photos.0', [UploadedFile::fake()->image('hide.jpg', 3000, 2000)])
            ->call('addItem')
            ->assertSet('items.1.tag', '00017523') // suggests the next sequential tag
            ->set('items.1.item_type', 'skull')
            ->set('items.1.price', '95.50')
            ->set('deposit', '100')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $customer = Customer::sole();
        $this->assertSame('4065550101', $customer->phone);

        $batch = Batch::with('items.status', 'payments')->sole();
        $this->assertCount(2, $batch->items);
        $this->assertSame(24550, $batch->totalCents());
        $this->assertSame(14550, $batch->balanceCents());
        $this->assertSame('Received', $batch->items[0]->status->name);
        $this->assertSame('skull', $batch->items[1]->item_type);

        $photo = $batch->items[0]->photos()->sole();
        Storage::disk('photos')->assertExists($photo->path);
        [$w] = getimagesizefromstring(Storage::disk('photos')->get($photo->path));
        $this->assertSame(2000, $w, 'photo is downsized');
    }

    public function test_intake_rejects_duplicate_tags(): void
    {
        $this->makeItem('00017522');

        Livewire::test(Intake::class)
            ->call('selectCustomer', Customer::sole()->id)
            ->set('items.0.tag', '00017522')
            ->call('save')
            ->assertHasErrors(['items.0.tag' => 'unique']);
    }

    public function test_tag_lookup_opens_item_or_starts_intake(): void
    {
        $item = $this->makeItem('00017522');

        $this->get('/tags/00017522')->assertRedirect(route('items.show', $item));
        $this->get('/tags/00099999')->assertRedirect(route('intake', ['tag' => '00099999']));
        $this->get('/intake?tag=00099999')->assertSee('00099999');

        // Back-to-back unknown scans: the banner must show the latest tag only.
        $this->followingRedirects()->get('/tags/00088888')->assertSee('Tag <span class="font-mono font-semibold">00088888', false)->assertDontSee('00099999');
    }

    public function test_status_changes_are_logged_and_pickup_is_recorded(): void
    {
        $item = $this->makeItem();
        $ready = Status::where('item_type', 'hide')->where('stage', 'ready')->sole();

        Livewire::test(ItemShow::class, ['item' => $item])->call('setStatus', $ready->id);

        $this->assertSame($ready->id, $item->fresh()->status_id);
        $this->assertDatabaseHas('item_events', ['item_id' => $item->id, 'status_id' => $ready->id]);

        Livewire::test(Ready::class)->assertSee('Dale Hunter')->call('pickUp', $item->batch_id);

        $item->refresh();
        $this->assertTrue($item->status->isDone());
        $this->assertNotNull($item->picked_up_at);
    }

    public function test_cannot_set_status_of_other_item_type(): void
    {
        $item = $this->makeItem();
        $skullStatus = Status::where('item_type', 'skull')->where('name', 'Whitening')->value('id');

        Livewire::test(ItemShow::class, ['item' => $item])->call('setStatus', $skullStatus)->assertNotFound();
        $this->assertSame('Received', $item->fresh()->status->name);
    }

    public function test_send_out_and_return(): void
    {
        $item = $this->makeItem();

        Livewire::test(ItemShow::class, ['item' => $item])->set('sendOutTo', 'Valley Tannery')->call('sendOut');
        $this->assertSame('Valley Tannery', $item->fresh()->sent_out_to);
        $this->get('/board?show=out')->assertSee('00017522');

        Livewire::test(ItemShow::class, ['item' => $item->fresh()])->call('markReturned');
        $this->assertNull($item->fresh()->sent_out_to);
    }

    public function test_payments_reduce_balance(): void
    {
        $item = $this->makeItem();

        Livewire::test(BatchShow::class, ['batch' => $item->batch])->set('amount', '250.00')->call('addPayment')->assertHasNoErrors();

        $this->assertSame(0, $item->batch->fresh()->load('items', 'payments')->balanceCents());
    }

    public function test_settings_can_add_and_reorder_statuses(): void
    {
        Livewire::test(Settings::class)->set('newName', 'Pickling')->call('add')->assertHasNoErrors();

        $names = Status::forType('hide')->pluck('name')->all();
        $this->assertSame(['Received', 'Fleshing', 'Tanning', 'Drying/Finishing', 'Pickling', 'Ready for pickup', 'Picked up'], $names);

        $pickling = Status::where('name', 'Pickling')->value('id');
        Livewire::test(Settings::class)->call('move', $pickling, -1);
        $this->assertSame('Pickling', Status::forType('hide')->pluck('name')[3]);
    }

    public function test_status_in_use_cannot_be_deleted(): void
    {
        $item = $this->makeItem();

        Livewire::test(Settings::class)->call('remove', $item->status_id)->assertHasErrors("names.{$item->status_id}");
        $this->assertModelExists($item->status);
    }

    public function test_batch_name_defaults_to_month_year_and_label_appends_id(): void
    {
        $this->travelTo('2026-11-28');

        $component = Livewire::test(Intake::class)->assertSet('batchName', 'NOV26');

        // Default follows the received date until the user types a name.
        $component->set('receivedOn', '2026-10-03')->assertSet('batchName', 'OCT26');

        $component->call('startNewCustomer')->set('customer.name', 'Marcy Fields')
            ->set('items.0.tag', '00017600')->call('save')->assertHasNoErrors();

        $batch = Batch::sole();
        $this->assertSame('OCT26', $batch->name);
        $this->assertSame('OCT26-'.$batch->id, $batch->label());
        $this->get('/board?q=OCT26-'.$batch->id)->assertSee('00017600');

        // A typed name sticks even if the date changes afterwards.
        Livewire::test(Intake::class)->set('batchName', 'Elk camp')->set('receivedOn', '2026-09-01')->assertSet('batchName', 'Elk camp');
    }

    public function test_intake_can_add_items_to_an_existing_open_batch(): void
    {
        $item = $this->makeItem('00017522');

        Livewire::test(Intake::class)
            ->call('selectCustomer', $item->batch->customer_id)
            ->assertSee($item->batch->label())
            ->set('addToBatchId', (string) $item->batch_id)
            ->set('items.0.tag', '00017523')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('batches.show', $item->batch_id));

        $this->assertSame(1, Batch::count());
        $this->assertSame(2, $item->batch->items()->count());
    }

    public function test_cannot_add_items_to_another_hunters_batch(): void
    {
        $item = $this->makeItem();
        $other = Customer::create(['name' => 'Someone Else']);

        Livewire::test(Intake::class)
            ->call('selectCustomer', $other->id)
            ->set('addToBatchId', (string) $item->batch_id)
            ->set('items.0.tag', '00017530')
            ->call('save')
            ->assertHasErrors('addToBatchId');
    }

    public function test_batch_can_be_renamed(): void
    {
        $batch = $this->makeItem()->batch;

        Livewire::test(BatchShow::class, ['batch' => $batch])->call('edit')->set('name', 'DEC26')->call('save')->assertHasNoErrors();

        $this->assertSame('DEC26-'.$batch->id, $batch->fresh()->label());
    }

    public function test_board_shows_batch_and_sorts(): void
    {
        $received = Status::where('item_type', 'hide')->where('name', 'Received')->value('id');
        $make = function (string $hunter, string $batchName, string $receivedOn, string $tag, ?string $due) use ($received) {
            $batch = Batch::create(['customer_id' => Customer::create(['name' => $hunter])->id, 'name' => $batchName, 'received_on' => $receivedOn]);

            return $batch->items()->create(['tag_number' => $tag, 'item_type' => 'hide', 'status_id' => $received, 'due_on' => $due]);
        };
        $a = $make('Zed', 'SEP26', '2026-09-01', '00000003', '2026-12-20');
        $b = $make('Amy', 'NOV26', '2026-11-01', '00000001', null);
        $c = $make('Mo', 'OCT26', '2026-10-01', '00000002', '2026-12-10');

        $board = Livewire::test(\App\Livewire\Board::class)->assertSee($a->batch->label());

        $board->set('sort', 'due')->assertSeeInOrder(['#00000002', '#00000003', '#00000001']);
        $board->set('sort', 'oldest')->assertSeeInOrder(['#00000003', '#00000002', '#00000001']);
        $board->set('sort', 'newest')->assertSeeInOrder(['#00000001', '#00000002', '#00000003']);
        $board->set('sort', 'tag')->assertSeeInOrder(['#00000001', '#00000002', '#00000003']);
        $board->set('sort', 'hunter')->assertSeeInOrder(['Amy', 'Mo', 'Zed']);
        $board->set('sort', 'batch')->assertSeeInOrder(['NOV26-', 'OCT26-', 'SEP26-']);
        $board->set('sort', 'bogus')->assertSet('sort', 'due');
    }

    public function test_pages_carry_a_build_version_for_pwa_reloads(): void
    {
        $this->get('/')->assertSee('/version.js?v=', false)->assertSee('data-navigate-track', false);
    }

    public function test_settings_shows_deployed_version(): void
    {
        $path = \App\Support\AppVersion::path();
        @unlink($path);
        $this->get('/settings')->assertSee('Development build');

        config(['app.timezone' => 'America/Denver']);
        file_put_contents($path, json_encode(['commit' => 'abc1234', 'deployed_at' => '2026-11-28T22:42:00Z']));
        try {
            $this->get('/settings')->assertSee('abc1234')->assertSee('Nov 28, 2026 3:42pm');
        } finally {
            @unlink($path);
        }
    }

    public function test_photos_require_login(): void
    {
        $item = $this->makeItem();
        Livewire::test(ItemShow::class, ['item' => $item])->set('newPhotos', [UploadedFile::fake()->image('a.jpg')]);
        $photo = $item->photos()->sole();

        $this->get($photo->url())->assertOk();
        auth()->logout();
        $this->get($photo->url())->assertRedirect('/login');
    }
}
