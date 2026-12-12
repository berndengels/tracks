<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTrackPointsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('track_points', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('track_id')->index('track_id');
			$table->unsignedInteger('sequence')->index('sequence');
            $table->unsignedDecimal('lat', 10, 6);
            $table->unsignedDecimal('lng', 10, 6);
            $table->dateTime('datetime')->nullable()->index('datetime');
            $table->unsignedDecimal('speed', 10, 1)->nullable();
			$table->point('pos')->virtualAs("(st_geometryfromtext(concat('POINT(',`lng`,' ',`lat`,')'),4326))");
            $table->unsignedBigInteger('stamp')->nullable()->index('stamp');
            
            $table->index(['lat', 'lng'], 'lat');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('track_points');
    }
}
