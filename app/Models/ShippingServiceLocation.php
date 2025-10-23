<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingServiceLocation extends Model
{
    protected $fillable = ['shipping_service_id', 'location_name', 'shipping_service_option', 'charge_type', 'one_item', 'additional_item'];
}
