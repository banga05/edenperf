@php $v = $values; @endphp
<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="max-w-3xl space-y-6" data-once>
        @csrf
        @method('PUT')
        <section class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Accueil dans Google</h2>
                <p class="mt-1 text-sm text-slate-500">Titre et description de la page d'accueil dans les résultats de recherche (et par défaut pour les pages qui n'en ont pas).</p>
            </div>
            <x-admin.text name="title" label="Titre" help="60 caractères conseillés" :value="$v['title'] ?? ''" required />
            <x-admin.text name="description" label="Description" help="155 caractères conseillés" :value="$v['description'] ?? ''" :max="300" :rows="3" required />
            <div class="rounded-2xl border border-slate-200 p-4">
                <p class="text-xs text-slate-500">Aperçu dans Google</p>
                <p class="mt-1 truncate text-lg text-[#1a0dab]">{{ $v['title'] ?? '' }}</p>
                <p class="text-sm text-[#006621]">edenperf.com</p>
                <p class="line-clamp-2 text-sm text-slate-600">{{ $v['description'] ?? '' }}</p>
            </div>
        </section>
        <section class="card space-y-4 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Image de partage</h2>
                <p class="mt-1 text-sm text-slate-500">Affichée quand un lien du site est partagé sur WhatsApp, Facebook… Format idéal : 1200 × 630 pixels.</p>
            </div>
            <img id="og-preview" src="{{ \App\Support\Media::url($v['og_image'] ?? null) }}" alt="" class="aspect-[1200/630] w-full max-w-md rounded-xl border border-slate-200 object-cover">
            <input type="file" name="og_image_file" accept="image/jpeg,image/png" data-preview="og-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
        </section>
        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
