<?php

namespace App\Http\Requests;

class StoreRouteRequest extends AdminRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
			'user_id'	=> '',
			'route_group_id'	=> '',
            'active'    => 'boolean',
			'gpx'		=> 'file',
        ];
    }
}
