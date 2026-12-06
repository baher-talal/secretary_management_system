<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Private file storage on the server (storage/app/private). Works with any model having path/original_name/mime. */
class FileStore
{
    public static function put(UploadedFile $f, string $dir = 'documents'): array
    {
        $name = $dir.'/'.Str::uuid().($f->getClientOriginalExtension() ? '.'.$f->getClientOriginalExtension() : '');
        Storage::disk('local')->putFileAs($dir, $f, basename($name));

        return ['path' => $name, 'original_name' => $f->getClientOriginalName(), 'size' => $f->getSize(), 'mime' => $f->getClientMimeType()];
    }

    public static function contents(object $file): string
    {
        return (string) Storage::disk('local')->get($file->path);
    }

    public static function download(object $file)
    {
        return Storage::disk('local')->download($file->path, $file->original_name);
    }

    /** Opens in the browser (PDF / images preview). */
    public static function inline(object $file)
    {
        return Storage::disk('local')->response($file->path, $file->original_name, ['Content-Type' => $file->mime], 'inline');
    }
}
