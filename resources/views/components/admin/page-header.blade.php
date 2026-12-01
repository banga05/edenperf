@props(['def'])
<div>
    <a href="{{ route('admin.pages.index') }}" class="text-sm text-slate-500 hover:text-brand-700">← Pages du site</a>
    <h1 class="mt-2 text-2xl font-semibold sm:text-3xl">{{ $def['title'] }}</h1>
</div>
<a href="{{ route($def['url']) }}" target="_blank" class="btn-outline">Voir sur le site <x-icon name="external" class="size-4" /></a>
