<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRouteGroupMapperTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('route_group_mapper', function (Blueprint $table) {
            $table->unsignedInteger('group_id');
            $table->unsignedInteger('route_id')->index('route_id');
            $table->unsignedInteger('sequence')->nullable()->index('sequenze');
            
            $table->primary(['group_id', 'route_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('route_group_mapper');
    }
}
