<?php

namespace App\Http\Requests;

class StoreTrackGroupRequest extends AdminRequest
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
			'name'	=> 'required|unique:track_groups,name',
			'desc'	=> '',
			'year'	=> 'required|regex:/^[\d]{4}$/i',
			'gpx'	=> 'file',
			'tracks'	=> [],
        ];
    }
}
