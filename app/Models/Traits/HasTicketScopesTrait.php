<?php

namespace App\Models\Traits;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait HasTicketScopesTrait
{
    private const LIKE_ESCAPE = '!';

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->mayUseTickets()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->canSeeAllTickets()) {
            return $query;
        }

        return $query->where('assignee_id', $user->id);
    }

    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopePriority(Builder $query, string $priority): Builder
    {
        return $query->where('priority', $priority);
    }

    public function scopeAssignee(Builder $query, int $assigneeId): Builder
    {
        return $query->where('assignee_id', $assigneeId);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $term = trim($term);

        if (str_starts_with($term, '#') && strlen($term) > 1) {
            $term = substr($term, 1);
        }

        $pattern = '%'.$this->escapeLike($term).'%';
        $like = sprintf("title LIKE ? ESCAPE '%s'", self::LIKE_ESCAPE);

        if (ctype_digit($term)) {
            return $query->where(function (Builder $query) use ($term, $like, $pattern) {
                $query->where('number', (int) $term)->orWhereRaw($like, [$pattern]);
            });
        }

        return $query->whereRaw($like, [$pattern]);
    }

    private function escapeLike(string $term): string
    {
        return str_replace(
            [self::LIKE_ESCAPE, '%', '_'],
            [self::LIKE_ESCAPE.self::LIKE_ESCAPE, self::LIKE_ESCAPE.'%', self::LIKE_ESCAPE.'_'],
            $term,
        );
    }
}
