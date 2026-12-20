<?php

namespace App\Traits;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasCommentsTrait
{
    public const COMMENTS_PER_PAGE = 15;

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'subject');
    }

    public function commentPages(): int
    {
        return max(1, (int) ceil($this->comments()->count() / self::COMMENTS_PER_PAGE));
    }
}
