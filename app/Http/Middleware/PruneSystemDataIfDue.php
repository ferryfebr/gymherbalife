<?php

namespace App\Http\Middleware;

use App\Services\SystemPruneService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PruneSystemDataIfDue
{
    public function __construct(private readonly SystemPruneService $pruner) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->isDue()) {
            $this->markRan();

            app()->terminating(function () {
                try {
                    $this->pruner->prune();
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        }

        return $response;
    }

    private function isDue(): bool
    {
        if (app()->runningUnitTests() || ! config('retention.auto_prune_on_request', true)) {
            return false;
        }

        $marker = $this->markerPath();

        if (! is_file($marker)) {
            return true;
        }

        $lastRun = @filemtime($marker);

        if ($lastRun === false) {
            return true;
        }

        $intervalHours = max(1, (int) config('retention.auto_prune_interval_hours', 24));

        return $lastRun <= now()->subHours($intervalHours)->timestamp;
    }

    private function markRan(): void
    {
        $directory = dirname($this->markerPath());

        if (! is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        @touch($this->markerPath());
    }

    private function markerPath(): string
    {
        return storage_path('framework/system-prune.at');
    }
}
