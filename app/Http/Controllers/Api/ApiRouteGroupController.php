<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteGroup;
use Illuminate\Http\Request;

class ApiRouteGroupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = RouteGroup::with(['routes'])->orderBy('name')->get();

		return response()->json($data);
    }

    /**
     * Display the specified resource.
     */
    public function show(RouteGroup $routeGroup)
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
    public function update(Request $request, RouteGroup $routeGroup)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RouteGroup $routeGroup)
    {
        //
    }
}
