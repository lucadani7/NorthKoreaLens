<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property bool $is_automatic
 * @property string $title
 */
class NewsEvent extends Model
{
    protected $fillable = ['title', 'is_automatic'];

    protected function casts(): array
    {
        return ['is_automatic' => 'boolean'];
    }
}
