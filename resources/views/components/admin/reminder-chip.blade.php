@props(['record'])
@if ($state = $record->reminderState())
    <span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap',
        'bg-red-50 text-red-700' => $state === 'late', 'bg-amber-50 text-amber-800' => $state === 'today', 'bg-brand-50 text-brand-800' => $state === 'soon']) }}
          title="{{ $record->remind_note }}"><x-icon name="bell" class="size-3" /> {{ $record->reminderLabel() }}</span>
@endif
