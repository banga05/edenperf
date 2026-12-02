@props(['type', 'record', 'on' => 'En ligne', 'off' => 'Masqué'])
{{-- Interrupteur « En ligne / Masqué » utilisable directement dans une liste. --}}
@cannot(\App\Http\Controllers\Admin\VisibilityController::TYPES[$type][2])
    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $record->is_published ? 'bg-green-50 text-green-700' : 'bg-slate-100 text-slate-600' }}"><span class="size-1.5 rounded-full {{ $record->is_published ? 'bg-green-500' : 'bg-slate-400' }}"></span>{{ $record->is_published ? $on : $off }}</span>
@else
<form method="POST" action="{{ route('admin.visibility', ['type' => $type, 'id' => $record->id]) }}" {{ $attributes->class(['shrink-0']) }}>
    @csrf
    @method('PATCH')
    <button type="submit" role="switch" aria-checked="{{ $record->is_published ? 'true' : 'false' }}"
            title="{{ $record->is_published ? 'Cliquer pour masquer du site' : 'Cliquer pour mettre en ligne' }}"
            class="group inline-flex items-center gap-2 rounded-full py-1 pr-3 pl-1 text-xs font-semibold transition {{ $record->is_published ? 'bg-green-50 text-green-700 hover:bg-green-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
        <span class="relative h-5 w-9 rounded-full transition {{ $record->is_published ? 'bg-green-600' : 'bg-slate-300' }}">
            <span class="absolute top-0.5 size-4 rounded-full bg-white shadow transition-all {{ $record->is_published ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
        </span>
        {{ $record->is_published ? $on : $off }}
    </button>
</form>
@endcannot
