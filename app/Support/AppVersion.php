<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** The deployed git commit and time, written to storage/app/deploy.json by deploy.sh. */
class AppVersion
{
    public static function path(): string
    {
        return storage_path('app/deploy.json');
    }

    /** @return array{commit: string, deployed_at: ?Carbon}|null */
    public static function current(): ?array
    {
        if (! is_file(self::path())) {
            return null;
        }

        $data = json_decode((string) file_get_contents(self::path()), true);
        if (! is_array($data) || empty($data['commit'])) {
            return null;
        }

        return [
            'commit' => (string) $data['commit'],
            'deployed_at' => ! empty($data['deployed_at'])
                ? Carbon::parse($data['deployed_at'])->setTimezone(config('app.timezone'))
                : null,
        ];
    }
}
