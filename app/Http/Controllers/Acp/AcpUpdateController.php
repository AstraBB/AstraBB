<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\UpdateRun;
use App\Updater\UpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

class AcpUpdateController extends Controller
{
    public function index(UpdateService $updater): View
    {
        $installedVersion = $updater->installedVersion();
        $codeVersion = $updater->codeVersion();
        $installedAt = $updater->installedAt();
        $channel = (string) config('astrabb.update_channel', 'stable');
        $checkResult = $updater->cachedCheckResult();
        $lastCheckedAt = $updater->lastCheckedAt();
        $lastSuccessfulCheckAt = $updater->lastSuccessfulCheckAt();
        $tufVersions = $updater->tufVersionDiagnostics();

        $activeRun = UpdateRun::query()
            ->with('startedBy')
            ->whereIn('status', ['pending', 'running', 'failed'])
            ->latest('id')
            ->first();

        // Hide an old failed run if a newer completed run already succeeded afterwards
        if ($activeRun !== null && $activeRun->status === 'failed') {
            $newerCompleted = UpdateRun::query()
                ->where('status', 'completed')
                ->where('id', '>', $activeRun->id)
                ->exists();
            if ($newerCompleted) {
                $activeRun = null;
            }
        }

        $recommended = is_array($checkResult['recommended_release'] ?? null)
            ? $checkResult['recommended_release']
            : null;

        $preflight = $updater->preflightChecks($recommended);
        $backups = $updater->backupManager()->listBackups();
        $history = UpdateRun::query()
            ->with('startedBy')
            ->latest('id')
            ->limit(20)
            ->get();

        $steps = UpdateRun::STEPS;

        return view('acp.updates.index', compact(
            'installedVersion',
            'codeVersion',
            'installedAt',
            'channel',
            'checkResult',
            'lastCheckedAt',
            'lastSuccessfulCheckAt',
            'tufVersions',
            'activeRun',
            'recommended',
            'preflight',
            'backups',
            'history',
            'steps'
        ));
    }

    public function check(UpdateService $updater): RedirectResponse
    {
        $result = $updater->checkForUpdates(true);

        if (($result['status'] ?? '') === 'check_failed') {
            return redirect()
                ->route('acp.updates.index')
                ->withErrors(['update' => 'Update-Prüfung fehlgeschlagen: '.($result['error'] ?? 'Unbekannter Fehler')]);
        }

        $msg = match ($result['status'] ?? 'up_to_date') {
            'update_available' => 'Neue kompatible Version AstraBB '.$result['latest_version'].' ist verfügbar.',
            'intermediate_required' => 'AstraBB '.$result['latest_version'].' ist verfügbar (erfordert zunächst Zwischenupdate auf '.$result['intermediate_version'].').',
            'incompatible' => 'AstraBB '.$result['latest_version'].' wurde gefunden, ist aber mit der aktuellen Laufzeitumgebung noch nicht kompatibel.',
            default => 'AstraBB '.$result['installed_version'].' ist auf dem neuesten Stand.',
        };

        return redirect()->route('acp.updates.index')->with('status', $msg);
    }

    public function start(Request $request, UpdateService $updater): RedirectResponse
    {
        $validated = $request->validate([
            'target_version' => ['required', 'string', 'regex:/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/'],
        ]);

        try {
            $updater->startRun(Auth::user(), (string) $validated['target_version']);
        } catch (Throwable $e) {
            return redirect()
                ->route('acp.updates.index')
                ->withErrors(['update' => $e->getMessage()]);
        }

        return redirect()
            ->route('acp.updates.index')
            ->with('status', 'Update auf AstraBB '.$validated['target_version'].' wurde gestartet.');
    }

    public function step(UpdateRun $run, UpdateService $updater): JsonResponse
    {
        $run = $updater->executeNextStep($run);
        $progress = is_array($run->step_progress) ? $run->step_progress : [];

        return response()->json([
            'id' => $run->id,
            'status' => $run->status,
            'current_step' => $run->current_step,
            'completed_steps' => (array) ($progress['completed_steps'] ?? []),
            'error_message' => $run->error_message,
            'log' => is_array($run->log) ? $run->log : [],
            'finished' => $run->isTerminal(),
        ]);
    }

    public function resume(UpdateRun $run, UpdateService $updater): RedirectResponse
    {
        try {
            $updater->resumeRun($run);
        } catch (Throwable $e) {
            return redirect()
                ->route('acp.updates.index')
                ->withErrors(['update' => 'Wiederaufnahme fehlgeschlagen: '.$e->getMessage()]);
        }

        return redirect()->route('acp.updates.index')->with('status', 'Update-Lauf #'.$run->id.' wird fortgesetzt.');
    }

    public function rollback(UpdateRun $run, UpdateService $updater): RedirectResponse
    {
        try {
            $updater->rollbackRun($run);
        } catch (Throwable $e) {
            return redirect()
                ->route('acp.updates.index')
                ->withErrors(['update' => 'Wiederherstellung fehlgeschlagen: '.$e->getMessage()]);
        }

        return redirect()
            ->route('acp.updates.index')
            ->with('status', 'Wiederherstellung auf AstraBB '.$run->from_version.' erfolgreich abgeschlossen.');
    }

    public function deleteBackup(string $name, UpdateService $updater): RedirectResponse
    {
        if (! $updater->backupManager()->deleteBackupByName($name)) {
            return redirect()
                ->route('acp.updates.index')
                ->withErrors(['update' => 'Backup konnte nicht gelöscht werden.']);
        }

        return redirect()
            ->route('acp.updates.index')
            ->with('status', 'Backup „'.$name.'“ wurde entfernt.');
    }
}
