<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tujuan extends Model
{
    protected $fillable = ['kode', 'nama'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
