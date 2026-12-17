@props(['items'])
{{-- Petits chiffres en tête de liste : [[valeur, libellé, icône, ton]] — ton : brand | accent | green | slate --}}
<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ($items as [$value, $label, $icon, $tone])
        @php $long = mb_strlen((string) $value) > 8; // montants : sur téléphone, on retire l'icône pour laisser la place au chiffre @endphp
        <div class="card flex min-w-0 items-center gap-3 p-3.5 sm:p-4">
            <span @class(['flex size-9 shrink-0 items-center justify-center rounded-xl sm:size-10', 'max-sm:hidden' => $long,
                'bg-brand-50 text-brand-700' => $tone === 'brand', 'bg-accent-50 text-accent-600' => $tone === 'accent',
                'bg-green-50 text-green-700' => $tone === 'green', 'bg-slate-100 text-slate-500' => $tone === 'slate'])><x-icon :name="$icon" class="size-5" /></span>
            <span class="min-w-0">
                <span @class(['block font-display leading-tight font-semibold whitespace-nowrap text-ink', 'text-lg sm:text-xl' => $long, 'text-xl' => ! $long])>{{ $value }}</span>
                <span class="mt-0.5 block text-xs leading-tight text-slate-500">{{ $label }}</span>
            </span>
        </div>
    @endforeach
</div>
