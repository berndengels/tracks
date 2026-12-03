<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackGroupRequest;
use App\Http\Requests\UpdateTrackGroupRequest;
use App\Models\Track;
use App\Models\TrackGroup;
use Dunn\GpxReader\DTO\TrackPoint as GpxTrackPoint;
use Dunn\GpxReader\Facades\Gpx;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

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
		try {
			$trackGroup->update($request->validated());
			$trackGroup->refresh();

			if($request->validated('truncate') && $trackGroup->has('tracks')) {
				$trackGroup->tracks()->delete();
			}

			/**
			 * @var $file UploadedFile
			 */
			$file = $request->validated('gpx');
			$user = auth()->getUser();

			if($file) {
				$modulo = config('tracks.track.import.modulo');
				$content = trim($file->getContent());
				$gpx = Gpx::parseFromString($content);

				if($gpx->tracks) {
					foreach ($gpx->tracks as $item) {
						foreach($item->segments as $segment) {
							$track = Track::create([
								'user_id'	=> $user->id,
								'track_group_id'	=> $trackGroup->id,
								'name'  => $item->name,
								'start' => $segment->extensions->navionics_start_time,
								'end'   => $segment->extensions->navionics_end_time,
							]);

							if($track) {
								$points = collect($segment->points)
									->map(function(GpxTrackPoint $p) use ($modulo, $track) {
										$stamp = $p->time->getTimestamp();
										if($p->extensions->navionics_speed > 0 && $p->latitude && $p->longitude && 0 === $stamp % $modulo) {
//										if($p->extensions->navionics_speed > 0 && $p->latitude && $p->longitude) {
											return [
												'track_id'  => $track->id,
												'lat'   => $p->latitude,
												'lng'   => $p->longitude,
												'datetime'  => $p->time->format('Y-m-d H:i:s'),
												'speed' => $p->extensions->navionics_speed,
												'stamp' => $stamp,
											];
										}
										return null;
									})->reject(fn($p) => !$p);

								$points->each(fn(array $c, $idx) => $track->points()->create($c));
							}
						}
					}
				}
			}
			Cache::clear();
		} catch (\Exception $e) {
			throw new \Exception($e->getLine());
		}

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
