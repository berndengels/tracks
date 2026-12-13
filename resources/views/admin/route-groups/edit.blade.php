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
		ul#assigned-items {
			border: 2px dashed #ccc;
		}
		ul#assigned-items li {
			cursor: move;
		}
		ul#available-items {
			border: 1px solid #ccc;
		}
	</style>
@endpush

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.route-groups.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-4">
				<x-form method="post" class="d-inline-flex" :action="route('admin.route-groups.update', $routeGroup)" class="w-100 mt-3">
					@method('put')
					@bind($routeGroup)
					<x-form-input type="number" min="2000" max="2100" step="1" floating class="mt-3" name="year" label="Jahr" />
					<x-form-input floating class="mt-3" name="name" label="Name" />
					<x-form-textarea floating class="mt-3" name="desc" label="Beschreibung" />
					@endbind
                    <x-form-submit class="btn-sm btn-primary mt-3" icon="fas fa-save">Speichern</x-form-submit>
				</x-form>
			</div>
			<div class="col-sm-12 col-lg-8">
				<p class="text-info">Route-Sequenzen (Reihenfolge der Touren)</p>
				<div style="display: flex; gap: 2rem;">
					<!-- LINKE LISTE: Zugewiesene Routen (Ziel) -->
					<div>
						<h6>Routen in der Gruppe (Sortierbar)</h6>
						<ul id="assigned-items" class="list-unstyled sortdrag">
							@foreach($routeGroup->routes as $item)
								<li data-id="{{ $item->id }}">{{ $item->name }}</li>
							@endforeach
						</ul>
					</div>
					<!-- RECHTE LISTE: Verfügbare Routen (Quelle) -->
					<div>
						<h6>Verfügbare Routen</h6>
						<ul id="available-items" class="list-unstyled sortdrag">
							@foreach($availableRoutes as $id => $name)
								<li data-id="{{ $id }}">{{ $name }}</li>
							@endforeach
						</ul>
					</div>
				</div>
			</div>
		</div>
		<button class="btn btn-primary" id="save-sequence-btn">Reihenfolge speichern</button>
    </div>
@endsection

@push('inline-scripts')
<script>
	$(document).ready(() => {
		const assignedList = document.getElementById('assigned-items'),
			availableList = document.getElementById('available-items');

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
			const ids = Array.from(items).map(item => item.dataset.id);

			fetch("{{ route('admin.route-groups.sync-items', $routeGroup) }}", {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': '{{ csrf_token() }}'
				},
				body: JSON.stringify({ routes: ids })
			})
				.then(response => response.json())
				.then(data => alert('Gespeichert!'));
		});
	})
</script>
@endpush