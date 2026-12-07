<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRouteGroupRequest;
use App\Http\Requests\UpdateRouteGroupRequest;
use App\Models\Route;
use App\Models\RouteGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AdminRouteGroupController extends Controller
{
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
		$user = auth()->user();
		$routeOptions = Route::select('id','name','created_at')
			->whereUserId($user->id)
			->orderBy('created_at')
			->get()
			->keyBy('id')
			->map(fn(Route $t) => "$t->name ({$t->created_at->format('d.m.Y')})");

		return view('admin.route-groups.create', [
			'routeOptions'	=> $routeOptions,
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
		$user = auth()->user();
		$routeGroup->load('routes');
		$routeOptions = Route::select('id','name','created_at')
			->whereUserId($user->id)
			->whereRaw('YEAR(created_at) = ?', [$routeGroup->year])
			->orderBy('created_at')
			->get()
			->keyBy('id')
			->map(fn(Route $t) => "$t->name ({$t->created_at->format('d.m.Y')})");

		return view('admin.route-groups.edit', [
			'routeGroup'	=> $routeGroup,
			'availableRoutes' => $routeOptions,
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
		$routeGroup->routes()->points()->delete();
		$routeGroup->routes()->delete();
		$routeGroup->delete();

		return redirect()->route('admin.route-groups.index');
    }

	public function syncItems(Request $request, RouteGroup $routeGroup)
	{
		$validated = $request->validate([
			'routes'   => 'present|array',
			'routes.*' => 'exists:routes,id',
		]);

		// Array für sync() aufbauen: [route_id => ['sequence' => 1], ...]
		$syncData = [];
		foreach ($validated['routes'] as $index => $id) {
			$syncData[$id] = ['sequence' => $index + 1]; // Startet bei 1 (oder $index für 0-basiert)
		}

		$routeGroup->routes()->sync($syncData);

		return response()->json(['status' => 'success']);
	}
}
