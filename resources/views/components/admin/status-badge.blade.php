@props(['status'])
@php
    $styles = [
        'nouveau' => 'bg-accent-100 text-accent-700 ring-accent-200',
        'contacte' => 'bg-brand-50 text-brand-700 ring-brand-200',
        'devis_envoye' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'gagne' => 'bg-green-50 text-green-700 ring-green-200',
        'perdu' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap ring-1 ring-inset', $styles[$status] ?? $styles['perdu']]) }}>
    <span class="size-1.5 rounded-full bg-current"></span>{{ \App\Models\QuoteRequest::STATUSES[$status] ?? $status }}
</span>
