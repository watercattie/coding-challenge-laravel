<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $fillable = ['name', 'slug'];

    public function vnrs()
    {
        return $this->hasMany(Vnr::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'vnrs');
    }
}
