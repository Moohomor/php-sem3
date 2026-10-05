<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['slug', 'name'])]
class Role extends Model
{
    /**
     * ЛР7: обратная сторона relations многие-ко-многим.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
