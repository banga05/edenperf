<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Pole;
use App\Models\Project;
use App\Models\Testimonial;
use App\Models\Training;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Interrupteur « En ligne / Masqué » directement depuis les listes du back-office.
 * Adresse : PATCH /admin/visibilite/{type}/{id}
 */
class VisibilityController extends Controller
{
    public const TYPES = [
        'poles' => [Pole::class, 'Pôle', 'poles-gerer'],
        'formations' => [Training::class, 'Formation', 'formations-gerer'],
        'realisations' => [Project::class, 'Réalisation', 'realisations-gerer'],
        'temoignages' => [Testimonial::class, 'Témoignage', 'temoignages-gerer'],
        'faq' => [Faq::class, 'Question', 'faq-gerer'],
    ];

    public function __invoke(string $type, int $id): RedirectResponse
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$class, $label, $permission] = self::TYPES[$type];
        abort_unless(Gate::allows($permission), 403);

        $record = $class::findOrFail($id);
        $record->update(['is_published' => ! $record->is_published]);

        $name = $record->name ?? $record->title ?? $record->question ?? '';

        return back()->with('success', $label.' « '.\Illuminate\Support\Str::limit($name, 60).' » '.($record->is_published ? 'mis(e) en ligne.' : 'masqué(e) du site.'));
    }
}
