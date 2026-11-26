<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\RedirectResponse;

class TagLookupController extends Controller
{
    /** Scanned or typed tag: open the item, or start intake with that tag if it's new. */
    public function __invoke(string $tag): RedirectResponse
    {
        $item = Item::findByTag($tag);

        return $item
            ? redirect()->route('items.show', $item)
            : redirect()->route('intake', ['tag' => Item::normalizeTag($tag)])
                ->with('notice', "Tag {$tag} isn’t in the system yet — start a new intake with it.");
    }
}
