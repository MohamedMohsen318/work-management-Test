<?php

namespace App\Models;

use App\Models\Traits\AdvancesTicketNumbersTrait;
use Illuminate\Database\Eloquent\Model;

class TicketCounter extends Model
{
    use AdvancesTicketNumbersTrait;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'next_number',
    ];
}
