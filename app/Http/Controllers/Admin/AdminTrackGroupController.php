<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackGroupRequest;
use App\Http\Requests\UpdateTrackGroupRequest;
use App\Libs\MyGpx;
use App\Models\Track;
use App\Models\TrackGroup;
use Dunn\GpxReader\DTO\TrackPoint as GpxTrackPoint;
use Dunn\GpxReader\Facades\Gpx;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class AdminTrackGroupController extends Controller
{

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
		$user = auth()->user();
		$trackOptions = Track::select('id','name','start')
			->whereUserId($user->id)
			->whereNull('track_group_id')
			->orderBy('start')
			->get()
			->keyBy('id')
			->map(fn(Track $t) => "$t->name ({$t->start->format('d.m.Y')})");

        return view('admin.track-groups.create',compact('trackOptions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTrackGroupRequest $request)
    {
		$trackGroup = TrackGroup::create($request->validated());

		if($request->validated('tracks')) {
			$trackGroup->routes()->sync($request->validated('tracks'));
		}

		return response()->redirectToRoute('admin.track-groups.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TrackGroup $trackGroup)
    {
		$user = auth()->user();
		$trackGroup->load('tracks');
		$trackOptions = Track::select('id','name','start')
			->whereRaw('YEAR(start) = ?', [$trackGroup->year])
//			->where('track_group_id', '!=', $trackGroup->id)
			->whereNull('track_group_id')
			->whereUserId($user->id)
			->orderBy('start')
			->get()
			->keyBy('id')
			->map(fn(Track $t) => "$t->name ({$t->start->format('d.m.Y')})");

		return view('admin.track-groups.edit', [
			'trackGroup'	=> $trackGroup,
			'availableTracks' => $trackOptions,
		]);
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

			if($request->validated('map')) {
				$trackGroup->tracks()->sync($request->validated('map'));
			}

			/**
			 * @var $file UploadedFile
			 */
			$file = $request->validated('gpx');
			$user = auth()->getUser();

			if($file) {
				$modulo = config('tracks.track.import.modulo');
				$content = trim($file->getContent());

				$validation = MyGpx::validate($content);
				if(true !== $validation && $validation->count() > 0) {
					$validation->each(function ($err) {
						echo "$err<br>";
					});
					return;
				}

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

	public function syncItems(Request $request, TrackGroup $trackGroup)
	{
		$validated = $request->validate([
			'tracks'   => 'present|array',
			'tracks.*' => 'exists:tracks,id',
		]);

		foreach ($validated['tracks'] as $index => $id) {
			Track::find($id)->update([
				'track_group_id'	=> $trackGroup->id,
				'sequence' => $index + 1
			]);
		}

		return response()->json(['status' => 'success']);
	}

}
