<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VerifyEmailInfrastructureCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'mail:doctor {--json : Output diagnostics as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Inspect SMTP, queue backlog, failed jobs, and scheduler heartbeat health without exposing secrets';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $queueConnection = (string) config('queue.default', 'sync');
        $pendingJobsCount = 0;
        $oldestPendingMinutes = null;
        $failedJobsCount = 0;
        $latestFailedSummary = null;

        try {
            if (Schema::hasTable('jobs')) {
                $pendingJobsCount = DB::table('jobs')->count();
                $oldestCreatedAt = DB::table('jobs')->min('created_at');
                if ($oldestCreatedAt !== null) {
                    $oldestPendingMinutes = (int) floor((time() - (int) $oldestCreatedAt) / 60);
                }
            }
        } catch (\Throwable $e) {
            // Keep safe defaults
        }

        try {
            if (Schema::hasTable('failed_jobs')) {
                $failedJobsCount = DB::table('failed_jobs')->count();
                $latestFailed = DB::table('failed_jobs')->orderByDesc('id')->first(['failed_at', 'exception']);
                if ($latestFailed) {
                    $firstLine = strtok((string) $latestFailed->exception, "\n") ?: '';
                    $latestFailedSummary = trim(($latestFailed->failed_at ?? '') . ' — ' . mb_substr($firstLine, 0, 180));
                }
            }
        } catch (\Throwable $e) {
            // Keep safe defaults
        }

        $heartbeatRaw = null;
        try {
            $heartbeatRaw = Cache::get('mcs:scheduler:last_heartbeat');
        } catch (\Throwable $e) {
            // Keep null
        }

        $payload = [
            'mail_driver' => (string) config('mail.default', 'log'),
            'smtp_host' => (string) config('mail.mailers.smtp.host', ''),
            'smtp_port' => (int) config('mail.mailers.smtp.port', 587),
            'smtp_encryption' => (string) (config('mail.mailers.smtp.encryption') ?: 'none'),
            'from_address' => (string) config('mail.from.address', ''),
            'from_name' => (string) config('mail.from.name', ''),
            'has_smtp_username' => !empty(config('mail.mailers.smtp.username')),
            'has_smtp_password' => !empty(config('mail.mailers.smtp.password')),
            'queue_connection' => $queueConnection,
            'pending_jobs_count' => $pendingJobsCount,
            'oldest_pending_job_age_minutes' => $oldestPendingMinutes,
            'failed_jobs_count' => $failedJobsCount,
            'latest_failed_job_summary' => $latestFailedSummary,
            'scheduler_last_heartbeat' => $heartbeatRaw ? Carbon::parse($heartbeatRaw)->toIso8601String() : null,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($payload as $key => $value) {
            $display = is_bool($value) ? ($value ? 'true' : 'false') : ($value === null || $value === '' ? '—' : (string) $value);
            $rows[] = [$key, $display];
        }
        $this->table(['Check', 'Value'], $rows);

        return Command::SUCCESS;
    }
}
