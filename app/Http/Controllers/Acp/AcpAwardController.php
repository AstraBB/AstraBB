<?php

namespace App\Http\Controllers\Acp;

use App\Awards\AwardService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Award;
use App\Models\Board;
use App\Models\User;
use App\Models\UserAward;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AcpAwardController extends Controller
{
    public function __construct(
        private readonly AwardService $awardService = new AwardService,
    ) {}

    public function index(Request $request): View
    {
        $this->awardService->seedDefaultAwardsOnce();

        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $grantMode = (string) $request->query('grant_mode', 'all');

        $query = Award::query()
            ->withCount(['activeUserAwards as recipients_count'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('description', 'like', '%'.$q.'%');
            });
        }

        if (in_array($status, ['active', 'paused'], true)) {
            $query->where('status', $status);
        }

        if (in_array($grantMode, ['automatic', 'manual', 'both'], true)) {
            $query->where('grant_mode', $grantMode);
        }

        $awards = $query->paginate(20)->withQueryString();
        $engine = $this->awardService->engine();
        $moduleEnabled = AwardService::isEnabled();

        return view('acp.awards.index', compact(
            'awards',
            'q',
            'status',
            'grantMode',
            'engine',
            'moduleEnabled'
        ));
    }

    public function create(): View
    {
        $award = new Award([
            'icon' => 'star',
            'color' => '#00a6f4',
            'status' => 'active',
            'grant_mode' => 'automatic',
            'sort_order' => ((int) Award::max('sort_order')) + 10,
            'rules' => [
                'match' => 'all',
                'conditions' => [
                    ['type' => 'metric', 'source' => 'core', 'metric' => 'posts_count', 'operator' => 'gte', 'value' => 10],
                ],
            ],
        ]);

        return $this->renderFormView($award, false);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateAwardPayload($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        $award = Award::query()->create(array_merge($data, [
            'slug' => Award::generateUniqueSlug($data['name']),
        ]));

        AuditLog::record('admin', 'award.create', 'Auszeichnung „'.$award->name.'“ angelegt.', $award);

        return redirect()->route('acp.awards.index')->with('status', 'Auszeichnung „'.$award->name.'“ wurde angelegt.');
    }

    public function edit(Award $award): View
    {
        return $this->renderFormView($award, true);
    }

    public function update(Request $request, Award $award): RedirectResponse
    {
        $data = $this->validateAwardPayload($request);
        if ($data instanceof RedirectResponse) {
            return $data;
        }

        $award->update($data);

        AuditLog::record('admin', 'award.update', 'Auszeichnung „'.$award->name.'“ bearbeitet.', $award);

        return redirect()->route('acp.awards.index')->with('status', 'Auszeichnung „'.$award->name.'“ wurde gespeichert.');
    }

    public function toggleStatus(Award $award): RedirectResponse
    {
        $nextStatus = $award->status === 'active' ? 'paused' : 'active';
        $award->update(['status' => $nextStatus]);

        AuditLog::record('admin', 'award.status', 'Auszeichnung „'.$award->name.'“ auf '.$nextStatus.' gesetzt.', $award);

        return back()->with('status', 'Auszeichnung „'.$award->name.'“ wurde '.($nextStatus === 'active' ? 'aktiviert' : 'pausiert').'.');
    }

    public function destroy(Award $award): RedirectResponse
    {
        $name = $award->name;
        $count = $award->activeUserAwards()->count();
        $award->delete();

        AuditLog::record('admin', 'award.delete', 'Auszeichnung „'.$name.'“ ('.$count.' Empfänger) gelöscht.');

        return redirect()->route('acp.awards.index')->with('status', 'Auszeichnung „'.$name.'“ und '.$count.' zugehörige Vergaben wurden gelöscht.');
    }

    public function recipients(Request $request, Award $award): View
    {
        $q = trim((string) $request->query('q', ''));
        $memberSearch = trim((string) $request->query('member_q', ''));

        $activeGrants = UserAward::query()
            ->with(['user.group', 'grantedBy'])
            ->where('award_id', $award->id)
            ->whereNull('revoked_at')
            ->when($q !== '', fn ($query) => $query->whereHas('user', fn ($u) => $u->where('name', 'like', '%'.$q.'%')))
            ->orderByDesc('granted_at')
            ->paginate(25)
            ->withQueryString();

        $revokedGrants = UserAward::query()
            ->with(['user.group', 'revokedBy'])
            ->where('award_id', $award->id)
            ->whereNotNull('revoked_at')
            ->orderByDesc('revoked_at')
            ->limit(30)
            ->get();

        $candidateUsers = $memberSearch !== ''
            ? User::query()
                ->where('name', 'like', '%'.$memberSearch.'%')
                ->orderBy('name')
                ->limit(15)
                ->get()
            : User::query()->orderBy('name')->limit(25)->get();

        return view('acp.awards.recipients', compact(
            'award',
            'activeGrants',
            'revokedGrants',
            'candidateUsers',
            'q',
            'memberSearch'
        ));
    }

    public function grantManual(Request $request, Award $award): RedirectResponse
    {
        $actor = Auth::user();
        if ($actor === null || (! $actor->canAccessAcp() && ! $actor->canModerate())) {
            abort(403);
        }

        if (! $award->isManualAllowed()) {
            return back()->withErrors(['user_id' => 'Diese Auszeichnung ist auf rein automatische Vergabe eingestellt.']);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $targetUser = User::query()->findOrFail($validated['user_id']);
        $this->awardService->grantManual($award, $targetUser, $actor, $validated['reason'] ?? null, true);

        AuditLog::record('admin', 'award.grant', 'Auszeichnung „'.$award->name.'“ manuell an '.$targetUser->name.' vergeben.', $award);

        return back()->with('status', 'Auszeichnung „'.$award->name.'“ wurde an '.$targetUser->name.' vergeben.');
    }

    public function revokeManual(Request $request, Award $award, User $user): RedirectResponse
    {
        $actor = Auth::user();
        if ($actor === null || (! $actor->canAccessAcp() && ! $actor->canModerate())) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $revoked = $this->awardService->revokeManual($award, $user, $actor, $validated['reason'] ?? null);

        if ($revoked) {
            AuditLog::record('admin', 'award.revoke', 'Auszeichnung „'.$award->name.'“ bei '.$user->name.' entzogen.', $award);

            return back()->with('status', 'Auszeichnung wurde '.$user->name.' entzogen und für automatische Wiedervergabe gesperrt.');
        }

        return back()->withErrors(['revoke' => 'Für dieses Mitglied besteht keine aktive Vergabe dieser Auszeichnung.']);
    }

    public function unblockAutoGrant(Award $award, User $user): RedirectResponse
    {
        $actor = Auth::user();
        if ($actor === null || (! $actor->canAccessAcp() && ! $actor->canModerate())) {
            abort(403);
        }

        $this->awardService->unblockAutoGrant($award, $user);

        AuditLog::record('admin', 'award.unblock', 'Sperre für „'.$award->name.'“ bei '.$user->name.' aufgehoben.', $award);

        return back()->with('status', 'Automatische Wiedervergabe für '.$user->name.' wurde wieder freigegeben.');
    }

    public function recalculate(): RedirectResponse
    {
        if (! AwardService::isEnabled()) {
            return back()->withErrors(['recalculate' => 'Das Auszeichnungsmodul ist derzeit deaktiviert.']);
        }

        $granted = $this->awardService->recalculateAll(false);

        AuditLog::record('admin', 'award.recalculate', 'Auszeichnungen nachberechnet ('.$granted.' neue Vergaben).');

        return back()->with('status', 'Nachberechnung abgeschlossen: '.$granted.' neue '.($granted === 1 ? 'Vergabe' : 'Vergaben').' erstellt (ohne Einzelbenachrichtigungen).');
    }

    private function renderFormView(Award $award, bool $isEdit): View
    {
        $engine = $this->awardService->engine();
        $catalog = $engine->catalog();
        $iconCatalog = \App\Support\BoardIcons::catalog();
        $colorPresets = \App\Support\BoardIcons::colorPresets();
        $boards = Board::query()
            ->where('is_category', false)
            ->where('is_hidden', false)
            ->whereNull('external_url')
            ->orderBy('title')
            ->get(['id', 'title']);
        $ruleSummary = $award->isAutomatic() ? $engine->describeRules($award->rules) : 'Ausschließlich manuelle Vergabe';
        $missingDeps = $award->isAutomatic() ? $engine->missingDependencies($award->rules) : [];

        return view('acp.awards.form', compact(
            'award',
            'isEdit',
            'catalog',
            'iconCatalog',
            'colorPresets',
            'boards',
            'ruleSummary',
            'missingDeps'
        ));
    }

    /**
     * @return array<string, mixed>|RedirectResponse
     */
    private function validateAwardPayload(Request $request): array|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'icon' => ['required', 'string', 'max:48'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'status' => ['required', 'in:active,paused'],
            'grant_mode' => ['required', 'in:automatic,manual,both'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'rules_json' => ['nullable', 'string', 'max:16000'],
        ]);

        if (! array_key_exists($validated['icon'], \App\Support\BoardIcons::catalog())) {
            return back()->withInput()->withErrors(['icon' => 'Unbekanntes Icon ausgewählt.']);
        }

        $rules = null;
        if (in_array($validated['grant_mode'], ['automatic', 'both'], true)) {
            $decoded = json_decode((string) ($validated['rules_json'] ?? ''), true);
            $check = $this->awardService->engine()->validateRules(is_array($decoded) ? $decoded : null);
            if (! $check['valid']) {
                return back()->withInput()->withErrors(['rules_json' => $check['error']]);
            }
            $rules = $check['rules'];
        }

        return [
            'name' => trim($validated['name']),
            'description' => trim($validated['description']),
            'icon' => $validated['icon'],
            'color' => strtolower($validated['color']),
            'status' => $validated['status'],
            'grant_mode' => $validated['grant_mode'],
            'rules' => $rules,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }
}
