<?php

namespace App\Http\Controllers\Api;

use App\Models\Route;
use App\Repositories\GeoJSON;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ApiRouteController extends Controller
{
	public function get(Request $request, Route $route)
	{
		$speed = $request->post('speed');
		$startTime = $request->post('startTime');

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
        //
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
        //
    }
}
