@extends('layouts.default')

@push('styles')
    <style>
		ul.sortdrag {
			min-width: 400px;
			min-height: 300px;
			overflow-y: scroll;
		}
		ul.sortdrag li {
			padding: 10px;
			margin: 5px;
			line-height: 1.0;
			border: 1px solid #ccc;
			border-radius: 10px;
		}
		ul#assigned-routes {
			border: 2px dashed #ccc;
		}
		ul#assigned-routes li {
			cursor: move;
		}
		ul#available-routes {
			border: 1px solid #ccc;
		}
	</style>
@endpush

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.track-groups.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-6">
				<x-form method="post" class="d-inline-flex" :action="route('admin.track-groups.update', $trackGroup)" class="w-100 mt-3" enctype="multipart/form-data">
					@method('put')
					@bind($trackGroup)
					<x-form-input floating class="mt-3" name="name" label="Name" />
					<x-form-input floating type="number" min="2016" :max="\Illuminate\Support\Carbon::now()->year" step="1" class="mt-3" name="year" label="Jahr" />
					<x-form-textarea floating class="mt-3" name="desc" label="Beschreibung" />
					<div class="mt-3">
						<x-form-checkbox floating name="truncate" label="Track-Daten löschen" />
					</div>
					<x-form-input floating class="mt-3" type="file" name="gpx" label="GPX-Datei" />
					@endbind
                    <x-form-submit class="btn-sm btn-primary mt-3" icon="fas fa-save">Speichern</x-form-submit>
				</x-form>
			</div>
		</div>
{{--
		<h5>Track-Sequenzen (Reihenfolge der Touren)</h5>
		<div style="display: flex; gap: 2rem;">
			<div>
				<h6>Tracks in der Gruppe (Sortierbar)</h6>
				<ul id="assigned-routes" class="list-unstyled sortdrag">
					@foreach($routeGroup->routes as $route)
						<li data-id="{{ $route->id }}">{{ $route->name }}</li>
					@endforeach
				</ul>
			</div>

			<div>
				<h6>Verfügbare Routen</h6>
				<ul id="available-routes" class="list-unstyled sortdrag">
					@foreach($availableRoutes as $route)
						<li data-id="{{ $route->id }}">{{ $route->name }}</li>
					@endforeach
				</ul>
			</div>
		</div>

		<button class="btn btn-primary" id="save-sequence-btn">Reihenfolge speichern</button>
--}}
    </div>
@endsection

{{--
@push('inline-scripts')
<script>
	$(document).ready(() => {
		const assignedList = document.getElementById('assigned-routes'),
			availableList = document.getElementById('available-routes');

		// Beide Listen für Drag & Drop verbinden
		new Sortable(assignedList, {
			group: 'routes-group',
			animation: 150
		});

		new Sortable(availableList, {
			group: 'routes-group',
			animation: 150
		});

		// Beim Klick auf Speichern: IDs der linken Liste in aktueller Reihenfolge auslesen
		document.getElementById('save-sequence-btn').addEventListener('click', () => {
			const items = assignedList.querySelectorAll('li');

			// Array mit IDs in der exakten DOM-Reihenfolge erstellen
			const routeIds = Array.from(items).map(item => item.dataset.id);

			fetch("{{ route('admin.route-groups.sync-routes', $routeGroup) }}", {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': '{{ csrf_token() }}'
				},
				body: JSON.stringify({ routes: routeIds })
			})
				.then(response => response.json())
				.then(data => alert('Gespeichert!'));
		});
	})
</script>
@endpush
--}}
