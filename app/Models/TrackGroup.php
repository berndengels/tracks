<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackGroup extends Model
{
    use HasFactory;

    protected $table = 'track_groups';
    protected $guarded = ['id'];
    public $timestamps = true;

	public function tracks() {
		return $this->hasMany(Track::class, 'track_group_id','id');
	}

	public function user() {
		return $this->belongsTo(User::class, 'user_id', 'id');
	}
}
