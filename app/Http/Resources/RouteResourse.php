<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use App\Models\Route;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResourse extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
	 * @val $this Route
     */
    public function toArray(Request $request): array
    {
        return [
			'id'	=> $this->id,
			'name'	=> $this->name,
			'desc'	=> $this->desc,
			'date'	=> $this->created_at->format('d.m.Y'),
			'points' => RoutePointResourse::collection($this->points),
		];
    }
}
