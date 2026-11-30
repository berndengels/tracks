<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property string $name
 * @property string|null $desc
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\RoutePoint> $points
 * @property-read int|null $points_count
 * @method static \Illuminate\Database\Eloquent\Builder|Route newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Route newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|Route query()
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereDesc($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereUpdatedAt($value)
 * @property int|null $group_id
 * @property-read \App\Models\RouteGroup|null $group
 * @method static \Illuminate\Database\Eloquent\Builder|Route whereGroupId($value)
 * @mixin \Eloquent
 */
class Route extends Model
{
    use HasFactory;

    protected $table = 'routes';
    protected $guarded = ['id'];
    public $timestamps = true;

    public function points()
    {
        return $this->hasMany(RoutePoint::class,'route_id', 'id');
    }

	public function group()
	{
		return $this->belongsToMany(
			RouteGroup::class,
			'route_group_mapper',
			'group_id',
			'route_id'
		);
	}
}
