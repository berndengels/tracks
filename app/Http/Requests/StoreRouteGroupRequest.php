<?php

namespace App\Http\Requests;

class StoreRouteGroupRequest extends AdminRequest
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
            'name'	=> 'required|unique:route_groups,name',
			'desc'	=> '',
			'year'	=> 'required|regex:/^[\d]{4}$/i',
			'routes'	=> [],
        ];
    }
}
