<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Notifications du back-office (cloche) : liste, lecture, réglages. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $request->query('filtre');
        $group = $request->query('groupe');
        $kinds = $group ? collect(Notifier::TYPES)->filter(fn ($t) => $t[2] === $group)->keys()->all() : null;

        $notifications = $user->notifications()
            ->when($filter === 'non-lues', fn ($q) => $q->whereNull('read_at'))
            ->when($kinds !== null, fn ($q) => $q->where(fn ($w) => collect($kinds)->each(fn ($k) => $w->orWhere('data', 'like', '%"kind":"'.$k.'"%'))))
            ->paginate(30)->withQueryString();

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'filter' => $filter,
            'group' => $group,
            'unread' => $user->unreadNotifications()->count(),
            'total' => $user->notifications()->count(),
            'groups' => collect(Notifier::typesFor($user))->keys(),
            'types' => Notifier::typesFor($user),
            'disabled' => $user->notification_prefs ?? [],
        ]);
    }

    /** Petit flux pour la cloche (mise à jour automatique). */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->take(8)->get()->map(fn (DatabaseNotification $n) => self::present($n))->values(),
        ]);
    }

    /** Ouvre la notification : la marque comme lue puis va vers l'élément concerné. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->to($notification->data['url'] ?? route('admin.notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return back()->with('success', 'Notification supprimée.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $count = $request->user()->readNotifications()->delete();

        return back()->with('success', $count.' notification(s) lue(s) supprimée(s).');
    }

    public function preferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        $allowed = collect(Notifier::TYPES)->filter(fn ($t) => $user->hasPermission($t[5]))->keys()->all();
        $data = $request->validate(['enabled' => ['nullable', 'array'], 'enabled.*' => [Rule::in($allowed)]]);

        // On enregistre les types désactivés : un nouveau type sera donc activé par défaut
        $user->update(['notification_prefs' => array_values(array_diff($allowed, $data['enabled'] ?? []))]);

        return back()->with('success', 'Réglages des notifications enregistrés.');
    }

    /** Données d'affichage d'une notification (cloche, page). */
    public static function present(DatabaseNotification $n): array
    {
        [$label, , $group, $icon, $tone] = Notifier::meta($n->data['kind'] ?? '');

        return [
            'id' => $n->id,
            'title' => $n->data['title'] ?? $label,
            'body' => $n->data['body'] ?? null,
            'label' => $label,
            'group' => $group,
            'icon' => $icon,
            'tone' => Notifier::TONES[$tone] ?? Notifier::TONES['slate'],
            'unread' => $n->read_at === null,
            'ago' => $n->created_at->diffForHumans(),
            'at' => $n->created_at->timezone('Africa/Dakar')->format('d/m/Y H:i'),
            'url' => route('admin.notifications.open', $n->id),
        ];
    }
}
