<?php

namespace App\Models;

use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_id', 'user_id', 'author', 'content', 'is_moderated'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * ЛР9: приводим 0/1 из SQLite к настоящему boolean, иначе
     * assertFalse($comment->is_moderated) и @if в шаблонах ведут себя
     * по-разному в зависимости от типа значения.
     */
    protected function casts(): array
    {
        return [
            'is_moderated' => 'boolean',
        ];
    }

    public function scopeModerated(Builder $query): Builder
    {
        return $query->where('is_moderated', true);
    }

    public function scopeUnmoderated(Builder $query): Builder
    {
        return $query->where('is_moderated', false);
    }
}
