<?php

namespace App\Models;

use App\Support\Poles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $fillable = ['pole', 'question', 'answer', 'is_published', 'position'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('pole')->orWhereIn('pole', Poles::publishedKeys()))
            ->orderBy('position')->orderBy('id');
    }
}
