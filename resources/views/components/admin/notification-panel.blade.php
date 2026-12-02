{{-- Panneau des notifications (ouvert par les cloches [data-notif-bell]) + alertes éphémères --}}
<div data-notif-overlay hidden class="fixed inset-0 z-[55]"></div>
<div data-notif-panel hidden data-feed="{{ route('admin.notifications.feed') }}" data-read-all="{{ route('admin.notifications.read-all') }}"
     class="fixed inset-x-3 top-[4.5rem] z-[60] flex max-h-[calc(100dvh-6rem)] flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl lg:inset-x-auto lg:top-4 lg:left-[18.75rem] lg:w-[26rem]"
     role="dialog" aria-label="Notifications">
    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
        <p class="flex items-center gap-2 font-display text-lg font-semibold text-ink">Notifications <span data-notif-count-label class="rounded-full bg-accent-500 px-2 py-0.5 font-sans text-xs font-semibold text-white" hidden></span></p>
        <button type="button" data-notif-read-all class="text-xs font-semibold text-brand-700 hover:underline">Tout marquer comme lu</button>
    </div>
    <div data-notif-list class="flex-1 divide-y divide-slate-100 overflow-y-auto">
        <p class="px-5 py-10 text-center text-sm text-slate-400">Chargement…</p>
    </div>
    <div class="grid grid-cols-2 border-t border-slate-100 text-center text-sm font-semibold">
        <a href="{{ route('admin.notifications.index') }}" class="border-r border-slate-100 px-3 py-3 text-brand-700 hover:bg-slate-50">Voir tout</a>
        <a href="{{ route('admin.notifications.index') }}#reglages" class="px-3 py-3 text-slate-600 hover:bg-slate-50">Réglages</a>
    </div>
</div>
<div data-notif-toasts class="pointer-events-none fixed right-4 bottom-4 z-[70] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-3"></div>
{{-- Icônes utilisées par le script de la cloche --}}
@foreach (collect(\App\Support\Notifier::TYPES)->pluck(3)->push('bell')->unique() as $iconName)
    <template data-notif-icon="{{ $iconName }}"><x-icon :name="$iconName" class="size-5" /></template>
@endforeach
