<?php

namespace App\Console\Commands;

use App\Models\ClassSession;
use Illuminate\Console\Command;

class PruneClassSessions extends Command
{
    protected $signature = 'classpulse:prune {--hours=24 : Delete classrooms older than this many hours}';

    protected $description = 'Delete old classrooms and the student names stored with them';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);

        $count = ClassSession::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Removed {$count} classroom ".($count === 1 ? 'session' : 'sessions').' older than '.$hours.' hours.');

        return self::SUCCESS;
    }
}
