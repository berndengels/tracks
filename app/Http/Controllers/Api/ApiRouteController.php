<?php

namespace App\Http\Controllers\Api;

use App\Models\RoutePoint;
use Dunn\GpxReader\Facades\Gpx;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use App\Models\Route;
use App\Repositories\GeoJSON;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ApiRouteController extends Controller
{
	public function get(Request $request, Route $route) {

		$geoJson = GeoJSON::getFeatureCollectionByRoutGroupe($route->group->first());

		return response()->json($geoJson);
	}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Route $routePlanner)
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
		$validated = $request->validate([
			'name' => 'required|string|max:255',
			'desc'	=> '',
			'group_id'	=> '',
			'points' => 'required|array|min:2',
			'points.*.lat' => 'required|numeric|between:-90,90',
			'points.*.lng' => 'required|numeric|between:-180,180',
			'gpx'	=> 'file|mimetypes:application/xml',
		]);

		$route = DB::transaction(function () use ($validated, $request) {
			$route = Route::create([
				'user_id' 	=> $request->user()->id ?? 1, // Auth anpassen
				'name'		=> $validated['name'],
				'desc'		=> $validated['desc'],
			]);

			if($validated['group_id']) {
				$route->group()->sync($validated['group_id']);
			}

			$pointsData = collect($validated['points'])->map(function ($point, $index) {
				return [
					'sequence' => $index + 1,
					'lat' => $point['lat'],
					'lng' => $point['lng'],
				];
			})->toArray();

			$route->points()->createMany($pointsData);

			return $route;
		});

		if($request->validate('jpx')) {
			/**
			 * @var $file UploadedFile
			 */
			$file = $request->validated('gpx');
			if($file) {
				$content = trim($file->getContent());
				$gpx = Gpx::parseFromString($content);

				if($gpx) {
					if('Navionics Boating App' === $gpx->creator) {
						if($gpx->routes && count($gpx->routes) > 0) {
							foreach ($gpx->routes as $gpxRoute) {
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
		}

		return response()->json($route->load('points'), 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Route $routePlanner)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Route $routePlanner)
    {

    }
}
