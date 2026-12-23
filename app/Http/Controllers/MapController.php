<?php

namespace App\Http\Controllers;

use App\Models\Route;
use App\Models\RouteGroup;
use App\Models\Track;
use App\Models\TrackGroup;
use App\Models\TrackPoint;
use App\Repositories\GeoJSON;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class MapController extends Controller
{
    private $ttl = 3600 * 24 * 364;
    private $maxZoom = 16;
    private $zoom = 8;
    private $useCache;
    private $year;

    public function __construct()
    {
        $this->useCache = config('tracks.use_cache');
        $this->year = Carbon::today(config('app.timezone'))->year;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(?string $year = null)
    {
        if(! $year) {
            $year = $this->year;
        }

        $maxZoom = $this->maxZoom;
        $zoom = $this->zoom;

		$trackYearOptions = TrackGroup::selectRaw('DISTINCT year')
			->has('tracks')
			->orderBy('year')
			->get()
			->pluck('year')
			->map(fn($y) => ['value' => $y, 'label' => $y])
			->toJson();

		$routeYearOptions = RouteGroup::selectRaw('DISTINCT year')
			->has('routes')
			->orderBy('year', 'asc')
			->get()
			->pluck('year')
			->map(fn($y) => ['value' => $y, 'label' => $y])
			->toJson();

        if($this->useCache) {
            $southWest  = Cache::remember('southWest'.$year, $this->ttl, fn() => GeoJSON::getSouthWest($year)->toJson());
            $northEast  = Cache::remember('northEast'.$year, $this->ttl, fn() => GeoJSON::getNordEast($year)->toJson());
            $distances  = Cache::remember('distances'.$year, $this->ttl, fn() => Track::selectRaw('ROUND(SUM(km), 0) km, ROUND(SUM(nm), 0) nm')->whereRaw('YEAR(`start`) = ?', [$year])->first());
            $center     = Cache::remember('center'.$year, $this->ttl, fn() => TrackPoint::selectRaw('AVG(lat) lat, AVG(lng) lng')->first()->toJson());
        } else {
            $southWest  = GeoJSON::getSouthWest($year)->toJson();
            $northEast  = GeoJSON::getNordEast($year)->toJson();
            $distances  = Track::selectRaw('ROUND(SUM(km), 0) km, ROUND(SUM(nm), 0) nm')->whereRaw('YEAR(`start`) = ?', [$year])->first();
            $center     = TrackPoint::selectRaw('AVG(lat) lat, AVG(lng) lng')->first()->toJson();
        }

        $km = (int) $distances->km;
        $nm = (int) $distances->nm;

        return view('map.index', compact('northEast','southWest', 'km','nm','maxZoom','routeYearOptions','trackYearOptions','center','zoom'));
    }
}
