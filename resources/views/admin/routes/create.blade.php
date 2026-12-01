@extends('layouts.default')

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.routes.index') }}" />
		@if($isNotMobile)
			<div id="app">
				<admin-route-create
					:north-east='{!! $northEast !!}'
					:south-west='{!! $southWest !!}'
					:zoom='{!! $zoom !!}'
					:max-zoom='{!! $maxZoom !!}'
					groups="{{ $groups }}"
				></admin-route-create>
			</div>
		@endif
    </div>
@endsection
