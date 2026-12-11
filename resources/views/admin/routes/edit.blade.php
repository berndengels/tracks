@extends('layouts.default')

@section('main')
	<div class="container-fluid w-100">
		<x-btn-back route="{{ route('admin.routes.index') }}" />
		@if($isMobile)
			<div class="row">
			<div class="col-sm-12 col-lg-6">
					<x-form method="post" class="d-inline-flex"
							:action="route('admin.routes.update', $route)"
							class="w-100 mt-3">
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
		@else
			<div id="appAdminRouteEdit" class="mt-2">
				<admin-route-edit
						:user-id = '{!! $user_id !!}'
						:route = '{!! $routeResourse !!}'
						:north-east='{!! $northEast !!}'
						:south-west='{!! $southWest !!}'
						:center='{!! $center !!}'
						:zoom='{!! $zoom !!}'
						:groups='{!! $groups !!}'
						:max-zoom='{!! $maxZoom !!}'
				></admin-route-edit>
			</div>
		@endif
    </div>
@endsection
