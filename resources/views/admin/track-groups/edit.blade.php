@extends('layouts.default')

@push('styles')
    <style>
		ul.sortdrag {
			min-width: 400px;
			min-height: 500px;
			overflow-y: scroll;
		}
		ul.sortdrag li {
			padding: 5px 10px;
			margin: 2px 5px;
			_line-height: 1.0;
			border: 1px solid #ccc;
			border-radius: 10px;
			font-size: 0.8rem;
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
		ul#available-items li {
			font-size: 0.8rem;
			cursor: move;
		}
	</style>
@endpush

@section('main')
	<div class="container-fluid w-100 m-3">
		<x-btn-back route="{{ route('admin.track-groups.index') }}" />
		<div class="row">
			<div class="col-sm-12 col-lg-4">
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
			<div class="col-sm-12 col-lg-8">
				<p class="text-info">Track-Sequenzen (Reihenfolge der Touren)</p>
				<div style="display: flex; gap: 2rem;">
					<div>
						<h6>Tracks in der Gruppe (Sortierbar)</h6>
						<ul id="assigned-items" class="list-unstyled sortdrag">
							@foreach($trackGroup->tracks as $item)
								<li data-id="{{ $item->id }}">{{ $item->name }}</li>
							@endforeach
						</ul>
					</div>

					<div>
						<h6>Verfügbare Tracks</h6>
						<ul id="available-items" class="list-unstyled sortdrag">
							@foreach($availableTracks as $id => $name)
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
			group: 'tracks-group',
			animation: 150
		});

		new Sortable(availableList, {
			group: 'tracks-group',
			animation: 150
		});

		// Beim Klick auf Speichern: IDs der linken Liste in aktueller Reihenfolge auslesen
		document.getElementById('save-sequence-btn').addEventListener('click', () => {
			const items = assignedList.querySelectorAll('li');

			// Array mit IDs in der exakten DOM-Reihenfolge erstellen
			const ids = Array.from(items).map(item => item.dataset.id);
			fetch("{{ route('admin.track-groups.sync-items', $trackGroup) }}", {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-CSRF-TOKEN': '{{ csrf_token() }}'
				},
				body: JSON.stringify({ tracks: ids })
			})
				.then(response => response.json())
				.then(data => alert('Gespeichert!'));
		});
	})
</script>
@endpush

