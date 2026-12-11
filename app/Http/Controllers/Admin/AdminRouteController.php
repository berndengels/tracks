<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRouteRequest;
use App\Http\Requests\UpdateRouteRequest;
use App\Http\Resources\RouteResourse;
use App\Models\Route;
use App\Models\RouteGroup;
use App\Models\RoutePoint;
use App\Repositories\GeoJSON;
use App\Repositories\Gis;
use Dunn\GpxReader\Facades\Gpx;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use App\Libs\MyGpx;

class AdminRouteController extends Controller
{
    private $maxZoom = 18;
    private $zoom = 8;
    private $year;

    public function __construct()
    {
		setlocale(LC_CTYPE, 'de_DE');
        $this->year = Carbon::today(config('app.timezone'))->year;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
		$user_id = auth()->user()->id;
		$groupOptions = RouteGroup::select('id','name')
			->where('user_id', '=', $user_id)
//			->orderBy('name')
			->get()
			->keyBy('id')
			->map->name
			->prepend('-- Gruppe wählen --', '');

		$query = Route::withCount('points')
			->orderBy('created_at');
		$totalKM = with(clone $query)->get('km')->pluck('km')->sum();
		$totalNM = with(clone $query)->get('nm')->pluck('nm')->sum();
		$data = $query->paginate($this->paginationLimit);

		$query->get()->each(function (Route $t) {
			if(!$t->km || !$t->nm) {
				$points = RoutePoint::whereRouteId($t->id)
					->orderBy('id')
					->get();

				$total = 0;

				for ($i = 1; $i < count($points); $i++) {
					$total += Gis::distance(
						$points[$i-1]->lat,
						$points[$i-1]->lng,
						$points[$i]->lat,
						$points[$i]->lng,
					);
				}

				$km = round($total / 1000, 1);
				$nm = round($total / 1852, 1);

				$t->update([
					'km'    => $km,
					'nm'    => $nm,
				]);
			}
		});

        return view('admin.routes.index', compact('data','totalKM', 'totalNM','groupOptions','user_id'));
    }

	public function create() {
		$user_id = auth()->user()->id ?? null;
		$maxZoom = $this->maxZoom;
		$zoom = $this->zoom;
		$southWest  = GeoJSON::getSouthWest($this->year);
		$northEast  = GeoJSON::getNordEast($this->year);
		$southWest = $southWest->toJson();
		$northEast = $northEast->toJson();
		$groups = RouteGroup::select('id','name')
			->whereHas('user', fn(Builder $q) => $q->whereUserId(auth()->getUser()->id))
			->get()
			->map(fn(RouteGroup $g) => [
				'id'	=> $g->id,
				'name'	=> $g->name,
			])
			->prepend([
				'id' => null,
				'name' => '-- Gruppe wählen --'
			])
			->toJson();

		return view('admin.routes.create', compact('northEast','southWest','maxZoom','zoom','groups','user_id'));
	}

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRouteRequest $request)
    {
		set_time_limit(0);
		$user_id = auth()->user()->id ?? null;
        try {
            /**
             * @var $file UploadedFile
             */
            $file = $request->validated('gpx');

            if($file) {
                $content = trim($file->getContent());

				$validation = MyGpx::validate($content);
				if(true !== $validation && $validation->count() > 0) {
					$validation->each(function ($err) {
						echo "$err<br>";
					});
					return;
				}

                $gpx = Gpx::parseFromString($content);

//				dump(count($gpx->routes));
//				dd(collect($gpx->routes[0]->points)->map->name);

                if($gpx) {
                    if('Navionics Boating App' === $gpx->creator) {
                        if($gpx->routes && count($gpx->routes) > 0) {
							foreach ($gpx->routes as $gpxRoute) {
								$route = Route::create([
									'user_id'	=> $user_id,
									'route_group_id' => $request->validated('route_group_id'),
									'name'  => $gpxRoute->name,
									'desc'  => $gpxRoute->desc,
								]);

								if($gpxRoute->points && count($gpxRoute->points) > 0) {
									$points = collect($gpxRoute->points)->map(fn($p) => [
										'route_id'  => $route->id,
										'name'  => $p->name,
										'sequence'  => (int) preg_replace('/WP([^\-]+)\-([\d]+)/i','$2', $p->name),
										'lat'   => (float) $p->latitude,
										'lng'   => (float) $p->longitude,
									])->toArray();
									$route->points()->insertOrIgnore($points);
								}
							}
                        }
                    } else {
                        $route = Route::create([
                            'name'  => $gpx->metadata->name,
                            'desc'  => $gpx->metadata->desc,
                        ]);

                        if($route) {
                            foreach ($gpx->waypoints as $item) {
                                $lat = $item->latitude;
                                $lng = $item->longitude;

                                $data = [
                                    'route_id'  => $route->id,
                                    'name'  => $item->name,
                                    'desc'  => $item->desc,
                                    'lat'   => (float) $lat,
                                    'lng'   => (float) $lng,
                                ];
                                RoutePoint::create($data);
                            }
                        }
                    }
					Cache::clear();
				}
            }

            return redirect()->route('admin.routes.index')->with('success', 'Daten erfolgreich angelegt!');
        } catch (\Exception $e) {
            throw new \Exception($e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Route $route)
    {
		$user_id = auth()->user()->id ?? null;
		$route->load(['points']);
        $maxZoom = $this->maxZoom;
        $zoom = $this->zoom;
        $southWest  = GeoJSON::getSouthWestByModel(model: $route, relation:  'points');
        $northEast  = GeoJSON::getNordEastByModel(model: $route, relation: 'points');
        $center     = $route->points()->selectRaw('AVG(lat) lat, AVG(lng) lng')->first();
		$routeResourse = new RouteResourse($route);
		$groups = RouteGroup::select('id','name')
			->whereHas('user', fn(Builder $q) => $q->whereUserId($user_id))
			->get()
			->map(fn(RouteGroup $g) => [
				'id'	=> $g->id,
				'name'	=> $g->name,
			])->prepend([
				'id' => null,
				'name' => '-- Gruppe wählen --'
			]);

		$groups = $groups->toJson();
		$southWest = $southWest->toJson();
		$northEast = $northEast->toJson();
		$center = $center->toJson();
		$routeResourse = $routeResourse->toJson();

		return view('admin.routes.edit', compact('route','routeResourse','northEast','southWest','maxZoom','center','zoom','groups','user_id'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRouteRequest $request, Route $route)
    {
		/**
		 * @var $file UploadedFile
		 */
		$file = $request->validated('gpx');
        $route->update($request->validated());

		if($file) {
			set_time_limit(0);
			if($route->points && $route->points->count() > 0) {
				$route->points()->delete();
			}

			$content = trim($file->getContent());
			$gpx = Gpx::parseFromString($content);

			if($gpx) {
				if('Navionics Boating App' === $gpx->creator) {
					if($gpx->routes && count($gpx->routes) > 0) {
						$gpxRoute = $gpx->routes[0];
						if($gpxRoute->points && count($gpxRoute->points) > 0) {
							$points = collect($gpxRoute->points)->map(fn($p) => [
								'route_id'  => $route->id,
								'name'  => $p->name,
								'lat'   => $p->latitude,
								'lng'   => $p->longitude,
							])->toArray();
							$route->points()->insertOrIgnore($points);
						}
					}
				} else {
					if($route) {
						foreach ($gpx->waypoints as $item) {
							$lat = round($item->latitude, 6);
							$lng = round($item->longitude, 6);

							$data = [
								'route_id'  => $route->id,
								'name'  => $item->name,
								'desc'  => $item->desc,
								'lat'   => $lat,
								'lng'   => $lng,
							];
							RoutePoint::create($data);
						}
					}
				}
			}
		}
        Cache::clear();

        return redirect()->route('admin.routes.index')->with('success', 'Daten erfolgreich bearbeitet!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Route $route)
    {
        $route->points()->delete();
        $route->delete();
        Cache::clear();

        return redirect()->route('admin.routes.index')->with('success', 'Daten erfolgreich gelöscht!');
    }
}
