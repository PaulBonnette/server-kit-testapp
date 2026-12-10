<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** An uploaded pair of files: one public, one private. */
#[Fillable(['title', 'public_file', 'private_file'])]
class Document extends Model
{
    protected static function booted(): void
    {
        // Deleting a document deletes its files: PHP must be allowed to remove what it saved.
        static::deleted(function (Document $document) {
            if ($document->public_file) {
                Storage::disk('public')->delete($document->public_file);
            }
            if ($document->private_file) {
                Storage::disk('local')->delete($document->private_file);
            }
        });
    }
}
