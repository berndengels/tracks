<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class ApiController extends Controller
{
	protected $response = [
		'id'	=> null,
		'item'	=> null,
		'items'	=> null,
		'error' => null,
	];
}