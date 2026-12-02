@extends('layouts.default')

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.routes.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-6">
				<x-form method="post" class="d-inline-flex" :action="route('admin.routes.update', $route)" class="w-100 mt-3" enctype="multipart/form-data">
					@method('put')
					@bind($route)
					<x-form-input floating name="name" label="Name" />
                    <x-form-textarea name="desc" label="Beschreibung" />
					<x-form-input floating class="mt-3" type="file" name="gpx" label="GPX-Datei" />
					@endbind
                    <x-form-submit class="btn-sm btn-primary" icon="fas fa-save">Speichern</x-form-submit>
				</x-form>
			</div>
		</div>
		@if($isNotMobile)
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
		@endif
    </div>
@endsection
