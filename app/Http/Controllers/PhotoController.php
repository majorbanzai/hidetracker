<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function show(Photo $photo): StreamedResponse
    {
        return Storage::disk('photos')->response($photo->path, headers: [
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
