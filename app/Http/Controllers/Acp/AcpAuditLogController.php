<?php

namespace App\Http\Controllers\Acp;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcpAuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('category')->trim()->toString();
        $actorId = $request->integer('actor_id');
        $search = $request->string('q')->trim()->toString();

        $query = AuditLog::query()->with('user')->latest('id');

        if (in_array($category, ['admin', 'moderation'], true)) {
            $query->where('category', $category);
        }
        if ($actorId > 0) {
            $query->where('user_id', $actorId);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('summary', 'like', '%'.$search.'%')
                    ->orWhere('action', 'like', '%'.$search.'%');
            });
        }

        $logs = $query->paginate(30)->withQueryString();
        $actors = User::query()
            ->whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('acp.audit-log', compact('logs', 'actors', 'category', 'actorId', 'search'));
    }
}
