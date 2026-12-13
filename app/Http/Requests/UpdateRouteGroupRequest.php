<?php

namespace App\Http\Requests;

class UpdateRouteGroupRequest extends AdminRequest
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
			'name'	=> 'required',
			'desc'	=> '',
			'year'	=> 'required|regex:/^[\d]{4}$/i',
			'routes'	=> [],
        ];
    }
}
