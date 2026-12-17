<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemPruneService
{
    /**
     * Bersihkan data teknis/log yang sudah kedaluwarsa.
     *
     * @return array<string, int> jumlah baris/file yang dibersihkan (atau akan dibersihkan saat dry-run)
     */
    public function prune(bool $dryRun = false): array
    {
        $chunkSize = max(100, (int) config('retention.prune_chunk_size', 1000));

        return [
            'cache' => $this->pruneExpiredCache($dryRun),
            'cache_locks' => $this->pruneExpiredCacheLocks($dryRun),
            'sessions' => $this->pruneSessions($dryRun),
            'password_reset_tokens' => $this->prunePasswordResets($dryRun),
            'jobs' => $this->pruneJobs($dryRun, $chunkSize),
            'failed_jobs' => $this->pruneFailedJobs($dryRun, $chunkSize),
            'job_batches' => $this->pruneJobBatches($dryRun),
            'activity_logs' => $this->pruneActivityLogs($dryRun, $chunkSize),
            'log_files' => $this->pruneLogFiles($dryRun),
        ];
    }

    private function pruneExpiredCache(bool $dryRun): int
    {
        if (! Schema::hasTable('cache')) {
            return 0;
        }

        $query = DB::table('cache')->where('expiration', '<=', now()->timestamp);

        return $this->deleteOrCount(clone $query, $dryRun, 'cache', max(1, (int) config('retention.prune_chunk_size', 1000)));
    }

    private function pruneExpiredCacheLocks(bool $dryRun): int
    {
        if (! Schema::hasTable('cache_locks')) {
            return 0;
        }

        $query = DB::table('cache_locks')->where('expiration', '<=', now()->timestamp);

        return $this->deleteOrCount(clone $query, $dryRun, 'cache_locks', 1);
    }

    private function pruneSessions(bool $dryRun): int
    {
        if (! Schema::hasTable('sessions')) {
            return 0;
        }

        $lifetimeMinutes = max(1, (int) config('session.lifetime', 120));
        $cutoff = now()->subMinutes($lifetimeMinutes)->timestamp;
        $query = DB::table('sessions')->where('last_activity', '<', $cutoff);

        return $this->deleteOrCount(clone $query, $dryRun, 'sessions', 1);
    }

    private function prunePasswordResets(bool $dryRun): int
    {
        if (! Schema::hasTable('password_reset_tokens')) {
            return 0;
        }

        $hours = max(1, (int) config('retention.password_reset_hours', 24));
        $query = DB::table('password_reset_tokens')->where(function ($query) use ($hours) {
            $query->whereNull('created_at')->orWhere('created_at', '<', now()->subHours($hours));
        });

        return $this->deleteOrCount(clone $query, $dryRun, 'password_reset_tokens', 1);
    }

    private function pruneJobs(bool $dryRun, int $chunkSize): int
    {
        if (! Schema::hasTable('jobs')) {
            return 0;
        }

        $days = max(1, (int) config('retention.jobs_days', 30));
        $query = DB::table('jobs')->where('available_at', '<', now()->subDays($days)->timestamp);

        return $this->deleteInChunks($query, 'jobs', 'id', $chunkSize, $dryRun);
    }

    private function pruneFailedJobs(bool $dryRun, int $chunkSize): int
    {
        if (! Schema::hasTable('failed_jobs')) {
            return 0;
        }

        $days = max(1, (int) config('retention.failed_jobs_days', 30));
        $query = DB::table('failed_jobs')->where('failed_at', '<', now()->subDays($days));

        return $this->deleteInChunks($query, 'failed_jobs', 'id', $chunkSize, $dryRun);
    }

    private function pruneJobBatches(bool $dryRun): int
    {
        if (! Schema::hasTable('job_batches')) {
            return 0;
        }

        $days = max(1, (int) config('retention.job_batches_days', 30));
        $cutoff = now()->subDays($days)->timestamp;
        $query = DB::table('job_batches')->where(function ($query) use ($cutoff) {
            $query->where('finished_at', '<', $cutoff)
                ->orWhere('cancelled_at', '<', $cutoff);
        });

        return $this->deleteOrCount(clone $query, $dryRun, 'job_batches', 1);
    }

    private function pruneActivityLogs(bool $dryRun, int $chunkSize): int
    {
        if (! Schema::hasTable('activity_logs')) {
            return 0;
        }

        $days = (int) config('retention.activity_logs_days', 0);

        if ($days <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($days);
        $query = DB::table('activity_logs')
            ->where(function ($query) use ($cutoff) {
                $query->whereNull('created_at')->orWhere('created_at', '<', $cutoff);
            });

        return $this->deleteInChunks($query, 'activity_logs', 'id', $chunkSize, $dryRun);
    }

    private function pruneLogFiles(bool $dryRun): int
    {
        $dir = (string) config('retention.log_dir', storage_path('logs'));

        if (! is_dir($dir)) {
            return 0;
        }

        $days = max(1, (int) config('retention.log_files_days', 14));
        $cutoff = now()->subDays($days)->timestamp;
        $maxBytes = max(1, (int) config('retention.log_file_max_mb', 5)) * 1024 * 1024;
        $files = glob(rtrim($dir, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'*.log') ?: [];
        $affected = 0;

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }

            $mtime = @filemtime($file);
            $size = @filesize($file);

            if ($mtime !== false && $mtime < $cutoff) {
                $affected++;

                if (! $dryRun) {
                    @unlink($file);
                }

                continue;
            }

            if ($size !== false && $size > $maxBytes) {
                $affected++;

                if (! $dryRun) {
                    $this->trimLogFile($file, $size, $maxBytes);
                }
            }
        }

        return $affected;
    }

    private function trimLogFile(string $file, int $size, int $maxBytes): void
    {
        $keepBytes = max(1024, intdiv($maxBytes, 2));
        $handle = @fopen($file, 'r');

        if ($handle === false) {
            return;
        }

        fseek($handle, max(0, $size - $keepBytes));
        $tail = stream_get_contents($handle);
        fclose($handle);

        if ($tail === false) {
            return;
        }

        $marker = '[log dipangkas otomatis pada '.now()->toDateTimeString()."]\n";
        file_put_contents($file, $marker.$tail, LOCK_EX);
    }

    private function deleteOrCount($query, bool $dryRun, string $table, int $chunkSize): int
    {
        if ($dryRun) {
            return (int) (clone $query)->count();
        }

        if ($chunkSize <= 1) {
            return (int) $query->delete();
        }

        return $this->deleteInChunks($query, $table, $this->chunkKey($table), $chunkSize, false);
    }

    private function deleteInChunks($query, string $table, string $keyColumn, int $chunkSize, bool $dryRun): int
    {
        if ($dryRun) {
            return (int) (clone $query)->count();
        }

        $deleted = 0;

        do {
            $ids = (clone $query)->orderBy($keyColumn)->limit($chunkSize)->pluck($keyColumn)->all();

            if ($ids === []) {
                break;
            }

            $deleted += (int) DB::table($table)->whereIn($keyColumn, $ids)->delete();
        } while (count($ids) === $chunkSize);

        return $deleted;
    }

    private function chunkKey(string $table): string
    {
        return match ($table) {
            'cache', 'cache_locks' => 'key',
            'password_reset_tokens' => 'email',
            default => 'id',
        };
    }
}
