<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoutePlanner;
use App\Repositories\GeoJSON;
use Illuminate\Http\Request;

class ApiRoutePlannerController extends Controller
{
	public function get(Request $request, RoutePlanner $routePlanner)
	{
		$speed = $request->post('speed');
		$startTime = $request->post('startTime');

		$data = [
			'type'  => 'FeatureCollection',
			'name'  =>  'TourPlanung',
			'features'  => GeoJSON::getlineFeaturesByRoutePlanner($routePlanner),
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
    public function show(RoutePlanner $routePlanner)
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RoutePlanner $routePlanner)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RoutePlanner $routePlanner)
    {
        //
    }
}
