<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Repositories\GeoJSON;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ApiMapController extends ApiController
{
    private $ttl = 3600 * 24 * 364;
    private $year;

    public function __construct()
    {
        $this->useCache = config('map.use_cache');
        $this->year = Carbon::today(config('app.timezone'))->year;
    }

    public function index(Request $request) {
        try {
            $year       = $request->post('year', null);
			$speed		= $request->post('speed', 5.0);
            $trackName  = "Bernds Segeltörn $year";

            if($this->useCache) {
                $routeFeatures   = Cache::remember("routeFeatures{$year}_{$speed}", $this->ttl, fn() => GeoJSON::getRouteFeaturesByYear(year: $year, speed: $speed));
                $trackFeatures   = Cache::remember("trackFeatures{$year}", $this->ttl, fn() => GeoJSON::getTrackFeatures(year: $year));
                $mediaFeatures  = Cache::remember("mediaFeatures{$year}", $this->ttl, fn() => GeoJSON::getMediaFeatures(year: $year));
            } else {
				$routeFeatures   = GeoJSON::getRouteFeaturesByYear(year: $year, speed: $speed);
				$trackFeatures   = GeoJSON::getTrackFeatures(year: $year);
                $mediaFeatures  = GeoJSON::getMediaFeatures(year: $year);
            }

            $routes = $routeFeatures ? [
                'type'  => 'FeatureCollection',
                'name'  =>  $routeFeatures->first()->group->name ?? 'Tour-Planung',
                'features'  => $routeFeatures,
            ] : null;


//			$dump = collect($routeFeatures)->filter(fn($p) => 27 === $p['properties']['id'])->toJson();
//			file_put_contents(storage_path('logs/geojaon.json'), $dump);

            $tracks = $trackFeatures ? [
                'type'  => 'FeatureCollection',
                'name'  =>  $trackFeatures->first()->group->name ?? $trackName,
                'features'  => $trackFeatures,
            ] : null;

            $media = $mediaFeatures ? [
                'type'  => 'FeatureCollection',
                'name'  =>  $trackName,
                'features'  => $mediaFeatures,
            ] : null;

            return response()->json([
                'error'     => null,
				'media'     => $media,
                'map'    => $tracks,
                'routes' 	=> $routes,
            ]);

        } catch(\Exception $e) {
            $error = [
                'msg' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
                'code'  => $e->getCode(),
            ];

            return response()->json(['error' => $error]);
        }
    }
}
