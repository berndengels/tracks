@extends('layouts.default')

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.track-groups.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-6">
				<x-form method="post" class="d-inline-flex" :action="route('admin.track-groups.store')" class="w-100 mt-3">
					@method('post')
					<x-form-input floating class="mt-3" name="name" label="Name" />
					<x-form-input floating type="number" min="2016" :max="\Illuminate\Support\Carbon::now()->year" step="1" class="mt-3" name="year" label="Jahr" />
					<x-form-textarea floating class="mt-3" name="desc" label="Beschreibung" />
					<x-form-select floating class="flexy mt-3" name="tracks[]" label="Tracks" :options="$trackOptions" many-relation multiple />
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
