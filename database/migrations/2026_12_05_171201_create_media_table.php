<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMediaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('media', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->nullable();
            $table->unsignedInteger('track_id')->nullable()->index('track_id');
            $table->enum('type', ['image', 'video'])->default('image')->index('type');
            $table->string('name', 100);
            $table->string('filename', 100);
            $table->unsignedDecimal('lat', 10, 6);
            $table->unsignedDecimal('lng', 10, 6);
            $table->point('pos')->virtualAs("(st_geometryfromtext(concat('POINT(',`lng`,' ',`lat`,')'),4326))");
            $table->timestamp('created')->nullable();
            $table->unsignedTinyInteger('active')->default(1);
            $table->timestamps();
            
            $table->index(['lat', 'lng'], 'lat');
//            $table->index(['pos`(25'], 'pos');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('media');
    }
}
