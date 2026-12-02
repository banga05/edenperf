<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Permission du back-office (catalogue : App\Support\PermissionCatalog). */
class Permission extends Model
{
    use Auditable;

    protected $fillable = ['name', 'description'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }

    public function auditLabel(): string
    {
        return $this->name;
    }
}
