<?php

namespace App\Http\Resources;

use App\Models\RoutePoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoutePointResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
	 * @val $this RoutePoint
     */
    public function toArray(Request $request): array
    {
        return [
			'id'	=> $this->id,
			'route_id'	=> $this->route_id,
			'name'	=> $this->name,
			'desc'	=> $this->desc,
			'lat'	=> $this->lat,
			'lng'	=> $this->lng,
		];
    }
}
