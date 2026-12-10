<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Plain HTTP endpoints for server-kit's selftest: the same login and the same
 * disks as the Filament panel, without a browser. JSON in and out.
 *
 *   GET    /exercise/session            a session and its CSRF token
 *   POST   /exercise/login              email, password
 *   POST   /exercise/documents          title, public_file and/or private_file (multipart)
 *   DELETE /exercise/documents/{id}     the document and its files
 */
class ExerciseController extends Controller
{
    public function session(Request $request): JsonResponse
    {
        return response()->json(['token' => $request->session()->token()]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();

        return response()->json(['ok' => true, 'token' => $request->session()->token()]);
    }

    public function store(Request $request): JsonResponse
    {
        $max = (int) config('testapp.max_upload_kb');
        $request->validate([
            'title' => 'required|string|max:255',
            'public_file' => "nullable|file|max:{$max}",
            'private_file' => "nullable|file|max:{$max}",
        ]);

        $document = Document::create([
            'title' => $request->string('title'),
            'public_file' => $request->file('public_file')?->store('documents', 'public'),
            'private_file' => $request->file('private_file')?->store('documents', 'local'),
        ]);

        return response()->json([
            'id' => $document->id,
            'public_file' => $document->public_file,
            'private_file' => $document->private_file,
            'public_url' => $document->public_file ? Storage::disk('public')->url($document->public_file) : null,
            'private_url' => $document->private_file ? route('documents.private', $document) : null,
        ], 201);
    }

    public function destroy(Document $document): JsonResponse
    {
        $document->delete();

        return response()->json(['ok' => true]);
    }
}
