@props(['record'])
{{-- Relance d'une demande ou d'une inscription : programmée (bandeau) ou à programmer (formulaire). --}}
@php
    $state = $record->reminderState();
    $tone = ['late' => 'border-red-200 bg-red-50 text-red-800', 'today' => 'border-amber-200 bg-amber-50 text-amber-900', 'soon' => 'border-brand-200 bg-brand-50 text-brand-900'][$state] ?? '';
    $iconTone = ['late' => 'bg-red-600', 'today' => 'bg-amber-500', 'soon' => 'bg-brand-700'][$state] ?? '';
    $hasErrors = $errors->hasAny(['remind_at', 'remind_note', 'preset']);
@endphp
<section id="relance" class="scroll-mt-20">
    @if ($state)
        <div class="rounded-3xl border p-5 sm:p-6 {{ $tone }}">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl text-white {{ $iconTone }}"><x-icon name="bell" class="size-5" /></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">Relance {{ $record->reminderLabel() }}</p>
                    <p class="mt-0.5 text-sm opacity-80">{{ $record->remind_note ?: 'Pas de motif précisé.' }}</p>
                    @if ($state === 'late')<p class="mt-1 text-xs font-semibold">Cette relance est en retard.</p>@endif
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <form method="POST" action="{{ $record->followUpRoute('done') }}" data-once>
                    @csrf @method('DELETE')
                    <button type="submit" class="btn bg-green-600 text-white hover:bg-green-700"><x-icon name="check" class="size-4" /> Relance faite</button>
                </form>
                <button type="button" data-toggle-reminder aria-expanded="{{ $hasErrors ? 'true' : 'false' }}" class="btn border border-current/20 bg-white/70 hover:bg-white"><x-icon name="calendar" class="size-4" /> Reporter</button>
                <form method="POST" action="{{ $record->followUpRoute('done') }}" data-once>
                    @csrf @method('DELETE')
                    <input type="hidden" name="annuler" value="1">
                    <button type="submit" class="btn text-current/70 hover:bg-white/60">Annuler la relance</button>
                </form>
            </div>
            {{-- Formulaire « Reporter » (affiché quand on clique) --}}
            <div data-reminder-form @if (! $hasErrors) hidden @endif class="mt-4 rounded-2xl bg-white p-4 text-ink">
                @include('admin.partials.reminder-form', ['record' => $record])
            </div>
        </div>
    @else
        <div class="card p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="icon-tile !size-10 !rounded-xl"><x-icon name="bell" class="size-5" /></span>
                <div>
                    <h2 class="text-lg font-semibold">Programmer une relance</h2>
                    <p class="text-sm text-slate-500">Elle apparaîtra dans « À traiter » le jour venu, et vous recevrez un e-mail.</p>
                </div>
            </div>
            <div class="mt-4">@include('admin.partials.reminder-form', ['record' => $record])</div>
        </div>
    @endif
</section>
