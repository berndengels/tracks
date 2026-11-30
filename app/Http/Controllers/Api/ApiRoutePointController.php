<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\UpdateRoutePointRequest;
use App\Http\Requests\UpdateRouteRequest;
use App\Models\Route;
use App\Models\RoutePoint;
use App\Repositories\GeoJSON;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoutePointRequest;
use Illuminate\Support\Carbon;

class ApiRoutePointController extends ApiController
{
	public function __construct()
	{
		$this->useCache = config('tracks.use_cache');
		$this->year = Carbon::today(config('app.timezone'))->year;
	}

	public function index(Route $route)
    {
        $data = GeoJSON::getlineFeaturesByRoutePlanner($route);

        return response()->json($data);
    }

	public function show(RoutePoint $routePoint) {

		return response()->json($routePoint->attributesToArray());
	}

	/**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoutePointRequest $request)
    {
        $data = collect($request->validated('waypoints'))->map(fn($wp) => [
            'route_id' => $wp['route_id'],
            'lat'   => (float) $wp['lat'],
            'lng'   => (float) $wp['lng'],
        ])->toArray();
/*
        $plannerLineFeatures = GeoJSON::getRoutePlannerlineFeatures(year: $request->validated('year'));

        $planners = [
            'type'  => 'FeatureCollection',
            'name'  =>  'TourPlanung',
            'features'  => $plannerLineFeatures,
        ];

        return response()->json([
            'planners'  => $planners,
        ]);
*/
    }

	/**
	 * Store a newly created resource in storage.
	 */
	public function storePoints(StoreRoutePointRequest $request, Route $route)
	{
		$route->points()->truncate();

		$data = collect($request->validated('waypoints'))->map(fn($wp) => [
			'route_id' => $wp['route_id'],
			'lat'   => (float) $wp['lat'],
			'lng'   => (float) $wp['lng'],
		])->toArray();

		$route->points()->insertOrIgnore($data);

		$route->refresh();
/*
		$plannerLineFeatures = GeoJSON::getRoutePlannerlineFeatures(year: $request->validated('year'));

		$planners = [
			'type'  => 'FeatureCollection',
			'name'  =>  'TourPlanung',
			'features'  => $plannerLineFeatures,
		];

		return response()->json([
			'planners'  => $planners,
		]);
*/
	}

	public function update(UpdateRoutePointRequest $request, RoutePoint $routePlannerData) {
		$routePlannerData->update($request->validated());
		$routePlannerData->refresh();

		return response()->json($routePlannerData->attributesToArray());
	}

	public function destroy(RoutePoint $routePoint) {
		try {
			$id = $routePoint->id;
			$routePoint->delete();
			$this->response['id'] = $id;
		} catch (\Exception $e) {
			$this->response['error'] = $e->getMessage();
		}

		return response()->json($this->response);
	}
}
