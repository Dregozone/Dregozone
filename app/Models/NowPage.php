<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single row holding page-level details of /now, such as when it was last updated.
 */
class NowPage extends Model
{
    protected $fillable = ['last_updated_at'];

    protected $casts = [
        'last_updated_at' => 'datetime',
    ];

    public static function current(): self
    {
        return self::query()->firstOrCreate([]);
    }
}
