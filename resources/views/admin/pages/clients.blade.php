<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="card max-w-3xl space-y-5 p-5 sm:p-7" data-once>
        @csrf
        @method('PUT')
        <p class="text-sm text-slate-500">Logos affichés dans le bandeau de l'accueil (5 au maximum à l'écran). Image carrée de préférence, 2 Mo maximum.</p>
        <x-admin.repeater name="clients" :items="$values" view="admin.partials.item-client" add-label="Ajouter un client" />
        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
