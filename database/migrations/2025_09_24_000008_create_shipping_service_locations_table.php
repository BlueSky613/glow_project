<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateShippingServiceLocationsTable extends Migration
{
    public function up()
    {
        Schema::create('shipping_service_locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('shipping_service_id');
            $table->string('location_name')->nullable();
            $table->string('shipping_service_option')->nullable();
            $table->string('charge_type')->nullable();
            $table->decimal('one_item', 12, 2)->nullable();
            $table->decimal('additional_item', 12, 2)->nullable();
            $table->timestamps();

            $table->foreign('shipping_service_id')
                ->references('id')
                ->on('shipping_services')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('shipping_service_locations');
    }
}
