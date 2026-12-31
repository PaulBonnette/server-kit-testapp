<?php

namespace App\Jobs;

use App\Models\Run;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Says in the database that a worker ran it: which queue, and the token the selftest gave. */
class MarkRun implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $token) {}

    public function handle(): void
    {
        Run::mark("queue:{$this->name}", $this->token);
    }
}
