<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Everything the app writes while it runs, written once, as PHP on the server:
 * the database, session, cache, log, both disks and compiled views. A file or
 * folder PHP can't write (the usual cause: an artisan command, run as another
 * user, made it) shows up here as a failed check and a 500.
 */
class SelfcheckController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = Str::random(16);

        $checks = [
            'database' => function () {
                DB::table('cache')->count();   // throws when the app's tables can't be read

                return DB::select('select 1 as ok')[0]->ok == 1;
            },
            'session' => function () use ($request, $token) {
                $request->session()->put('selfcheck', $token);
                $request->session()->save();

                return $request->session()->get('selfcheck') === $token;
            },
            'cache' => function () use ($token) {
                Cache::put('selfcheck', $token, 60);
                $ok = Cache::get('selfcheck') === $token;
                Cache::forget('selfcheck');

                return $ok;
            },
            // Opened for appending, as Laravel does: made if it isn't there, and nothing written
            // (LOG_LEVEL may be warning or higher, so a test line wouldn't prove anything).
            'log' => function () {
                $file = storage_path('logs/laravel.log');
                $handle = fopen($file, 'a');
                if ($handle === false) {
                    return false;
                }
                fclose($handle);
                clearstatcache();

                return is_writable($file);
            },
            'public disk' => fn () => $this->disk('public', $token),
            'local disk' => fn () => $this->disk('local', $token),
            'livewire uploads' => fn () => $this->disk('local', $token, 'livewire-tmp'),
            'views' => fn () => str_contains(view('selfcheck', ['token' => $token])->render(), $token),
        ];

        $results = [];
        foreach ($checks as $name => $check) {
            try {
                $results[$name] = $check() ? 'ok' : 'failed';
            } catch (Throwable $e) {
                $results[$name] = 'failed: '.Str::limit($e->getMessage(), 200);
            }
        }

        $ok = ! array_filter($results, fn ($r) => $r !== 'ok');

        return response()->json([
            'ok' => $ok,
            'php' => PHP_VERSION,
            'user' => function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? null) : null,
            'checks' => $results,
        ], $ok ? 200 : 500);
    }

    /** Write, read back and delete a file on a disk, in a folder of its own. */
    private function disk(string $disk, string $token, string $folder = 'selfcheck'): bool
    {
        $path = "{$folder}/selfcheck-{$token}.txt";
        Storage::disk($disk)->put($path, $token);
        $ok = Storage::disk($disk)->get($path) === $token;
        Storage::disk($disk)->delete($path);

        return $ok && ! Storage::disk($disk)->exists($path);
    }
}
