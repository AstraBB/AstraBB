<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpdateRun extends Model
{
    public const STEPS = [
        'prepare' => '1. Vorbereiten',
        'download' => '2. Herunterladen',
        'verify_stage' => '3. Verifizieren & Bereitstellen',
        'maintenance' => '4. Wartungsmodus',
        'backup' => '5. Sicherung erstellen',
        'swap_files' => '6. Dateiwechsel',
        'migrate' => '7. Datenbankmigration',
        'post_process' => '8. Nachbereitung & Caches',
        'health_check' => '9. Gesundheitsprüfung',
        'finalize' => '10. Abschließen',
    ];

    protected $fillable = [
        'from_version',
        'to_version',
        'channel',
        'status',
        'current_step',
        'step_progress',
        'log',
        'backup_path',
        'staging_path',
        'error_message',
        'started_by_user_id',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'step_progress' => 'array',
            'log' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by_user_id');
    }

    public function appendLog(string $step, string $message, string $level = 'info'): void
    {
        $entries = is_array($this->log) ? $this->log : [];
        $entries[] = [
            'at' => now()->toIso8601String(),
            'step' => $step,
            'level' => $level,
            'message' => static::sanitizeLogMessage($message),
        ];
        $this->log = $entries;
    }

    public static function sanitizeLogMessage(string $message): string
    {
        $patterns = [
            '/APP_KEY\s*=\s*\S+/i' => 'APP_KEY=[REDACTED]',
            '/DB_PASSWORD\s*=\s*\S+/i' => 'DB_PASSWORD=[REDACTED]',
            '/MAIL_PASSWORD\s*=\s*\S+/i' => 'MAIL_PASSWORD=[REDACTED]',
            '/base64:[A-Za-z0-9+\/=]{20,}/' => 'base64:[REDACTED]',
            '/(password|secret|token)\s*[:=]\s*[^\s,;]+/i' => '$1=[REDACTED]',
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $message);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, ['completed', 'failed', 'rolled_back'], true);
    }
}
