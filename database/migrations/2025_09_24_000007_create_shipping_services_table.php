<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateShippingServicesTable extends Migration
{
    public function up()
    {
        Schema::create('shipping_services', function (Blueprint $table) {
            $table->id();
            $table->string('service_name');
            $table->string('shipping_price_type')->nullable();
            $table->string('origin_zip')->nullable();
            $table->string('processing_time')->nullable();
            // No primary location stored here; individual locations are stored
            // in `shipping_service_locations` and related via `shipping_service_id`.
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('shipping_services');
    }
}
