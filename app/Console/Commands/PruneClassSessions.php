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

        $sessions = ClassSession::query()
            ->with('participants')
            ->where('created_at', '<', $cutoff)
            ->get();

        foreach ($sessions as $session) {
            $session->participants->each->clearScreenshot();
            $session->delete();
        }

        $count = $sessions->count();

        $this->info("Removed {$count} classroom ".($count === 1 ? 'session' : 'sessions').' older than '.$hours.' hours.');

        return self::SUCCESS;
    }
}
