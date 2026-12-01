@php $v = $values; @endphp
<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>
    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="card max-w-3xl space-y-5 p-5 sm:p-7" data-once>
        @csrf
        @method('PUT')
        <x-admin.text name="title" label="Titre" :value="$v['title'] ?? ''" required />
        <x-admin.text name="lead" label="Introduction" :value="$v['lead'] ?? ''" :max="600" :rows="2" />
        <x-admin.text name="form_title" label="Titre du formulaire" :value="$v['form_title'] ?? ''" :max="120" required />
        <div>
            <span class="field-label">Photo de l'en-tête <span class="font-normal text-slate-500">(ordinateur uniquement)</span></span>
            <img id="contact-preview" src="{{ \App\Support\Media::url($v['image'] ?? null) }}" alt="" @if (empty($v['image'])) hidden @endif class="mb-3 aspect-[4/3] w-full max-w-sm rounded-xl border border-slate-200 object-cover">
            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" data-preview="contact-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
            @if (! empty($v['image']))<label class="mt-2 flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remove_image" value="1" class="size-4 accent-red-600"> Retirer la photo</label>@endif
        </div>
        <p class="text-sm text-slate-500">Téléphone, e-mail, adresse et horaires se modifient dans <a href="{{ route('admin.settings.edit') }}" class="font-semibold text-brand-700">Paramètres</a>.</p>
        <button type="submit" class="btn-primary !py-3.5 sm:!px-8">Enregistrer</button>
    </form>
</x-layouts.admin>
