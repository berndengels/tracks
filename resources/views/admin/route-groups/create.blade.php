@extends('layouts.default')

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.route-groups.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-6">
				<x-form method="post" class="d-inline-flex" :action="route('admin.route-groups.store')" class="w-100 mt-3">
					@method('post')
					<x-form-input type="number" min="2000" max="2100" step="1" floating class="mt-3" name="year" label="Jahr" />
					<x-form-input floating class="mt-3" name="name" label="Name" />
					<x-form-textarea floating class="mt-3" name="desc" label="Beschreibung" />
					<x-form-select floating class="flexy mt-3" name="routes[]" label="Routen" :options="$routeOptions" many-relation multiple />
                    <x-form-submit class="btn-sm btn-primary mt-3" icon="fas fa-save">Speichern</x-form-submit>
				</x-form>
			</div>
		</div>
		@if($isNotMobile)
			{{--
			<div id="app">
				<edit-route-map
					:route = '{!! $routeResourse !!}'
					:north-east='{!! $northEast !!}'
					:south-west='{!! $southWest !!}'
					:center='{!! $center !!}'
					:zoom='{!! $zoom !!}'
					:max-zoom='{!! $maxZoom !!}'
				></edit-route-map>
			</div>
			--}}
		@endif
    </div>
@endsection
