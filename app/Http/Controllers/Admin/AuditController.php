<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Journal d'activité : qui a fait quoi dans le back-office. */
class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.audit.index', [
            'logs' => $this->query($filters)->with('user.role')->paginate(40)->withQueryString(),
            'filters' => $filters,
            'users' => User::orderBy('name')->get(['id', 'name']),
            'modules' => AuditLog::query()->whereNotNull('module')->distinct()->orderBy('module')->pluck('module'),
            'stats' => [
                'today' => AuditLog::where('created_at', '>=', now('Africa/Dakar')->startOfDay()->utc())->count(),
                'week' => AuditLog::where('created_at', '>=', now()->subWeek())->count(),
                'failed' => AuditLog::where('action', 'login_failed')->where('created_at', '>=', now()->subWeek())->count(),
                'people' => AuditLog::where('created_at', '>=', now()->subWeek())->whereNotNull('user_id')->distinct()->count('user_id'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $logs = $this->query($this->filters($request))->limit(5000)->get();

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
            fputcsv($out, ['Date', 'Utilisateur', 'Action', 'Module', 'Élément', 'Changements', 'Adresse IP'], ';');
            foreach ($logs as $log) {
                $changes = collect($log->changes ?? [])
                    ->map(fn ($v, $k) => Audit::fieldLabel($k).' : '.($v[0] ?? '∅').' → '.($v[1] ?? '∅'))->join(' | ');
                fputcsv($out, [
                    $log->created_at->timezone('Africa/Dakar')->format('d/m/Y H:i:s'), $log->user_name, $log->actionMeta()[0],
                    $log->module, $log->subject_label, $changes, $log->ip,
                ], ';');
            }
            fclose($out);
        }, 'journal-activite-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filters(Request $request): array
    {
        $action = (string) $request->query('action');

        return [
            'user' => $request->integer('utilisateur') ?: null,
            'action' => array_key_exists($action, AuditLog::ACTIONS) ? $action : null,
            'module' => $request->query('module') ?: null,
            'from' => $request->date('du')?->startOfDay(),
            'to' => $request->date('au')?->endOfDay(),
            'q' => trim((string) $request->query('q')),
        ];
    }

    private function query(array $f): Builder
    {
        return AuditLog::query()
            ->when($f['user'], fn ($q) => $q->where('user_id', $f['user']))
            ->when($f['action'], fn ($q) => $q->where('action', $f['action']))
            ->when($f['module'], fn ($q) => $q->where('module', $f['module']))
            ->when($f['from'], fn ($q) => $q->where('created_at', '>=', $f['from']))
            ->when($f['to'], fn ($q) => $q->where('created_at', '<=', $f['to']))
            ->when($f['q'] !== '', function ($q) use ($f) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $f['q']).'%';
                $q->where(fn ($w) => $w->where('subject_label', 'like', $like)->orWhere('user_name', 'like', $like));
            })
            ->latest('id');
    }
}
