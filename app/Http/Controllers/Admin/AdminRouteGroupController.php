<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRouteGroupRequest;
use App\Http\Requests\UpdateRouteGroupRequest;
use App\Models\Route;
use App\Models\RouteGroup;
use Illuminate\Support\Collection;

class AdminRouteGroupController extends Controller
{
	private Collection $routeOptions;

	/**
	 * @param Collection $routeOptions
	 */
	public function __construct()
	{
		$this->routeOptions = Route::select('id','name')->orderBy('name')->get()->keyBy('id')->map->name;
	}

	/**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = RouteGroup::paginate($this->paginationLimit);

		return view('admin.route-groups.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
		return view('admin.route-groups.create', [
			'routeOptions'	=> $this->routeOptions,
		]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRouteGroupRequest $request)
    {
		$routeGroup = RouteGroup::create($request->validated());

		if($request->validated('routes')) {
			$routeGroup->routes()->sync($request->validated('routes'));
		}

		return redirect()->route('admin.route-groups.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(RouteGroup $routeGroup)
    {
		return view('admin.route-groups.edit', [
			'routeGroup'	=> $routeGroup,
			'routeOptions'	=> $this->routeOptions,
		]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRouteGroupRequest $request, RouteGroup $routeGroup)
    {
		$routeGroup->update($request->validated());

		if($request->validated('routes')) {
			$routeGroup->routes()->sync($request->validated('routes'));
		}

		return redirect()->route('admin.route-groups.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RouteGroup $routeGroup)
    {
		$routeGroup->delete();

		return redirect()->route('admin.route-groups.index');
    }
}
