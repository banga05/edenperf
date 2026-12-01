<?php

use App\Models\Pole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les choix des questions étaient stockés en objet JSON : MySQL en réordonne les clés.
 * On les convertit en liste ordonnée [{value, label}], en rétablissant l'ordre d'origine
 * de config/eden.php quand la question existe encore.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('poles')->get() as $row) {
            $form = json_decode((string) $row->form, true) ?: [];
            $defaults = collect(config("eden.default_poles.{$row->key}.form", []))->keyBy('name');

            foreach ($form as &$field) {
                if (! isset($field['options']) || array_is_list($field['options'])) {
                    continue;
                }
                $map = $field['options'];
                $ordered = [];
                foreach (array_keys($defaults->get($field['name'])['options'] ?? []) as $value) {
                    if (array_key_exists($value, $map)) {
                        $ordered[$value] = $map[$value];
                    }
                }
                $field['options'] = Pole::optionsList($ordered + $map);
            }
            unset($field);

            DB::table('poles')->where('id', $row->id)->update(['form' => json_encode($form, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        // Rien à faire : la lecture accepte les deux formats.
    }
};
