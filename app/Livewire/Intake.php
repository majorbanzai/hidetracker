<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Payment;
use App\Models\Status;
use App\Support\Money;
use App\Support\PhotoStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Intake · Hide Tracker')]
class Intake extends Component
{
    use WithFileUploads;

    /** Adding items to an existing batch instead of starting a new one. */
    #[Url(as: 'batch')]
    public ?int $batchId = null;

    /** Existing open batch picked in the form (alternative to starting a new batch). */
    public string $addToBatchId = '';

    /** User-entered batch name; displayed with the id appended, e.g. NOV26-37. */
    public string $batchName = '';

    public bool $batchNameEdited = false;

    #[Url(as: 'customer')]
    public ?int $customerId = null;

    public string $customerSearch = '';

    public bool $newCustomer = false;

    public array $customer = ['name' => '', 'phone' => '', 'email' => '', 'address' => ''];

    public string $receivedOn = '';

    public string $dueOn = '';

    public string $notes = '';

    public string $deposit = '';

    public string $depositMethod = 'cash';

    public array $items = [];

    /** Photos per item row: photos[rowIndex] = [TemporaryUploadedFile, ...] */
    public array $photos = [];

    /** Unknown tag this intake was opened from (via scan/lookup), for the banner. */
    public ?string $scannedTag = null;

    public function mount(): void
    {
        $this->receivedOn = today()->toDateString();
        $this->batchName = Batch::defaultName($this->receivedOn);

        if ($this->batchId) {
            $batch = Batch::findOrFail($this->batchId);
            $this->customerId = $batch->customer_id;
        }

        $this->scannedTag = Item::normalizeTag(request()->query('tag')) ?: null;
        $this->addItem($this->scannedTag);
    }

    public function addItem(?string $tag = null): void
    {
        $previous = end($this->items) ?: null;
        $this->items[] = [
            'tag' => Item::normalizeTag($tag) ?: (string) Item::suggestNextTag($previous['tag'] ?? null),
            'item_type' => $previous['item_type'] ?? 'hide',
            'species' => $previous['species'] ?? '',
            'service' => '',
            'game_tag' => '',
            'price' => '',
            'notes' => '',
        ];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index], $this->photos[$index]);
        $this->items = array_values($this->items);
        $this->photos = array_values($this->photos);
    }

    public function setTag(int $index, string $tag): void
    {
        $this->items[$index]['tag'] = Item::normalizeTag($tag);
        $this->resetErrorBag("items.$index.tag");
    }

    public function removePhoto(int $index, int $photoIndex): void
    {
        unset($this->photos[$index][$photoIndex]);
        $this->photos[$index] = array_values($this->photos[$index]);
    }

    public function updatedBatchName(): void
    {
        $this->batchNameEdited = true;
    }

    /** Keep the default MMMYY name in step with the received date until the user types their own. */
    public function updatedReceivedOn(): void
    {
        if (! $this->batchNameEdited && $this->receivedOn) {
            $this->batchName = Batch::defaultName($this->receivedOn);
        }
    }

    /** The batch items will be added to, if not creating a new one. */
    public function targetBatchId(): ?int
    {
        return $this->batchId ?: ((int) $this->addToBatchId ?: null);
    }

    public function selectCustomer(int $id): void
    {
        $this->customerId = $id;
        $this->newCustomer = false;
        $this->customerSearch = '';
        $this->addToBatchId = '';
    }

    public function clearCustomer(): void
    {
        $this->customerId = null;
        $this->addToBatchId = '';
    }

    public function startNewCustomer(): void
    {
        $this->newCustomer = true;
        $this->customerId = null;
        $this->addToBatchId = '';
        $this->customer['name'] = preg_match('/\d{3}/', $this->customerSearch) ? '' : $this->customerSearch;
        $this->customer['phone'] = preg_match('/\d{3}/', $this->customerSearch) ? $this->customerSearch : '';
    }

    protected function rules(): array
    {
        $tags = array_column($this->items, 'tag');

        return [
            'customerId' => [Rule::requiredIf(! $this->newCustomer), 'nullable', 'exists:customers,id'],
            'customer.name' => [Rule::requiredIf($this->newCustomer), 'nullable', 'string', 'max:255'],
            'customer.phone' => ['nullable', 'string', 'max:32'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.address' => ['nullable', 'string', 'max:1000'],
            'addToBatchId' => ['nullable', Rule::exists('batches', 'id')->where('customer_id', $this->customerId)],
            'batchName' => [Rule::requiredIf(! $this->targetBatchId()), 'nullable', 'string', 'max:50'],
            'receivedOn' => [Rule::requiredIf(! $this->targetBatchId()), 'nullable', 'date'],
            'dueOn' => ['nullable', 'date'],
            'deposit' => ['nullable', 'regex:/^\$?[\d,]*(\.\d{0,2})?$/'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tag' => [
                'required', 'string', 'max:32', 'unique:items,tag_number',
                function ($attr, $value, $fail) use ($tags) {
                    if (count(array_keys($tags, $value, true)) > 1) {
                        $fail('This tag is used twice.');
                    }
                },
            ],
            'items.*.item_type' => ['required', Rule::in(array_keys(Item::TYPES))],
            'items.*.species' => ['nullable', 'string', 'max:100'],
            'items.*.service' => ['nullable', 'string', 'max:255'],
            'items.*.game_tag' => ['nullable', 'string', 'max:100'],
            'items.*.price' => ['nullable', 'regex:/^\$?[\d,]*(\.\d{0,2})?$/'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'photos.*.*' => ['image', 'max:20480'],
        ];
    }

    protected function messages(): array
    {
        return [
            'customerId.required' => 'Pick a hunter or add a new one.',
            'items.*.tag.required' => 'Scan or type the tag number.',
            'items.*.tag.unique' => 'This tag is already on another item.',
            'items.*.price.regex' => 'Enter a dollar amount, like 150 or 150.00.',
            'deposit.regex' => 'Enter a dollar amount, like 50 or 50.00.',
            'batchName.required' => 'Give the batch a name.',
        ];
    }

    public function save()
    {
        $this->validate();

        $initial = Status::all()->groupBy('item_type')->map(fn ($s) => $s->sortBy('sort_order')->first());
        foreach ($this->items as $row) {
            abort_unless($initial[$row['item_type']] ?? null, 500, "No statuses set up for {$row['item_type']}.");
        }

        $batch = DB::transaction(function () use ($initial) {
            if ($this->targetBatchId()) {
                $batch = Batch::findOrFail($this->targetBatchId());
            } else {
                $customerId = $this->newCustomer
                    ? Customer::create(array_map(fn ($v) => $v === '' ? null : $v, $this->customer))->id
                    : $this->customerId;

                $batch = Batch::create([
                    'customer_id' => $customerId,
                    'name' => trim($this->batchName),
                    'received_on' => $this->receivedOn,
                    'due_on' => $this->dueOn ?: null,
                    'notes' => $this->notes ?: null,
                ]);

                if ($cents = Money::parse($this->deposit)) {
                    $batch->payments()->create([
                        'amount_cents' => $cents,
                        'method' => $this->depositMethod,
                        'paid_on' => $this->receivedOn,
                        'note' => 'Deposit',
                    ]);
                }
            }

            foreach ($this->items as $i => $row) {
                $status = $initial[$row['item_type']];
                $item = $batch->items()->create([
                    'tag_number' => $row['tag'],
                    'item_type' => $row['item_type'],
                    'species' => $row['species'] ?: null,
                    'service' => $row['service'] ?: null,
                    'game_tag' => $row['game_tag'] ?: null,
                    'price_cents' => Money::parse($row['price']),
                    'notes' => $row['notes'] ?: null,
                    'status_id' => $status->id,
                    'due_on' => $batch->due_on,
                ]);
                $item->log('Received', $status->id);

                foreach ($this->photos[$i] ?? [] as $upload) {
                    PhotoStore::store($upload, $item, 'intake');
                }
            }

            return $batch;
        });

        session()->flash('notice', count($this->items).' item(s) checked in.');

        return $this->redirectRoute('batches.show', $batch, navigate: true);
    }

    public function render()
    {
        return view('livewire.intake', [
            'batch' => $this->targetBatchId() ? Batch::with('customer')->find($this->targetBatchId()) : null,
            'lockedBatch' => (bool) $this->batchId,
            'openBatches' => $this->customerId && ! $this->batchId
                ? Batch::where('customer_id', $this->customerId)->open()->withCount('items')->latest('received_on')->latest('id')->get()
                : collect(),
            'selectedCustomer' => $this->customerId ? Customer::find($this->customerId) : null,
            'matches' => strlen(trim($this->customerSearch)) >= 2
                ? Customer::search($this->customerSearch)->orderBy('name')->limit(8)->get()
                : collect(),
            'speciesOptions' => Item::query()->whereNotNull('species')->distinct()->orderBy('species')->pluck('species')
                ->merge(['Whitetail deer', 'Mule deer', 'Elk', 'Black bear', 'Antelope', 'Moose', 'Coyote', 'Bison'])->unique()->values(),
            'serviceOptions' => Item::query()->whereNotNull('service')->distinct()->orderBy('service')->pluck('service')
                ->merge(['Hair-on tan', 'Hair-off / leather', 'Buckskin', 'Rug', 'European mount'])->unique()->values(),
        ]);
    }
}
