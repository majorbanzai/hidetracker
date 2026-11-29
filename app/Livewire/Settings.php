<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Status;
use App\Support\AppVersion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Settings · Hide Tracker')]
class Settings extends Component
{
    public string $type = 'hide';

    /** status id => name, for inline renaming */
    public array $names = [];

    public string $newName = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public function mount(): void
    {
        $this->loadNames();
    }

    public function updatedType(): void
    {
        $this->loadNames();
    }

    private function loadNames(): void
    {
        $this->names = Status::forType($this->type)->pluck('name', 'id')->all();
        $this->resetErrorBag();
    }

    public function rename(int $id): void
    {
        $this->validate([
            "names.$id" => ['required', 'string', 'max:50', Rule::unique('statuses', 'name')->where('item_type', $this->type)->ignore($id)],
        ], ["names.$id.unique" => 'That name is already used.', "names.$id.required" => 'Name can’t be blank.']);

        Status::findOrFail($id)->update(['name' => trim($this->names[$id])]);
    }

    public function move(int $id, int $direction): void
    {
        $statuses = Status::forType($this->type)->get()->values();
        $index = $statuses->search(fn ($s) => $s->id === $id);
        $swap = $statuses[$index + $direction] ?? null;
        if ($index === false || ! $swap) {
            return;
        }

        DB::transaction(function () use ($statuses, $index, $swap) {
            [$a, $b] = [$statuses[$index]->sort_order, $swap->sort_order];
            $statuses[$index]->update(['sort_order' => $b]);
            $swap->update(['sort_order' => $a]);
        });
        $this->loadNames();
    }

    public function setStage(int $id, string $stage): void
    {
        abort_unless(array_key_exists($stage, Status::STAGES), 422);
        Status::findOrFail($id)->update(['stage' => $stage]);
    }

    public function add(): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:50', Rule::unique('statuses', 'name')->where('item_type', $this->type)],
        ], ['newName.unique' => 'That name is already used.']);

        // Insert before the "ready" stage by default, since new steps are usually shop work.
        $statuses = Status::forType($this->type)->get();
        $firstReady = $statuses->firstWhere('stage', '!=', Status::STAGE_WORKING);
        $order = $firstReady ? $firstReady->sort_order : ($statuses->max('sort_order') + 10);
        Status::forType($this->type)->where('sort_order', '>=', $order)->increment('sort_order', 10);

        Status::create(['item_type' => $this->type, 'name' => trim($this->newName), 'sort_order' => $order, 'stage' => Status::STAGE_WORKING]);
        $this->newName = '';
        $this->loadNames();
    }

    public function remove(int $id): void
    {
        if (Item::where('status_id', $id)->exists()) {
            $this->addError("names.$id", 'Items are in this status. Move them first.');

            return;
        }
        if (Status::forType($this->type)->count() <= 2) {
            $this->addError("names.$id", 'Keep at least two statuses.');

            return;
        }
        Status::findOrFail($id)->delete();
        $this->loadNames();
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'current_password'],
            'newPassword' => ['required', 'string', 'min:10'],
        ]);

        Auth::user()->update(['password' => Hash::make($this->newPassword)]);
        $this->reset('currentPassword', 'newPassword');
        session()->flash('password-saved', true);
    }

    public function render()
    {
        return view('livewire.settings', [
            'statuses' => Status::forType($this->type)->withCount('items')->get(),
            'version' => AppVersion::current(),
        ]);
    }
}
