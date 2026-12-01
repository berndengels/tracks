<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoutePointsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('route_points', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('route_id');
            $table->unsignedInteger('sequence')->nullable();
            $table->string('name', 200)->nullable();
            $table->text('desc')->nullable();
            $table->float('lat');
            $table->float('lng');
            $table->point('pos')->virtualAs("(st_geometryfromtext(concat('POINT(',`lng`,' ',`lat`,')'),4326))");
            
            $table->index(['lat', 'lng'], 'lat');
            $table->index(['route_id', 'sequence', 'id'], 'idx_route_seq');
            $table->foreign('route_id', 'route_points_ibfk_1')->references('id')->on('routes')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('route_points');
    }
}
