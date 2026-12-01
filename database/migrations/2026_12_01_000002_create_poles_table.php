<?php

use App\Models\Pole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les pôles passent de config/eden.php à la base de données (gérés au back-office).
 * Les pôles par défaut sont recopiés ici, avec leur état de publication actuel.
 */
return new class extends Migration
{
    private const OFFER_ICONS = [
        'web' => ['layout', 'cart', 'briefcase', 'device', 'search', 'wrench'],
        'formations' => ['book', 'chart', 'code', 'layout', 'database', 'users'],
        'dashboards' => ['chart', 'cube', 'banknotes', 'users', 'briefcase', 'academic'],
    ];

    private const OFFERS_TITLES = [
        'web' => 'Des solutions web pour chaque besoin',
        'formations' => 'Nos modules de formation',
        'dashboards' => 'Ce que votre tableau de bord peut suivre',
    ];

    public function up(): void
    {
        Schema::create('poles', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();      // identifiant interne stable (demandes, FAQ…)
            $table->string('slug', 120)->unique();    // adresse de la page
            $table->string('name');
            $table->string('short', 60);
            $table->string('icon', 30)->default('sparkles');
            $table->string('color', 10)->default('blue');
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->string('illustration', 30)->nullable();
            $table->string('excerpt', 300);
            $table->string('headline');
            $table->text('tagline');
            $table->string('offers_title')->nullable();
            $table->json('offers')->nullable();
            $table->json('process')->nullable();
            $table->string('form_title')->nullable();
            $table->string('cta_label', 60)->nullable();
            $table->json('form')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        $published = [];
        $row = DB::table('settings')->where('key', 'poles_published')->value('value');
        if ($row) {
            $published = json_decode($row, true) ?: [];
        }

        $position = 0;
        foreach (config('eden.default_poles', []) as $key => $p) {
            $offers = [];
            foreach ($p['offers'] ?? [] as $i => $offer) {
                $offers[] = $offer + ['icon' => self::OFFER_ICONS[$key][$i] ?? 'check'];
            }

            DB::table('poles')->insert([
                'key' => $key,
                'slug' => $p['slug'],
                'name' => $p['name'],
                'short' => $p['short'],
                'icon' => $p['icon'],
                'color' => $p['color'] ?? 'blue',
                'image' => $p['image'] ?? null,
                'image_alt' => $p['image_alt'] ?? null,
                'illustration' => $key,
                'excerpt' => $p['excerpt'],
                'headline' => $p['headline'],
                'tagline' => $p['tagline'],
                'offers_title' => self::OFFERS_TITLES[$key] ?? 'Nos services',
                'offers' => json_encode($offers, JSON_UNESCAPED_UNICODE),
                'process' => json_encode($p['process'] ?? [], JSON_UNESCAPED_UNICODE),
                'form_title' => $p['form_title'] ?? null,
                'cta_label' => $key === 'formations' ? 'Je veux me former' : 'Demander un devis gratuit',
                'form' => json_encode(array_map(
                    fn ($f) => isset($f['options']) ? ['options' => Pole::optionsList($f['options'])] + $f : $f,
                    $p['form'] ?? []
                ), JSON_UNESCAPED_UNICODE),
                'meta_title' => $p['meta_title'] ?? null,
                'meta_description' => $p['meta_description'] ?? null,
                'is_published' => (bool) ($published[$key] ?? true),
                'position' => $position++,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('settings')->where('key', 'poles_published')->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('poles');
    }
};
