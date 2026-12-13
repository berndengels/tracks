<template>
	<div>
		<div class="controls">
			<div class="row">
				<div class="col">
					<select class="form-select" v-model="group">
						<option v-for="item in groups" :key="item.id" :value="item.id" v-html="item.name" />
					</select>
				</div>
				<div class="col">
					<input class="form-control" type="text" v-model="name" />
				</div>
				<div class="col">
					<textarea class="form-control" v-model="desc" rows="3" />
				</div>
			</div>
			<div class="row float-end">
				<div class="col-12">
					<button class="btn btn-sm btn-primary" @click="startDrawing" :disabled="isDrawing">Route zeichnen</button>
					<button class="btn btn-sm btn-primary ms-3" @click="undo" :disabled="!canUndo">Rückgängig (Undo)</button>
					<button class="btn btn-sm btn-primary ms-3" @click="saveRoute" :disabled="routePoints.length < 2">Speichern</button>
				</div>
			</div>
		</div>
		<div class="header bg-dark text-light p-2">
			<div v-if="distanceTotal">
				<span v-html="distanceTotal.km + ' km'"></span>
				<span class="ms-3" v-html="distanceTotal.nm + ' nm'"></span>
			</div>
		</div>
		<div id="map" ref="mapContainer"></div>
	</div>
</template>

<script setup>
import {ref, computed, onMounted, watch, onUnmounted} from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css'
import '@geoman-io/leaflet-geoman-free';
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css';
import "leaflet.nauticscale/dist/leaflet.nauticscale";
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';
import "leaflet.measurecontrol";
//import 'leaflet.measurecontrol/images/measure-control.png'
import { calculateLegData } from '@/utils/nautical';
import axios from 'axios';
import { isMobile } from "@basitcodeenv/vue3-device-detect";

let map = null,
	allLatLngs = [],
	activePolyline = null,
	legLabelsLayer = null;

const props = defineProps([
		'northEast',
		'southWest',
		'zoom',
		'maxZoom',
		'groups'
	]),
	API_URL = '/api/routes',
	groups = JSON.parse(props.groups),
	isDrawing = ref(false),
	routePoints = ref([]),
	history = ref([]),
	group = ref(null),
	name = ref(null),
	desc = ref(null),
	distanceTotal = ref(null),
	mapContainer = ref(null),
	canUndo = computed(() => {
		return isDrawing.value ? true : history.value.length > 1;
	}),
	startDrawing = () => {
		if (!map) return; // Sicherheits-Check, falls Map noch nicht bereit ist

		if (activePolyline) {
			map.removeLayer(activePolyline);
			activePolyline = null;
		}

		ensureLabelsLayer();
		legLabelsLayer?.clearLayers(); // Optional Chaining verhindert den TypeError

		routePoints.value = [];
		history.value = [];
		isDrawing.value = true;

		map.pm.enableDraw('Line', {
			snappable: false,
			allowSelfIntersection: true,
			templineStyle: { color: '#0055ff' },
			hintlineStyle: { color: '#0055ff', dashArray: [5, 5] },
		})
	},
	attachLayerEvents = (layer) => {
		// Aktualisiert Labels sowohl beim Loslassen als auch LIVE während des Ziehens eines Vertex!
		layer.on('pm:markerdrag', () => renderLegLabels(layer.getLatLngs()))
		layer.on('pm:edit', () => syncPointsFromLayer(true))
	},
	syncPointsFromLayer = (saveToHistory = false) => {
		if (!activePolyline) return;

		const latLngs = activePolyline.getLatLngs(),
			formatted = latLngs.map((ll) => ({ lat: ll.lat, lng: ll.lng }));

		routePoints.value = formatted;
		renderLegLabels(latLngs);

		if (saveToHistory) {
			history.value.push(JSON.parse(JSON.stringify(formatted)));
		}
	},
	undo = () => {
		if (isDrawing.value) {
			map.pm.Draw.Line._removeLastVertex()
			return
		}

		if (history.value.length > 1) {
			history.value.pop();
			const previousState = history.value[history.value.length - 1];

			allLatLngs.pop()
			caculateDistance(allLatLngs)

			routePoints.value = JSON.parse(JSON.stringify(previousState));
			activePolyline.setLatLngs(routePoints.value);
			renderLegLabels(routePoints.value); // Labels auch beim Undo aktualisieren!

			activePolyline.pm.disable();
			activePolyline.pm.enable();
		}
	},
	renderLegLabels = (latLngs) => {
		ensureLabelsLayer();
		if (!legLabelsLayer) return;

		legLabelsLayer.clearLayers();
		if (!latLngs || latLngs.length < 2) return;

		for (let i = 0; i < latLngs.length - 1; i++) {
			const { distanceNm, bearing, midPoint } = calculateLegData(latLngs[i], latLngs[i + 1]);

			// Sehr kurze Segmente (< 0.05 NM) beim Klicken ausblenden, um Flackern zu vermeiden
			if (parseFloat(distanceNm) < 0.05) continue;

			const labelIcon = L.divIcon({
				className: 'nautical-leg-label',
				html: `<div>${bearing}° <span class="sep">|</span> ${distanceNm} NM</div>`,
				iconSize: null,
			});

			L.marker(midPoint, {
				icon: labelIcon,
				interactive: false, // Wichtig: Klicks gehen durch das Label auf die Karte!
			}).addTo(legLabelsLayer);
		}
	},
	ensureLabelsLayer = () => {
		if (!legLabelsLayer && map) {
			legLabelsLayer = L.layerGroup().addTo(map);
		}
	},
	handleDistance = ({latlng}) => {
		allLatLngs.push(latlng)
		caculateDistance(allLatLngs)
	},
	caculateDistance = (arr) => {
		if(allLatLngs.length > 0) {
			let sumKm = 0, sumNm = 0;
			for (let i = 0; i < arr.length - 1; i++) {
				sumKm += parseFloat(calculateLegData(arr[i], arr[i + 1]).distanceKm);
				sumNm += parseFloat(calculateLegData(arr[i], arr[i + 1]).distanceNm);
			}
			distanceTotal.value = {
				nm: (sumNm).toFixed(1),
				km: (sumKm).toFixed(1)
			}
		} else {
			distanceTotal.value = null
		}
	},
	saveRoute = async () => {
		try {
			const response = await axios.post(API_URL, {
				name: name.value,
				desc: desc.value,
				group_id: group.value,
				points: routePoints.value
			});
			alert('Route gespeichert! ID: ' + response.data.id);
		} catch (error) {
			console.error('Fehler beim Speichern:', error);
		}
	};

onMounted(() => {
	const bounds = L.latLngBounds(props.northEast, props.southWest);
	let config = {
			center: bounds.getCenter(),
			zoom: props.zoom,
			maxZoom: props.maxZoom,
			zoomControl: true,
		},
		extend = {
			scrollWheelZoom: false,  // Mausrad & Touchpad-Scrollen deaktiviert
			touchZoom: false,        // Touch- & Trackpad-Pinch deaktiviert
			doubleClickZoom: false,  // Zoom per Doppelklick deaktiviert
			boxZoom: false,          // Zoom per Shift + Maus-Ziehen deaktiviert
			keyboard: false
		};

	if(! isMobile) {
		config = {
			...config,
			...extend
		};
	}

	map = L.map(mapContainer.value, config)
	map.fitBounds(bounds)

	const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.de/tiles/osmde/{z}/{x}/{y}.png', {
		attribution: '&copy; OpenStreetMap contributors',
		zIndex: 1
	}).addTo(map)

	const openSeaMapLayer = L.tileLayer('https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', {
		attribution: '&copy; <a href="http://www.openseamap.org">OpenSeaMap</a>',
		zIndex: 100
	}).addTo(map)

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
	}).addTo(map)

	L.control.scalenautic({
		imperial: false,
		nautic: true
	}).addTo(map)

	// Wenn Linie fertig gezeichnet wurde
	map.on('pm:create', (e) => {
		isDrawing.value = false
		activePolyline = e.layer

		// Edit-Modus direkt aktivieren, damit Punkte verschoben werden können
		activePolyline.pm.enable({ allowSelfIntersection: true })

		syncPointsFromLayer(true)
		attachLayerEvents(activePolyline);
	});
	// 1. LIVE-VORSCHAU WÄHREND DES ZEICHNENS
	map.on('pm:drawstart', ({ workingLayer }) => {
		workingLayer.on("pm:vertexadded", handleDistance )

		const updatePreview = (mouseEvent) => {
			const currentLatLngs = workingLayer.getLatLngs();
			if (currentLatLngs.length === 0) return;

			// Bestehende Punkte + aktuelle Mausposition kombinieren
			const previewPoints = mouseEvent?.latlng
				? [...currentLatLngs, mouseEvent.latlng]
				: currentLatLngs;

			renderLegLabels(previewPoints);
		};

		map.on('mousemove', updatePreview);
		workingLayer.on('pm:vertexadded', () => updatePreview());
		workingLayer.on('pm:vertexremoved', () => updatePreview());

		// Listener wieder aufräumen, wenn Zeichnen beendet/abgebrochen wird
		map.once('pm:drawend', () => {
			map.off('mousemove', updatePreview);
		});
	});
});
onUnmounted(() => {
	if(map) {
		map.off()
		map.remove()
		// Listener sauber entfernen
		map.off('pm:drawstart', onDrawStart)
		map.off('pm:drawend', onDrawEnd)
		map.off('pm:globaleditmodetoggled', onEditToggle)
		map.off('pm:globalremovalmodetoggled', onRemovalToggle)
	}
})

</script>

<style lang="scss">
#map {
	height: 100vh;
	width: 100%;
	margin: 0;
}
.controls {
	.row {
		.col {
			textarea {
				&.form-control {
					min-height: 100px;
				}
			}
		}
	}
}
.leaflet-control-draw-measure {
	background-image: url("/images/measure-control.svg");
	background-repeat: no-repeat;
	background-size: cover;
}
/* Wichtig: Nicht 'scoped', da Leaflet DivIcons außerhalb des Vue-Scopes im DOM einhängt */
.nautical-leg-label div {
	position: relative;
	transform: translate(-50%, -50%); /* Zentriert das Label unabhängig von der Textlänge */
	display: inline-block;
	background: rgba(15, 23, 42, 0.85);
	color: #f8fafc;
	font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
	font-size: 11px;
	font-weight: 600;
	padding: 2px 6px;
	border-radius: 4px;
	border: 1px solid rgba(255, 255, 255, 0.25);
	white-space: nowrap;
	box-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}
.nautical-leg-label .sep {
	color: #38bdf8;
	margin: 0 2px;
}
.header {
	height: 50px;
	vertical-align: middle;
	span {
		line-height: 50px;
	}
}
</style>