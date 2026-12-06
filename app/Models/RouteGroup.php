<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string|null $desc
 * @property int|null $route_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Route|null $routes
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup query()
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereDesc($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereRouteId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|RouteGroup whereUpdatedAt($value)
 * @mixin \Eloquent
 */
class RouteGroup extends Model
{
    use HasFactory;

    protected $table = 'route_groups';
    protected $guarded = ['id'];
    public $timestamps = true;

	public function km(): Attribute {
		return Attribute::make(get: fn() => $this->routes()->sum('km'));
	}

	public function nm(): Attribute {
		return Attribute::make(get: fn() => $this->routes()->sum('nm'));
	}

	public function routes() {
		return $this->belongsToMany(
				Route::class,
				'route_group_mapper',
				'route_id',
				'group_id'
			)
			->orderByPivot('sequence')
			->withPivot(['sequence']);
	}

	public function user() {
		return $this->belongsTo(User::class, 'user_id', 'id');
	}
}
