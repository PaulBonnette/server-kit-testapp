<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A document's private file, for a logged-in user only. */
class PrivateFileController extends Controller
{
    public function __invoke(Document $document): StreamedResponse
    {
        abort_unless($document->private_file && Storage::disk('local')->exists($document->private_file), 404);

        return Storage::disk('local')->download($document->private_file);
    }
}
