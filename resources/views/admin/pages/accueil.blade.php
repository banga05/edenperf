@php $v = $values; @endphp
<x-layouts.admin :title="$def['title']">
    <x-slot:header><x-admin.page-header :def="$def" /></x-slot:header>

    <nav class="sticky top-16 z-20 -mx-4 mb-6 flex gap-2 overflow-x-auto bg-slate-100/90 px-4 py-2 backdrop-blur lg:top-16 lg:mx-0 lg:rounded-2xl lg:border lg:border-slate-200 lg:bg-white/90 lg:px-2">
        @foreach (['bandeau' => 'Bandeau', 'pourqui' => 'Pour qui ?', 'poles' => 'Pôles', 'pourquoi' => 'Pourquoi nous', 'methode' => 'Méthode', 'autres' => 'Témoignages & FAQ', 'appel' => 'Appel final'] as $a => $l)
            <a href="#{{ $a }}" class="shrink-0 rounded-full bg-white px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 hover:text-brand-700">{{ $l }}</a>
        @endforeach
    </nav>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.pages.update', $page) }}" class="max-w-4xl space-y-6" data-once>
        @csrf
        @method('PUT')

        <section id="bandeau" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Bandeau d'ouverture</h2>
            <x-admin.text name="hero_badge" label="Petite étiquette au-dessus du titre" :value="$v['hero_badge'] ?? ''" :max="120" />
            <div class="grid gap-5 sm:grid-cols-[1fr_14rem]">
                <x-admin.text name="hero_title" label="Grand titre" :value="$v['hero_title'] ?? ''" required />
                <x-admin.text name="hero_highlight" label="Mot en orange" help="tel qu'écrit dans le titre" :value="$v['hero_highlight'] ?? ''" :max="60" />
            </div>
            <x-admin.text name="hero_lead" label="Texte d'introduction" :value="$v['hero_lead'] ?? ''" :max="600" :rows="3" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.text name="hero_cta" label="Bouton principal (vers le devis)" :value="$v['hero_cta'] ?? ''" :max="60" required />
                <x-admin.text name="hero_cta2" label="Bouton secondaire (vers les réalisations)" help="vide = masqué" :value="$v['hero_cta2'] ?? ''" :max="60" />
                <x-admin.text name="clients_title" label="Titre à côté des logos clients" :value="$v['clients_title'] ?? ''" :max="80" />
                <x-admin.text name="clients_text" label="Texte sous ce titre" :value="$v['clients_text'] ?? ''" :max="120" />
            </div>
            <div>
                <span class="field-label">Points rassurants <span class="font-normal text-slate-500">(petites coches, 4 maximum)</span></span>
                <x-admin.repeater name="hero_points" :items="old('hero_points', $v['hero_points'] ?? [])" view="admin.partials.item-line" add-label="Ajouter un point" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.image-field name="hero_image_file" :current="\App\Support\Media::url($v['hero_image'] ?? null)" label="Grande photo" aspect="aspect-[4/3]" help="Paysage, 5 Mo max. Des personnes au travail, si possible votre équipe." />
                <x-admin.image-field name="hero_image_2_file" :current="\App\Support\Media::url($v['hero_image_2'] ?? null)" remove="remove_hero_image_2" label="Petite photo (facultatif)" aspect="aspect-[4/3]" help="Affichée en surimpression, sur ordinateur." />
            </div>
            <p class="text-sm text-slate-500">Les logos clients se gèrent dans <a href="{{ route('admin.pages.edit', 'clients') }}" class="font-semibold text-brand-700">Pages du site → Logos clients</a>, les chiffres clés dans <a href="{{ route('admin.settings.edit') }}" class="font-semibold text-brand-700">Paramètres</a>.</p>
        </section>

        <section id="pourqui" class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">« Pour qui ? »</h2>
                <p class="mt-1 text-sm text-slate-500">Des cartes avec photo, une par type de client. Cliquez sur une photo pour la changer.</p>
            </div>
            <x-admin.text name="audience_eyebrow" label="Sur-titre" :value="$v['audience_eyebrow'] ?? ''" :max="60" />
            <x-admin.text name="audience_title" label="Titre" help="vide = section masquée" :value="$v['audience_title'] ?? ''" />
            <x-admin.text name="audience_lead" label="Texte" :value="$v['audience_lead'] ?? ''" :max="600" :rows="2" />
            <x-admin.repeater name="audience_items" :items="old('audience_items', $v['audience_items'] ?? [])" view="admin.partials.item-audience" add-label="Ajouter une carte" />
        </section>

        <section id="poles" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Section des pôles</h2>
            <x-admin.text name="services_eyebrow" label="Sur-titre" :value="$v['services_eyebrow'] ?? ''" :max="60" />
            <div class="grid gap-5 sm:grid-cols-[1fr_14rem]">
                <x-admin.text name="services_title" label="Titre" :value="$v['services_title'] ?? ''" required />
                <x-admin.text name="services_highlight" label="Mot en bleu" :value="$v['services_highlight'] ?? ''" :max="60" />
            </div>
            <x-admin.text name="services_lead" label="Texte" :value="$v['services_lead'] ?? ''" :max="600" :rows="2" />
            <p class="text-sm text-slate-500">Les cartes elles-mêmes viennent de <a href="{{ route('admin.poles.index') }}" class="font-semibold text-brand-700">Pôles</a>.</p>
        </section>

        <section id="pourquoi" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">« Pourquoi nous »</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.text name="why_eyebrow" label="Sur-titre" :value="$v['why_eyebrow'] ?? ''" :max="60" />
                <x-admin.text name="why_badge" label="Étiquette sur la photo" help="vide = masquée" :value="$v['why_badge'] ?? ''" :max="60" />
            </div>
            <x-admin.text name="why_title" label="Titre" :value="$v['why_title'] ?? ''" required />
            <x-admin.text name="why_lead" label="Texte" :value="$v['why_lead'] ?? ''" :max="800" :rows="3" />
            <div>
                <span class="field-label">Photo</span>
                <img id="why-preview" src="{{ \App\Support\Media::url($v['why_image'] ?? null) }}" alt="" @if (empty($v['why_image'])) hidden @endif class="mb-3 aspect-[4/3] w-full max-w-sm rounded-xl border border-slate-200 object-cover">
                <input type="file" name="why_image_file" accept="image/jpeg,image/png,image/webp" data-preview="why-preview" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-700">
            </div>
            <div>
                <span class="field-label">Points forts</span>
                <x-admin.repeater name="why_items" :items="old('why_items', $v['why_items'] ?? [])" view="admin.partials.item-card" add-label="Ajouter un point fort" />
            </div>
        </section>

        <section id="methode" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Notre méthode</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.text name="method_eyebrow" label="Sur-titre" :value="$v['method_eyebrow'] ?? ''" :max="60" />
                <x-admin.text name="method_title" label="Titre" :value="$v['method_title'] ?? ''" required />
            </div>
            <x-admin.text name="method_lead" label="Texte" :value="$v['method_lead'] ?? ''" :max="600" :rows="2" />
            <div>
                <span class="field-label">Étapes</span>
                <x-admin.repeater name="method_steps" :items="old('method_steps', $v['method_steps'] ?? [])" view="admin.partials.item-card" add-label="Ajouter une étape" />
            </div>
        </section>

        <section id="autres" class="card space-y-5 p-5 sm:p-7">
            <h2 class="text-lg font-semibold">Témoignages et FAQ</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.text name="testimonials_eyebrow" label="Témoignages : sur-titre" :value="$v['testimonials_eyebrow'] ?? ''" :max="60" />
                <x-admin.text name="testimonials_title" label="Témoignages : titre" :value="$v['testimonials_title'] ?? ''" required />
            </div>
            <x-admin.text name="testimonials_lead" label="Témoignages : texte" :value="$v['testimonials_lead'] ?? ''" :max="600" :rows="2" />
            <x-admin.text name="faq_title" label="FAQ : titre" :value="$v['faq_title'] ?? ''" required />
            <x-admin.text name="faq_lead" label="FAQ : texte" :value="$v['faq_lead'] ?? ''" :max="600" :rows="2" />
        </section>

        <section id="appel" class="card space-y-5 p-5 sm:p-7">
            <div>
                <h2 class="text-lg font-semibold">Appel final</h2>
                <p class="mt-1 text-sm text-slate-500">Le bandeau bleu « Demander un devis » affiché en bas de la plupart des pages.</p>
            </div>
            <x-admin.text name="cta_title" label="Titre" :value="$v['cta_title'] ?? ''" required />
            <x-admin.text name="cta_text" label="Texte" :value="$v['cta_text'] ?? ''" :max="600" :rows="2" />
        </section>

        <div class="sticky bottom-4 z-10">
            <button type="submit" class="btn-primary w-full !py-4 shadow-2xl sm:w-auto sm:!px-10">Enregistrer la page d'accueil</button>
        </div>
    </form>
</x-layouts.admin>
