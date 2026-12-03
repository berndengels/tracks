<?php

namespace App\Http\Controllers\Api;

use Dunn\GpxReader\Facades\Gpx;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class ApiUploadController extends ApiController
{
	public function upload(Request $request, Model $model, $name = 'gpx', $modulo = null) {

		dd($model);

		/**
		 * @var $file UploadedFile
		 */
		$file = $request->file($name);
		if($file) {

			set_time_limit(0);
			$content = trim($file->getContent());
			$gpx = Gpx::parseFromString($content);
			if($gpx) {
				if('Navionics Boating App' === $gpx->creator) {

				} else {

				}
			}
		}

		switch ($model) {

		}
	}
}