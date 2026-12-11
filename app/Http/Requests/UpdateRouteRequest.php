<?php

namespace App\Http\Requests;

class UpdateRouteRequest extends AdminRequest
{
	public function authorize(): bool
	{
		return true;
	}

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
			'name'  => '',
            'desc'  => '',
			'gpx'    => 'file',
			'points'	=> [],
        ];
    }
}
