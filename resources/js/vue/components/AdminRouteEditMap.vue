<template>
	<div class="map-wrapper">
		<!-- Deine Steuerungs-Buttons -->
		<div class="editor-controls">
			<button class="btn btn-sm btn-primary" @click="toggleEditMode">
				{{ isEditMode ? 'Bearbeitung beenden' : 'Route bearbeiten' }}
			</button>
			<button class="btn btn-sm btn-primary" :disabled="!canUndo" @click="undo">
				Rückgängig ({{ history.length - 1 }})
			</button>
			<span v-if="isSaving">Speichert...</span>
		</div>
		<!-- Der Map-Container für L.map('map') -->
		<div id="map" ref="mapContainer"></div>
	</div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import L from 'leaflet';
import '@geoman-io/leaflet-geoman-free';
import axios from 'axios';
import 'leaflet/dist/leaflet.css';
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css';
import "leaflet.nauticscale/dist/leaflet.nauticscale";
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';
import "leaflet.measurecontrol";
import { VueSpinnerHourglass } from 'vue3-spinners';

const props = defineProps([
		'route',
		'northEast',
		'southWest',
		'center',
		'zoom',
		'maxZoom',
	]),
	API_URL = '/api/routes/' + props.route.id,
	API_DATA_URL = '/api/route-points/',
	paneName = 'trackPointPane',
	mapContainer = ref(null),
	isEditMode = ref(false),
	isSaving = ref(false),
	// Verlauf für die Undo-Funktion (speichert Arrays von [lat, lng]-Paaren)
	history = ref([]),
	canUndo = computed(() => history.value.length > 1);

let map = null,
	currentLineLayer = null,
	originalProperties = {},
	saveTimeout = null,
	rawResponseWrapper = null,
	isRestoring = false; // Verhindert Endlosschleifen beim Zurücksetzen

// Hilfsfunktion: Aktuelle Koordinaten als saubere Kopie auslesen
function getCurrentCoords() {
	if (!currentLineLayer) return [];
	return currentLineLayer.getLatLngs().map((latlng) => [latlng.lat, latlng.lng]);
}

// Hilfsfunktion: Koordinaten auf die Karte anwenden & Geoman-Marker neu zeichnen
function applyCoordsToLayer(coords) {
	isRestoring = true;
	currentLineLayer.setLatLngs(coords);

	// Wichtig: Wenn der Edit-Modus aktiv ist, muss Geoman die Anfasser (Marker) neu positionieren
	if (isEditMode.value) {
		currentLineLayer.pm.disable();
		enableLineEdit();
	}
	isRestoring = false;
}

// 1. Route vom Backend laden
async function loadLineString() {
	try {
		const response = await axios.post(API_URL, {
			southWest: {lat: props.southWest[0], lng: props.southWest[1]},
			northEast: {lat: props.northEast[0], lng: props.northEast[1]},
			zoom: map.getZoom(),
		})
		const data = response.data;

		rawResponseWrapper = data;

		if (currentLineLayer) {
			map.removeLayer(currentLineLayer);
			currentLineLayer = null;
		}

		// WICHTIG: Dein Backend liefert das Feature direkt unter `data.features` (als Objekt, nicht als Array)
		const feature = Array.isArray(data.features) ? data.features : data.features;

		if (!feature || !feature.geometry) {
			console.error('Kein gültiges Feature in der Antwort gefunden:', data);
			return;
		}

		// Metadaten (id: 4, name: "Zinnowitz", points: [...]) sichern
		originalProperties = feature.properties || {};

		// Direkt das innere Feature an L.geoJSON übergeben!
		const geoJsonGroup = L.geoJSON(feature, {
			style: { color: '#2563eb', weight: 5 }
		});

		const layers = geoJsonGroup.getLayers();

		console.info('layers', layers)

		if (layers && layers.length > 0) {
			currentLineLayer = layers[0];
			currentLineLayer.addTo(map);

			currentLineLayer.on('pm:enable', () => { isEditMode.value = true; });
			currentLineLayer.on('pm:disable', () => { isEditMode.value = false; });
			currentLineLayer.on('pm:vertexremoved', handleVertexRemoved);
			currentLineLayer.on('pm:edit', handleLineEdited);

			history.value = [getCurrentCoords()];
			map.fitBounds(currentLineLayer.getBounds());
		}
	} catch (error) {
		console.error('Fehler beim Laden:', error);
	}
}

// 2. Prüfen, ob ein innerer Punkt gelöscht wurde -> sofort blockieren!
function handleVertexRemoved(e) {
	if (isRestoring) return;

	// Zustand VOR dem Löschvorgang aus der History holen
	const previousCoords = history.value[history.value.length - 1];
	const deletedIndex = e.indexPath[0]; // Position des gelöschten Punktes in der alten Liste
	const lastIndex = previousCoords.length - 1;

	const isFirstOrLast = deletedIndex === 0 || deletedIndex === lastIndex;
	const hasEnoughPointsLeft = previousCoords.length > 2;

	// Wenn es ein innerer Punkt war ODER weniger als 2 Punkte übrig blieben -> rückgängig machen!
	if (!isFirstOrLast || !hasEnoughPointsLeft) {
		applyCoordsToLayer(previousCoords);
	}
}

// 3. Erfolgreiche Änderung in History aufnehmen und Speichern anstoßen
function handleLineEdited() {
	if (isRestoring) return;

	const newCoords = getCurrentCoords();
	const lastSavedCoords = history.value[history.value.length - 1];

	// Nur speichern, wenn sich die Koordinaten wirklich geändert haben
	if (JSON.stringify(newCoords) !== JSON.stringify(lastSavedCoords)) {
		history.value.push(newCoords);
		triggerDebouncedSave();
	}
}

// 4. Undo-Funktion für den Vue-Button
function undo() {
	if (!canUndo.value || !currentLineLayer) return;

	// Aktuellen Zustand entfernen und den vorherigen laden
	history.value.pop();
	const previousCoords = history.value[history.value.length - 1];

	applyCoordsToLayer(previousCoords);
	triggerDebouncedSave();
}

// 5. Debounced Backend-Speicherung
function triggerDebouncedSave() {
	if (saveTimeout) clearTimeout(saveTimeout);
	saveTimeout = setTimeout(() => saveToBackend(), 800);
}

// 2. Geänderte Route wieder im exakten Backend-Format speichern
async function saveToBackend() {
	if (!currentLineLayer || isSaving.value) return;

	const updatedFeature = currentLineLayer.toGeoJSON();
	if (updatedFeature.geometry.coordinates.length < 2) return;

	// Alle ursprünglichen Properties (inkl. id, name, desc, points) beibehalten
	updatedFeature.properties = { ...originalProperties };

	// Wieder in das exakte Format deines Backends verpacken
	const payload = {
		type: 'FeatureCollection',
		name: rawResponseWrapper?.name || 'Routen-Planung',
		features: updatedFeature // Als Objekt, genau wie vom Backend geliefert
	};

	isSaving.value = true;
	console.info('payload', payload)

	try {
		await axios.put( API_DATA_URL + props.route.id, payload);
	} catch (error) {
		console.error('Fehler beim Speichern:', error);
	} finally {
		isSaving.value = false;
	}
}
// 6. Edit-Modus aktivieren/deaktivieren
function enableLineEdit() {
	currentLineLayer.pm.enable({
		hideMiddleMarkers: true,
		removeVertexOn: 'contextmenu',
	});
}

function toggleEditMode() {
	if (!currentLineLayer) return;
	if (isEditMode.value) {
		currentLineLayer.pm.disable();
	} else {
		enableLineEdit();
	}
}

onMounted(async () => {
	map = L.map(mapContainer.value, {
		zoom: props.zoom,
		maxZoom: props.maxZoom,
		center: props.center,
	});
	const bounds = L.latLngBounds(props.northEast, props.southWest);
	map.fitBounds(bounds);

	const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.de/tiles/osmde/{z}/{x}/{y}.png', {
		attribution: '&copy; OpenStreetMap contributors',
		zIndex: 1
	}).addTo(map)

	const openSeaMapLayer = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
		attribution: '&copy; <a href="http://www.openseamap.org">OpenSeaMap</a>',
		zIndex: 100
	}).addTo(map)

	// Z-Index höher als markerPane (600) setzen, z.B. 650 (aber unter Popups, die bei 700 liegen)
	map.createPane(paneName);

	L.control.layers(
		{'OpenStreetMap': osmLayer},
		{'Seezeichen (OpenSeaMap)': openSeaMapLayer},
		{ position: 'topright' }
	).addTo(map)

	L.Control.measureControl({
		handler: {
			multiDistance: true,
			metric: false,
			imperial: false,
			nauticalMiles: true
		}
	}).addTo(map);

	L.control.scalenautic({
		imperial: false,
		nautic: true
	}).addTo(map);

	await loadLineString();
});

onUnmounted(() => {
	if (saveTimeout) clearTimeout(saveTimeout);
	if (map) {
		map.off();
		map.remove();
	}
});
</script>

<style scoped lang="scss">
.map-wrapper {
	display: block;
	position: absolute;
	width: 100%;
	height: 100vh;

	#map {
		width: 100%;
		height: 100vh;
		margin: 0;
	}
	.editor-controls {
		position: absolute;
		top: 12px;
		right: 70px;
		z-index: 1000; /* Wichtig: muss über den Leaflet-Karten-Layern (z-index ~400) liegen */
		background: transparent;
		padding: 8px 12px;
//		border-radius: 6px;
//		box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
		display: flex;
		gap: 8px;
		align-items: center;
	}
}
</style>