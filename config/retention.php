<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Retensi data sistem (auto-clean)
    |--------------------------------------------------------------------------
    | Data transaksi, member, stok, shift, dan keuangan TIDAK pernah dihapus
    | otomatis. Yang dibersihkan hanya data teknis/log yang bisa tumbuh terus.
    */
    // 0 = simpan permanen. Log aktivitas penting tidak dihapus otomatis secara default.
    'activity_logs_days' => (int) env('RETENTION_ACTIVITY_LOGS_DAYS', 0),
    'jobs_days' => (int) env('RETENTION_JOBS_DAYS', 30),
    'failed_jobs_days' => (int) env('RETENTION_FAILED_JOBS_DAYS', 30),
    'job_batches_days' => (int) env('RETENTION_JOB_BATCHES_DAYS', 30),
    'password_reset_hours' => (int) env('RETENTION_PASSWORD_RESET_HOURS', 24),
    'log_files_days' => (int) env('RETENTION_LOG_FILES_DAYS', 14),
    'log_file_max_mb' => (int) env('RETENTION_LOG_FILE_MAX_MB', 5),
    'prune_chunk_size' => (int) env('RETENTION_PRUNE_CHUNK_SIZE', 1000),
    'log_dir' => storage_path('logs'),

    // Fallback agar pembersihan tetap jalan walau cron hosting belum diatur.
    'auto_prune_on_request' => filter_var(env('RETENTION_AUTO_PRUNE_ON_REQUEST', true), FILTER_VALIDATE_BOOL),
    'auto_prune_interval_hours' => (int) env('RETENTION_AUTO_PRUNE_INTERVAL_HOURS', 24),
];
