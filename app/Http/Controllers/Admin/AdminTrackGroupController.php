<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackGroupRequest;
use App\Http\Requests\UpdateTrackGroupRequest;
use App\Models\Track;
use App\Models\TrackGroup;
use Illuminate\Http\Request;

class AdminTrackGroupController extends Controller
{
	private $trackOptions;

	/**
	 * @param $trackOptions
	 */
	public function __construct(Request $request)
	{
	}


	/**
     * Display a listing of the resource.
     */
    public function index()
    {
        $data = TrackGroup::paginate($this->paginationLimit);
		return view('admin.track-groups.index', compact('data'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.track-groups.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTrackGroupRequest $request)
    {
		TrackGroup::create($request->validated());

		return response()->redirectToRoute('admin.track-groups.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TrackGroup $trackGroup)
    {
		return view('admin.track-groups.edit', compact('trackGroup'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTrackGroupRequest $request, TrackGroup $trackGroup)
    {
		$trackGroup->update($request->validated());
		return response()->redirectToRoute('admin.track-groups.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TrackGroup $trackGroup)
    {
		$trackGroup->tracks()->delete();
		$trackGroup->delete();

		return response()->redirectToRoute('admin.track-groups.index');
    }
}
