<?php

namespace App\Models;

use App\Traits\Models\UseBooleanIcon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property string $name
 * @property string|null $desc
 * @property \Illuminate\Support\Carbon $start
 * @property \Illuminate\Support\Carbon $end
 * @property string|null $km
 * @property string|null $nm
 * @property bool $active
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Media> $media
 * @property-read int|null $media_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\TrackPoint> $points
 * @property-read int|null $points_count
 * @method static \Illuminate\Database\Eloquent\Builder|Track newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Track newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Track query()
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereDesc($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereEnd($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereKm($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereNm($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereStart($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Track whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class Track extends Model
{
    use HasFactory, UseBooleanIcon;

    protected $table = 'tracks';
    protected $guarded = ['id'];
    public $timestamps = true;
    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
        'active'    => 'bool',
        'km'    => 'decimal:1',
        'nm'    => 'decimal:1',
    ];

	public function countPoints(): Attribute {
		return Attribute::make(get: fn() => $this->points()->count());
	}

	public function group() {
		return $this->belongsTo(TrackGroup::class, 'track_group_id', 'id');
	}

    public function points()
    {
        return $this->hasMany(TrackPoint::class,'track_id', 'id')->orderBy('track_points.datetime');
    }

    public function media()
    {
        return $this->hasMany(Media::class, 'track_id', 'id');
    }

	public function user() {
		return $this->belongsTo(User::class, 'user_id', 'id');
	}
}
