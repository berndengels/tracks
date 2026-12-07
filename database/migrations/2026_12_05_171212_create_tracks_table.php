<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTracksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('track_group_id')->nullable();
			$table->unsignedInteger('sequence')->nullable();
            $table->string('name', 255)->index('name');
            $table->text('desc')->nullable();
            $table->dateTime('start');
            $table->dateTime('end');
            $table->unsignedDecimal('km', 10, 1)->nullable()->index('km');
            $table->unsignedDecimal('nm', 10, 1)->nullable()->index('nm');
            $table->unsignedTinyInteger('active')->default(1)->index('active');
            $table->timestamps();
            
            $table->index(['start', 'end'], 'start');
            $table->index(['created_at'], 'created_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tracks');
    }
}
