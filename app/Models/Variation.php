<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Variation extends Model
{
    use HasFactory;

    protected $table = 'variations';

    protected $fillable = [
        'title',
        'user_id'
    ];

    public function details()
    {
        return $this->hasMany(VariationDetail::class, 'variation_id');
    }
}
