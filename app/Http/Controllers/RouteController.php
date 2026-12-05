<?php

namespace App\Http\Controllers;

use App\Models\Route;
use Illuminate\Http\Request;

class RouteController extends Controller
{
	public function exportGpx(Route $route)
	{
		$route->load(['points' => fn($q) => $q->orderBy('sequence')]);

		$xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><gpx version="1.1" creator="MeinSegelApp" xmlns="http://topografix.com"></gpx>');

		$rte = $xml->addChild('rte');
		$rte->addChild('name', htmlspecialchars($route->name));
		$rte->addChild('desc', htmlspecialchars($route->desc));

		foreach ($route->points as $point) {
			$rtept = $rte->addChild('rtept');
			$rtept->addAttribute('lat', (string) $point->lat);
			$rtept->addAttribute('lon', (string) $point->lng); // Achtung: GPX nutzt 'lon', nicht 'lng'!

			$wpName = $point->name ?? 'WP ' . str_pad($point->sequence, 2, '0', STR_PAD_LEFT);
			$rtept->addChild('name', htmlspecialchars($wpName));
		}

		$filename = Str::slug($route->name) . '.gpx';

		return response($xml->asXML(), 200)
			->header('Content-Type', 'application/gpx+xml')
			->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
	}
}
