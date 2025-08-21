<?php

namespace App\Domain\Users\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistEntryModel extends Model
{
    protected $table = 'waitlist_entries';

    protected $fillable = [
        'email',
        'source',
        'ip',
        'user_agent',
    ];
}
