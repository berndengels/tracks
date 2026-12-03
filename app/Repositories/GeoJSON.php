<?php

namespace App\Repositories;

use App\Models\Media;
use App\Models\Route;
use App\Models\RouteGroup;
use App\Models\RoutePoint;
use App\Models\Track;
use App\Models\TrackPoint;
use AppEngine\GeoJson\Objects\Feature;
use AppEngine\GeoJson\Objects\MultiPoint;
use AppEngine\GeoJson\Objects\Point as GeoJsonPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use AppEngine\GeoJson\Enums\GeoJsonType;
use AppEngine\GeoJson\Objects\Factory;

class GeoJSON
{
	private static function getRoutePoints(int $routeId, $speed = 5.0, $statTime = null) {
		return collect(DB::select('CALL get_route_calculations(?,?,?)', [$routeId, $speed, $statTime]));
	}

	public static function getRoute(Route $route, $speed = 5.0, $statTime = null)
	{
		$data = [
			'type'  => 'Feature',
			'properties' => [
				'id'    => $route->id,
				'name'  => $route->name,
				'desc'  => $route->desc,
				'points' => self::getRoutePoints($route->id, $speed, $statTime)
					->map(fn (\stdClass $p) => [
						'latlng'    => [
							'lat'   => $p->lat,
							'lng'   => $p->lng,
						],
						'id'  => $p->id,
						'route_id'  => $route->id,
						'name'  => $p->name,
						'desc'  => $p->desc,
						'distance' => $p->leg_nm,
						'distanceTotal' => $p->total_nm,
						'duration' => $p->leg_duration,
						'durationTotal'	=> $p->total_duration,
						'speed'	=> $p->used_speed_kn,
						'eta'	=> $p->eta,
					])
			],
			'geometry' => [
				'type'  => 'LineString',
				'coordinates'   => $route->points()
					->orderBy('id')
					->get()
					->map(fn (RoutePoint $p) => [(float) $p->lng,(float) $p->lat])
			]
		];

		return $data;
	}

    public static function getRouteFeatures($year, int $routeId, $speed = 5.0, $statTime = null)
    {
		$data = Route::select()
			->whereRaw('YEAR(created_at) = ?', [$year])
			->has('points')
			->orderBy('created_at')
			->get()
			->map(fn(Route $t) => [
				'type'  => 'Feature',
				'properties' => [
					'id'    => $t->id,
					'name'  => $t->name,
					'desc'  => $t->desc,
					'points' => self::getRoutePoints($t->id, $speed, $statTime)
						->map(fn (\stdClass $p) => [
							'latlng'    => [
								'lat'   => $p->lat,
								'lng'   => $p->lng,
							],
							'id'  => $p->id,
							'route_id'  => $p->route_id,
							'name'  => $p->name,
							'desc'  => $p->desc,
							'distance' => $p->leg_nm,
							'distanceTotal' => $p->total_nm,
							'duration' => $p->leg_duration,
							'durationTotal'	=> $p->total_duration,
							'speed'	=> $p->used_speed_kn,
							'eta'	=> $p->eta,
						])
				],
				'geometry' => [
					'type'  => 'LineString',
					'coordinates'   => $t->points()
						->orderBy('id')
						->get()
						->map(fn (RoutePoint $p) => [(float) $p->lng,(float) $p->lat])
				]
			]);

		return $data;
    }

	public static function getFeatureCollectionByRoutGroupe(RouteGroup $routeGroup, $speed = 5.0, $statTime = null) {
		$routeGroup->load(['routes']);

		if($routeGroup->has('routes')) {
			/**
			 * @var $route Route
			 */
			$features = $routeGroup->routes->map(fn (Route $route) => [
				'type' => 'Feature',
				'properties' => [
					'id' => $route->id,
					'name' => $route->name,
					'points' => self::getRoutePoints($route->id, $speed, $statTime)
						->map(fn (\stdClass $p) => [
							'latlng'    => ['lat'   => $p->lat, 'lng'   => $p->lng,],
							'id'  => $p->id,
							'route_id'  => $route->id,
							'name'  => $p->name,
							'desc'  => $p->desc,
							'distance' => $p->leg_nm,
							'distanceTotal' => $p->total_nm,
							'duration' => $p->leg_duration,
							'durationTotal'	=> $p->total_duration,
							'speed'	=> $p->used_speed_kn,
							'eta'	=> $p->eta,
						])
				],
				'geometry' => [
					'type' => 'LineString',
					// Wichtig: Reihenfolge [lng, lat] beachten!
					'coordinates' => $route->points->map(fn ($point) => [
						(float) $point->lng,
						(float) $point->lat,
					])->values()->all(),
				],
			]);

			return [
				'type' => 'FeatureCollection',
				'name'  =>  $routeGroup->name,
				'properties' => [
					'group_id' => $routeGroup->id,
					'group_name' => $routeGroup->name,
				],
				'features' => $features,
			];
		}

		return null;
	}

    public static function getlineFeaturesByRoute(Route $route)
    {
        $route->load(['points']);


        return [
            'type'  => 'Feature',
            'properties' => [
                'id'    => $route->id,
                'name'  => $route->name,
                'desc'  => $route->desc,
                'points' => $route->points()
                    ->orderBy('id')
                    ->get()
                    ->map(fn (RoutePoint $p) => [
                        'latlng'    => [
                            'lat'   => $p->lat,
                            'lng'   => $p->lng,
                        ],
                        'id'  => $p->id,
                        'name'  => $p->name,
                        'desc'  => $p->desc,
                        'route_id'  => $p->route_id,
                    ])
            ],
            'geometry' => [
                'type'  => 'LineString',
                'coordinates'   => $route->points()
                    ->orderBy('id')
                    ->get()
                    ->map(fn (RoutePoint $p) => [(float) $p->lng, (float) $p->lat])
            ]
        ];
    }

    public static function getPointFeatures($modulo, $year)
    {
        return TrackPoint::with(['track'])
            ->whereRaw('MOD(`stamp`, ?) = 0', [$modulo])
            ->whereHas('track', fn(Builder $q) => $q->whereActive(true)->whereRaw('YEAR(`start`) = ?', [$year]))
            ->orderBy('datetime')
            ->get()
            ->map(fn (TrackPoint $p, $idx) => [
                'type'  => 'Feature',
                'properties' => [
                    'track' => [
                        'id'    => $p->track->id,
                        'name'  => $p->track->name,
                        'start' => $p->track->start->addHours(2)->format('H:i'),
                        'end' => $p->track->end->addHours(2)->format('H:i'),
                        'km'    => $p->track->km,
                        'nm'    => $p->track->nm,
                    ],
                    'id'        => $p->id,
					'speed'		=> $p->speed,
                    'datetime'  => $p->datetime->addHours(2),
                ],
                'geometry'  => [
                    'type'  => 'Point',
                    'coordinates'  => [(float) $p->lng,(float) $p->lat],
                ],
            ]);
    }

    public static function getMediaFeatures($year)
    {
        return Media::orderBy('created_at')
            ->whereActive(true)
            ->whereRaw('YEAR(created_at) = ?', [$year])
            ->get()
            ->map(fn(Media $m) => [
                'type'  => 'Feature',
                'properties' => [
                    'id'  => $m->id,
                    'name'  => $m->name,
                    'filename' => $m->filename,
                    'type'  => $m->type,
                    'created'   => $m->created,
                ],
                'geometry'  => [
                    'type'  => 'Point',
                    'coordinates'  => [(float) $m->lat, (float) $m->lng],
                ],
            ]);
    }

    public static function getMediaFeaturesFromBound(array $southWest, array $northEast, int $year)
    {
        return Media::orderBy('created_at')
            ->whereActive(true)
            ->whereRaw('YEAR(created_at) = ?', [$year])
            ->whereBetween('lat', [$southWest['lat'], $northEast['lat']])
            ->whereBetween('lng', [$southWest['lng'], $northEast['lng']])
            ->get()
            ->map(fn(Media $m) => [
                'type'  => 'Feature',
                'properties' => [
                    'id'        => $m->id,
                    'name'      => $m->name,
                    'file'      => $m->file,
                    'type'      => $m->type,
                    'created'   => $m->created,
                    'featureType'   => 'media',
                ],
                'geometry'  => [
                    'type'  => 'Point',
                    'coordinates'  => [(float) $m->lat, (float) $m->lng],
                ],
            ]);
    }

    public static function getTrackFeaturesFromBound(array $southWest, array $northEast, int $modulo, int $year)
    {
        return Track::with(['points'])
            ->whereActive(true)
            ->whereRaw('YEAR(`start`) = ?', [$year])
            ->whereHas('points', fn(Builder $q) => $q
                ->whereBetween('lat', [$southWest['lat'], $northEast['lat']])
                ->whereBetween('lng', [$southWest['lng'], $northEast['lng']])
            )
            ->orderBy('start')
            ->get()
            ->map(fn(Track $t) => [
                'type'  => 'Feature',
                'properties' => [
                    'id'    => $t->id,
                    'name'  => $t->name,
                    'start' => $t->start->format('d.m.Y H:i'),
                    'end'   => $t->end->format('d.m.Y H:i'),
                    'km'    => $t->km,
                    'nm'    => $t->nm,
                    'points' => $t->points()
                        ->whereRaw('stamp % ? = 0', [$modulo])
                        ->whereBetween('lat', [$southWest['lat'], $northEast['lat']])
                        ->whereBetween('lng', [$southWest['lng'], $northEast['lng']])
                        ->orderBy('datetime')
                        ->get()
                        ->map(fn (TrackPoint $p) => [
                            'latlng'    => [
                                'lat'   => $p->lat,
                                'lng'   => $p->lng,
                            ],
                            'name'  => $t->name,
                            'track_id'    => $t->id,
                            'nmSpeed' => $p->nmSpeed,
                            'kmSpeed' => $p->kmSpeed,
                            'time' => $p->datetime->format('H:i')
                        ])
                ],
                'geometry' => [
                    'type'  => 'LineString',
                    'coordinates'   => $t->points()
                        ->whereRaw('stamp % ? = 0', [$modulo])
                        ->whereBetween('lat', [$southWest['lat'], $northEast['lat']])
                        ->whereBetween('lng', [$southWest['lng'], $northEast['lng']])
                        ->orderBy('datetime')
                        ->get()
                        ->map(fn (TrackPoint $p, $idx) => [(float) $p->lng, (float) $p->lat])
                ]
            ]);
    }
/*
    public static function getPointFeaturesFromBound(array $southWest, array $northEast, int $modulo, int $year)
    {
        $data = TrackPoint::with(['track'])
            ->whereRaw('stamp % ? = 0', [$modulo])
            ->whereHas('track', fn(Builder $q) => $q->whereActive(true)->whereRaw('YEAR(`start`) = ?', [$year]))
            ->whereBetween('lat', [$southWest['lat'], $northEast['lat']])
            ->whereBetween('lng', [$southWest['lng'], $northEast['lng']])
            ->orderBy('datetime')
            ->get()
            ->map(fn (TrackPoint $p) => [
                'type'  => 'Feature',
                'properties' => [
                    'track' => [
                        'id'    => $p->id,
                        'track_id'    => $p->track_id,
                        'name'  => $p->track->name,
                        'start' => $p->track->start->format('H:i'),
                        'end'   => $p->track->end->format('H:i'),
                        'nmSpeed' => $p->nmSpeed,
                        'knmSpeed' => $p->kmSpeed,
                        'km'    => $p->track->km,
                        'nm'    => $p->track->nm,
                    ],
                    'speed'     => $p->speed,
                    'datetime'  => $p->datetime->addHours(2),
                ],
                'geometry'  => [
                    'type'  => 'Point',
                    'coordinates'  => [(float) $p->lng,(float) $p->lat],
                ],
            ]);

        return $data;
    }
*/
    public static function getBounds($year)
    {
        $minLat = (float) TrackPoint::selectRaw('MIN(lat) AS val')->whereRaw('YEAR(datetime) = ?', [$year])->first()->val;
        $maxLat = (float) TrackPoint::selectRaw('MAX(lat) AS val')->whereRaw('YEAR(datetime) = ?', [$year])->first()->val;
        $minLng = (float) TrackPoint::selectRaw('MIN(lng) AS val')->whereRaw('YEAR(datetime) = ?', [$year])->first()->val;
        $maxLng = (float) TrackPoint::selectRaw('MAX(lng) AS val')->whereRaw('YEAR(datetime) = ?', [$year])->first()->val;

        $nordEast   = [$maxLat, $maxLng];
        $southWest  = [$minLat, $minLng];

        return collect([$nordEast, $southWest]);
    }

    public static function getBoundsByModel(Model $model, $relation = null)
    {
        if($relation && $model->isRelation($relation)) {
            $minLat = (float) $model->{$relation}()->selectRaw('MIN(lat) AS val')->first()->val;
            $maxLat = (float) $model->{$relation}()->selectRaw('MAX(lat) AS val')->first()->val;
            $minLng = (float) $model->{$relation}()->selectRaw('MIN(lng) AS val')->first()->val;
            $maxLng = (float) $model->{$relation}()->selectRaw('MAX(lng) AS val')->first()->val;

            $nordEast   = [$maxLat, $maxLng];
            $southWest  = [$minLat, $minLng];

            return collect([$nordEast, $southWest]);
        } else {
            $minLat = (float) $model->selectRaw('MIN(lat) AS val')->first()->val;
            $maxLat = (float) $model->selectRaw('MAX(lat) AS val')->first()->val;
            $minLng = (float) $model->selectRaw('MIN(lng) AS val')->first()->val;
            $maxLng = (float) $model->selectRaw('MAX(lng) AS val')->first()->val;

            $nordEast   = [$maxLat, $maxLng];
            $southWest  = [$minLat, $minLng];

            return collect([$nordEast, $southWest]);
        }
    }

    public static function getNordEast($year)
    {
        return collect(self::getBounds($year)[0]);
    }

    public static function getSouthWest($year)
    {
        return collect(self::getBounds($year)[1]);
    }

    public static function getNordEastByModel(Model $model, $relation = null)
    {
        return collect(self::getBoundsByModel($model, $relation)[0]);
    }

    public static function getSouthWestByModel(Model $model, $relation = null)
    {
        return collect(self::getBoundsByModel($model, $relation)[1]);
    }
}
