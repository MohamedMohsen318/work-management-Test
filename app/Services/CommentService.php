<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;

class CommentService
{
    public function write(Ticket $ticket, User $user, string $body): Comment
    {
        $comment = new Comment([
            'author_id' => $user->id,
            'author_name' => $user->name,
            'body' => $body,
        ]);

        $comment->subject()->associate($ticket);
        $comment->save();

        return $comment;
    }
}
