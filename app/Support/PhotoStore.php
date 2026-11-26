<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Photo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Saves phone photos to the private `photos` disk, downsized so pages stay fast on cell data. */
class PhotoStore
{
    private const MAX_EDGE = 2000;

    public static function store(UploadedFile $file, Item $item, string $kind = 'intake'): Photo
    {
        $dir = 'items/'.$item->id;
        $name = now()->format('Ymd-His').'-'.Str::random(6).'.jpg';
        $disk = Storage::disk('photos');

        $jpeg = self::resize($file->getRealPath());

        if ($jpeg !== null) {
            $disk->put("$dir/$name", $jpeg);
        } else {
            // Couldn't process (e.g. unsupported format) — keep the original as-is.
            $name = Str::beforeLast($name, '.').'.'.($file->guessExtension() ?: 'bin');
            $disk->putFileAs($dir, $file, $name);
        }

        $photo = $item->photos()->create(['path' => "$dir/$name", 'kind' => $kind]);
        $item->log($kind === 'finished' ? 'Finished photo added' : 'Photo added');

        return $photo;
    }

    private static function resize(string $path): ?string
    {
        try {
            if (extension_loaded('imagick')) {
                $img = new \Imagick($path);
                $img->autoOrient();
                $img->thumbnailImage(self::MAX_EDGE, self::MAX_EDGE, true, false);
                $img->stripImage();
                $img->setImageFormat('jpeg');
                $img->setImageCompressionQuality(82);

                return $img->getImagesBlob();
            }

            if (extension_loaded('gd')) {
                $src = @imagecreatefromstring(file_get_contents($path));
                if (! $src) {
                    return null;
                }
                $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
                $src = match ($orientation) {
                    3 => imagerotate($src, 180, 0),
                    6 => imagerotate($src, -90, 0),
                    8 => imagerotate($src, 90, 0),
                    default => $src,
                };
                $w = imagesx($src);
                $h = imagesy($src);
                $scale = min(1, self::MAX_EDGE / max($w, $h));
                $dst = $scale < 1 ? imagescale($src, (int) round($w * $scale), (int) round($h * $scale)) : $src;
                ob_start();
                imagejpeg($dst, null, 82);

                return ob_get_clean();
            }
        } catch (Throwable $e) {
            report($e);
        }

        return null;
    }
}
