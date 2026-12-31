<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Proof that something ran by itself: the scheduler's task every minute (name 'scheduler'), and the jobs the selftest
 * puts in a queue (name 'queue:NAME', with the token it gave).
 *
 * @property string $name
 * @property string|null $token
 * @property string|null $ran_as
 */
class Run extends Model
{
    protected $fillable = ['name', 'token', 'ran_as'];

    /** Remember that it ran now, and as which user on the server. */
    public static function mark(string $name, ?string $token = null): void
    {
        $user = function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? null) : null;
        $run = static::firstOrNew(['name' => $name]);
        $run->fill(['token' => $token, 'ran_as' => $user]);
        $run->updated_at = now();   // also when nothing else changed
        $run->save();
    }
}
