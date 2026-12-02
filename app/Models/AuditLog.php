<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne du journal d'activité. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'created' => ['Création', 'bg-green-50 text-green-700', 'sparkles'],
        'updated' => ['Modification', 'bg-brand-50 text-brand-700', 'pencil'],
        'deleted' => ['Suppression', 'bg-red-50 text-red-700', 'x'],
        'login' => ['Connexion', 'bg-slate-100 text-slate-700', 'device'],
        'logout' => ['Déconnexion', 'bg-slate-100 text-slate-500', 'device'],
        'login_failed' => ['Connexion refusée', 'bg-amber-50 text-amber-800', 'shield'],
        'invited' => ['Invitation', 'bg-violet-50 text-violet-700', 'mail'],
        'password' => ['Mot de passe', 'bg-cyan-50 text-cyan-700', 'shield'],
    ];

    protected $fillable = ['user_id', 'user_name', 'action', 'module', 'subject_type', 'subject_id', 'subject_label', 'changes', 'ip', 'user_agent', 'created_at'];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionMeta(): array
    {
        return self::ACTIONS[$this->action] ?? [ucfirst($this->action), 'bg-slate-100 text-slate-700', 'clock'];
    }
}
