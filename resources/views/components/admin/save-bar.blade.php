@props(['label' => 'Enregistrer', 'back' => null])
{{-- Barre d'enregistrement fixée en bas, avec indicateur « modifications non enregistrées ».
     À placer DANS un <form data-dirty-form>. --}}
<div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom,0px))] shadow-[0_-8px_24px_-12px_rgba(6,17,49,.25)] backdrop-blur sm:px-6 lg:left-72 lg:px-8">
    <div class="mx-auto flex max-w-[1800px] items-center justify-between gap-3">
        <p class="flex min-w-0 items-center gap-2 text-sm text-slate-500" aria-live="polite">
            <span class="size-2 shrink-0 rounded-full bg-slate-300" data-dirty-dot></span>
            <span class="truncate" data-dirty-text>Aucune modification</span>
        </p>
        <div class="flex shrink-0 items-center gap-2">
            @if ($back)<a href="{{ $back }}" class="btn hidden text-slate-600 hover:bg-slate-100 sm:inline-flex">Annuler</a>@endif
            <button type="submit" class="btn-primary !px-6 sm:!px-10">{{ $label }}</button>
        </div>
    </div>
</div>
