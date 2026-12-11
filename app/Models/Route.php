<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\DB;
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
	protected $casts = [
		'km'    => 'decimal:1',
		'nm'    => 'decimal:1',
	];

	protected static function booted() {
		static::deleting(fn(self $model) => $model->points()->delete());
	}

	public function countPoints(): Attribute {
		return Attribute::make(get: fn() => $this->points()->count());
	}

	public function points()
    {
        return $this->hasMany(RoutePoint::class,'route_id', 'id');
    }

	public function pointsSorted()
	{
		return $this->points()->orderBy('sequence');
	}

	public function group()
	{
		return $this->belongsToMany(
				RouteGroup::class,
				'route_group_mapper',
				'group_id',
				'route_id'
			)
			->orderByPivot('sequence')
			->withPivot(['sequence']);
	}

	public function recalculateDistance(): void
	{
		DB::update("
            UPDATE `routes` r
            LEFT JOIN (
                SELECT 
                    route_id,
                    SUM(
                        6371 * 2 * ASIN(SQRT(
                            POWER(SIN(RADIANS(lat - prev_lat) / 2), 2) +
                            COS(RADIANS(prev_lat)) * COS(RADIANS(lat)) *
                            POWER(SIN(RADIANS(lng - prev_lng) / 2), 2)
                        ))
                    ) AS total_km
                FROM (
                    SELECT 
                        route_id,
                        lat,
                        lng,
                        LAG(lat) OVER (ORDER BY `sequence` ASC, id ASC) AS prev_lat,
                        LAG(lng) OVER (ORDER BY `sequence` ASC, id ASC) AS prev_lng
                    FROM `route_points`
                    WHERE route_id = :route_id_inner
                ) AS segments
                WHERE prev_lat IS NOT NULL
                GROUP BY route_id
            ) AS calc ON r.id = calc.route_id
            SET 
                r.km = ROUND(COALESCE(calc.total_km, 0), 1),
                r.nm = ROUND(COALESCE(calc.total_km, 0) / 1.852, 1),
                r.updated_at = NOW()
            WHERE r.id = :route_id_outer
        ", [
			'route_id_inner' => $this->id,
			'route_id_outer' => $this->id,
		]);

		$this->refresh(); // Aktualisiert km & nm direkt im geladenen Model-Objekt
	}

	public function user() {
		return $this->belongsTo(User::class, 'user_id', 'id');
	}
}
