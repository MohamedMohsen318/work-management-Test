<?php

namespace App\Models;

use App\Traits\HasCommentRelationsTrait;
use App\Traits\IsImmutableTrait;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasCommentRelationsTrait;
    use IsImmutableTrait;

    public const UPDATED_AT = null;

    protected $fillable = [
        'author_id',
        'author_name',
        'body',
    ];
}
