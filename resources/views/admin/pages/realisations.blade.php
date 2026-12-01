<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>
    <form method="POST" action="{{ route('admin.pages.update', $page) }}" class="card max-w-3xl space-y-5 p-5 sm:p-7" data-once>
        @csrf
        @method('PUT')
        <x-admin.text name="title" label="Titre" :value="$values['title'] ?? ''" required />
        <x-admin.text name="lead" label="Introduction" :value="$values['lead'] ?? ''" :max="600" :rows="3" />
        <p class="text-sm text-slate-500">Les projets eux-mêmes se gèrent dans <a href="{{ route('admin.projects.index') }}" class="font-semibold text-brand-700">Réalisations</a>.</p>
        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
