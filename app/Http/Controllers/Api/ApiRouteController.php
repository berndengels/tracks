<?php

namespace App\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use App\Models\Route;
use App\Repositories\GeoJSON;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ApiRouteController extends Controller
{
	public function get(Request $request, Route $route)
	{
		$data = [
			'type'  => 'FeatureCollection',
			'name'  =>  'Routen-Planung',
			'features'  => GeoJSON::getlineFeaturesByRoute($route),
		];

		return response()->json($data);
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
