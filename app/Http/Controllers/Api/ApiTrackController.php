<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Repositories\GeoJSON;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class ApiTrackController extends ApiController
{
    private $limit = 1;
    private $ttl = 3600 * 24 * 364;
    private $year;
    private $maxZoom = 16;
    private $zoomModulo = [
        8 => 60,
        9 => 60,
        10 => 30,
        11 => 30,
        12 => 3,
        13 => 3,
        14 => 3,
        15 => 3,
        16 => 1,
    ];

    public function __construct()
    {
        $this->useCache = config('tracks.use_cache');
        $this->year = Carbon::today(config('app.timezone'))->year;
    }

    public function index(Request $request) {
        try {
            $year       = $request->post('year', null);
			$speed		= $request->post('speed', 5.0);
            $trackName  = "Bernds Segeltörn $year";

            if($this->useCache) {
                $routeFeatures   = Cache::remember("routeFeatures{$year}_{$speed}", $this->ttl, fn() => GeoJSON::getRouteFeatures(year: $year, speed: $speed));
                $trackFeatures   = Cache::remember("trackFeatures{$year}", $this->ttl, fn() => GeoJSON::getTrackFeatures(year: $year));
                $mediaFeatures  = Cache::remember("mediaFeatures{$year}", $this->ttl, fn() => GeoJSON::getMediaFeatures(year: $year));
            } else {
				$routeFeatures   = GeoJSON::getRouteFeatures(year: $year, speed: $speed);
				$trackFeatures   = GeoJSON::getTrackFeatures(year: $year);
                $mediaFeatures  = GeoJSON::getMediaFeatures(year: $year);
            }

            $routes = $routeFeatures ? [
                'type'  => 'FeatureCollection',
                'name'  =>  $routeFeatures->first()->group->name ?? 'Tour-Planung',
                'features'  => $routeFeatures,
            ] : null;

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
                'tracks'    => $tracks,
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
