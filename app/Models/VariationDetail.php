<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VariationDetail extends Model
{
    use HasFactory;

    protected $table = 'variation_details';

    protected $fillable = [
        'variation_id',
        'title',
    ];

    public function variation()
    {
        return $this->belongsTo(Variation::class, 'variation_id');
    }
}
