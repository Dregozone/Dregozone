<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One entry in a section of the /now page. Its fields depend on the section (see NowContent).
 */
class NowItem extends Model
{
    protected $fillable = ['section', 'position', 'data'];

    protected $casts = [
        'data' => 'array',
        'position' => 'integer',
    ];
}
