<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingService extends Model
{
    protected $fillable = ['service_name', 'shipping_price_type', 'origin_zip', 'processing_time', 'status', 'store_id'];

    protected $casts = [
        'status' => 'integer',
    ];

    public function locations()
    {
        return $this->hasMany(ShippingServiceLocation::class);
    }
}
