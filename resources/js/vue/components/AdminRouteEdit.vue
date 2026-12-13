<template>
    <div>
        <div id="sailing-app" class="bg-dark text-light w-full">
            <div v-if="featureName" class="collection-header row w-full">
                <div class="col-7 float-start ms-0">
                    <div class="d-inline-block">
                        <strong>{{ featureName }} ({{ allWaypoints.length }} Wegpunkte)</strong>
                    </div>
	                <button class="btn btn-primary ms-5" type="button"
	                        data-bs-toggle="offcanvas"
	                        data-bs-target="#offcanvasDark"
	                        aria-controls="offcanvasDark">
		                Daten öffnen
	                </button>
                </div>
                <div class="col-3 float-end">
                    <div v-if="duration" class="text-end me-3">
                        <span>Gesamtdistanz Törn: {{ totalDistanceNM }} NM<br></span>
                        <span class="text-light align-middle fa-align-right ms-3 fs-6">Duration: {{ duration }} sec</span>
                    </div>
                </div>
            </div>

            <div v-if="errorMsg" class="error-banner m-3 p-3">
                <span v-html="errorMsg"></span>
            </div>

            <div v-if="errorResponse" class="error-banner justify-content-center m-3">
                <table class="table table-sm align-self-center">
                    <tr v-for="(val, key) in errorResponse" :key="key">
                        <th v-html="key" />
                        <td v-html="val" />
                    </tr>
                </table>
            </div>

	        <div class="offcanvas offcanvas-start show text-bg-dark"
	             tabindex="-1"
	             id="offcanvasDark"
	             ref="myOffcanvas"
	             :data-bs-scroll="true"
	             :data-bs-backdrop="false"
	             aria-labelledby="offcanvasDarkLabel">
		        <div class="offcanvas-header">
			        <h5 class="offcanvas-title" id="offcanvasDarkLabel">Offcanvas</h5>
			        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
		        </div>
		        <div class="offcanvas-body">
			        <form enctype="multipart/form-data" @submit.prevent="save">
				        <div>
					        <label class="form-label" for="group_id">Route Gruppe</label>
					        <select class="form-control" v-model="form.group_id" id="group_id">
						        <option v-for="item in groups" :key="item.id" :value="item.id" v-html="item.name" />
					        </select>
				        </div>
				        <div>
					        <label class="form-label" for="name">Name</label>
					        <input class="form-control" v-model="form.name" id="name" />
				        </div>
				        <div>
					        <label class="form-label" for="desc">Beschreibung</label>
					        <textarea class="form-control" v-model="form.desc" id="desc"></textarea>
				        </div>
				        <div>
					        <label class="btn cursor-pointer" for="gpx">GPX-Datei</label>
					        <input id="gpx" type="file" name="gpx" />
				        </div>
				        <div class="float-end">
					        <input type="submit" class="btn btn-outline-light mt-2" value="Speichern" />
				        </div>
			        </form>
		        </div>
	        </div>

	        <div v-if="isLoading" id="loader" class="d-flex justify-content-center align-items-center min-vh-100">
		        <div class="text-danger">Lade Daten <VueSpinnerHourglass color="red" size="50" margin="auto"/></div>
	        </div>
	        <div id="map" ref="mapContainer"></div>
        </div>
    </div>
</template>

<script setup>
import {isMobile} from "@basitcodeenv/vue3-device-detect";

const $ = require('jquery')
import {ref, computed, watch, watchEffect, onMounted, onUnmounted, useTemplateRef, toRaw} from 'vue'
import axios from 'axios'
import L from 'leaflet'
import 'leaflet/dist/leaflet.css'
import "leaflet.nauticscale/dist/leaflet.nauticscale";
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';
import "leaflet.measurecontrol";
import { VueSpinnerHourglass } from 'vue3-spinners';
import '@geoman-io/leaflet-geoman-free';
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css';
import moment from "moment";

moment.locale('de');
moment.locale('de_DE');

const props = defineProps([
		'route',
        'northEast',
        'southWest',
        'center',
        'zoom',
        'maxZoom',
		'groups',
		'userId'
    ]),
    API_URL = '/api/routes/' + props.route.id,
	API_POINT_URL = '/api/route-points/',
    startTime = moment(),
    // Reaktive Zustände
	offcanvasEl = useTemplateRef('myOffcanvas'),
    duration = ref(null),
    featureName = ref(''),
    routeFeature = ref(null),
	geoJsonType = ref(null),
    isLoading = ref(true),
    totalDistanceNM = ref('0.00'),
    mapData = ref(null),
    errorMsg = ref(null),
    errorResponse = ref(null),
    mapContainer = ref(null),
    geoJsonOutput = ref(null),
    segmentCount = ref(0),
    averageSpeedKnots = ref(5.0),
    allWaypoints = ref([]),
	controlMode = ref(null),
	isEditMode = ref(false),
	isSaving = ref(false),
	// Verlauf für die Undo-Funktion (speichert Arrays von [lat, lng]-Paaren)
	history = ref([]),
	form = ref({
		name: props.route.name,
		desc: props.route.desc,
		gpx: File,
	}),
	canUndo = computed(() => history.value.length > 1),
    paneName = 'trackPointPane';

let map = null,
    geoJsonLayer = null,
	isAutoHealing = false,
	layerGroup = null,
    segments = [],
    waypointMarkers = [],
	routeLayer = null,
	currentLineLayer = null,
	originalProperties = {},
	saveTimeout = null,
	isRestoring = false,
	offcanvasWidth = "395px";

// --- API-Request per Axios-GET ---
const apiDelete = async (ID) => {
		const resp = await axios.delete(API_POINT_URL + ID)
		if(resp && resp.data) {
			if(resp.data.error) {
				errorResponse.value = resp.data.error
				console.error(resp.data.error)
			} else {
				isLoading.value = false
				return resp.data.id
			}
		} else {
			errorMsg.value = 'Fehler beim Löschen!'
		}
		return null
	},
	fetchApi = async () => {
        errorMsg.value = null

        try {
            const resp = await axios.get(API_URL)
            if(resp && resp.data) {
                if(resp.data.error) {
                    errorResponse.value = resp.data.error
                    console.error(resp.data.error)
                } else {
                    mapData.value = resp.data
					form.value.group_id = mapData.value.properties.group?.id ?? null
                    featureName.value = mapData.value.properties.name
	                geoJsonType.value = mapData.value.type
                    setData()
                    isLoading.value = false
                }
            } else {
                errorMsg.value = 'Fehler: keine Daten erhalten!'
            }
            const endTime = moment()
            duration.value = endTime.diff(startTime, 'seconds').toLocaleString()
        } catch (err) {
            errorMsg.value = err
            console.error(err)
        } finally {
            isLoading.value = false
        }
    },
    createSegmentsFromGeoJson = (geoJson) => {
        // Koordinaten extrahieren (unterstützt LineString & MultiLineString)
        let coords = [];
		if('FeatureCollection' === geoJsonType.value) {
			geoJson.forEach(geoJsonItem => {
				if (geoJsonItem.geometry.type === 'LineString') {
					coords = geoJsonItem.geometry.coordinates;
				} else if (geoJsonItem.geometry.type === 'MultiLineString') {
					coords = geoJsonItem.geometry.coordinates.flat();
				}

				// Für je zwei aufeinanderfolgende Punkte ein eigenes Segment erstellen
				for (let i = 0; i < coords.length - 1; i++) {
					const start = [coords[i][1], coords[i][0]],     // [Lat, Lng]
						end = [coords[i + 1][1], coords[i + 1][0]]; // [Lat, Lng]

					addSegmentLayer([start, end]);
				}
			})
		} else {
			if (geoJson.geometry.type === 'LineString') {
				coords = geoJson.geometry.coordinates;
			} else if (geoJson.geometry.type === 'MultiLineString') {
				coords = geoJson.geometry.coordinates.flat();
			}

			// Für je zwei aufeinanderfolgende Punkte ein eigenes Segment erstellen
			for (let i = 0; i < coords.length - 1; i++) {
				const start = [coords[i][1], coords[i][0]],     // [Lat, Lng]
					end = [coords[i + 1][1], coords[i + 1][0]]; // [Lat, Lng]
				addSegmentLayer([start, end]);
			}
		}
    },
    addSegmentLayer = (latlngs) => {
        const segment = L.polyline(latlngs, { color: '#0284c7', weight: 4 }),
	        lat = latlngs[0].lat,
		    lng = latlngs[0].lng;

//		segment.data = mapData.value.properties.points.find(p => p.latlng.lat === lat && p.latlng.lng === lng)
//	    segment.data = mapData.value.find(feature => feature.properties.points.find(p => p.latlng.lat === lat && p.latlng.lng === lng))
	    segment.data = mapData.value
		segment.addTo(map)
	    segments.push(segment);

        // Wenn ein Punkt gezogen wird -> Nachbar-Segment mitziehen!
        segment.on('pm:markerdrag', (e) => syncConnectedSegments(segment));
        segment.on('pm:edit', () => {
            syncConnectedSegments(segment);
            updateRouteData();
        });

        // Wenn ein Segment gelöscht wird -> aus Array entfernen & neu berechnen
        segment.on('pm:remove', () => {
            segments = segments.filter((s) => s !== segment);
            updateRouteData();
        });

        segment.pm.enable();
    },
    getBearing = (latlng1, latlng2) => {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const toDeg = (rad) => (rad * 180) / Math.PI;

        const lat1 = toRad(latlng1.lat);
        const lat2 = toRad(latlng2.lat);
        const dLon = toRad(latlng2.lng - latlng1.lng);

        const y = Math.sin(dLon) * Math.cos(lat2);
        const x =
            Math.cos(lat1) * Math.sin(lat2) -
            Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLon);

        const brng = toDeg(Math.atan2(y, x));
        return Math.round((brng + 360) % 360);
    },
    updateSegmentLabel = (segment) => {
        const pts = segment.getLatLngs();
        if (pts.length < 2) return;

        let segMeters = 0;
        for (let i = 0; i < pts.length - 1; i++) {
            segMeters += pts[i].distanceTo(pts[i + 1]);
        }
        const nm = (segMeters / 1852).toFixed(1);
        // Kurs vom Start- zum Endpunkt des Segments
        const course = String(getBearing(pts[0], pts[pts.length - 1])).padStart(3, '0');

        const labelContent = `${nm} NM · ${course}°`;

        if (!segment.getTooltip()) {
            segment.bindTooltip(labelContent, {
                permanent: true,
                direction: 'center',
                className: 'nautical-leg-label'
            });
        } else {
            segment.setTooltipContent(labelContent);
        }
    },
    createSegmentLayer = (latlngs, insertIndex = null) => {
	    const lat = latlngs[0].lat,
		    lng = latlngs[0].lng,
		    segment = L.polyline(latlngs, {
			    color: '#0284c7',
			    weight: 5,       // Etwas breiter für leichteres MouseOver
			    opacity: 0.85
		    });

	    segment.data = mapData.value.properties.points.find(p => p.latlng.lat === lat && p.latlng.lng === lng)
        segment.addTo(map);

        if (insertIndex !== null) {
            segments.splice(insertIndex, 1, segment);
        } else {
            segments.push(segment);
        }

        // Visuelles Feedback beim Hovern über die Linie
        segment.on('mouseover', () => segment.setStyle({ color: '#f00', weight: 8 }));
        segment.on('mouseout', () => segment.setStyle({ color: '#0284c7', weight: 5 }));

        // Live-Update beim Ziehen eines Wegpunkts
        segment.on('pm:markerdrag', () => {
            syncConnectedSegments(segment);
        });

        // Wenn ein Punkt abgesetzt oder durch Mittelpunkts-Ziehen ein neuer Punkt eingefügt wurde
        segment.on('pm:edit', () => {
            handleSegmentSplitIfNeeded(segment);
            syncConnectedSegments(segment);
            updateRouteData();
        });

        // Wenn ein Segment per Lösch-Tool entfernt wird -> Lücke schließen!
        segment.on('pm:remove', (v) => {
//            if (isAutoHealing) return;

            const idx = segments.indexOf(segment);
            if (idx === -1) return;

            const hasPrev = idx > 0,
                hasNext = idx < segments.length - 1;

            let bridgeStart = null;
            let bridgeEnd = null;

            if (hasPrev && hasNext) {
                const prevPts = segments[idx - 1].getLatLngs(),
                    nextPts = segments[idx + 1].getLatLngs();
                bridgeStart = prevPts[prevPts.length - 1];
                bridgeEnd = nextPts[0];
            } else if (!hasPrev || !hasNext) {
	            apiDelete(segment.data.id)
            }

            segments.splice(idx, 1);

            if (bridgeStart && bridgeEnd) {
	            createSegmentLayer([bridgeStart, bridgeEnd], idx)
	            storeWaypointData()
				console.info('ridgeStart', bridgeStart)
	            console.info('bridgeEnd', bridgeEnd)
            }

            updateRouteData();
        });

        segment.pm.enable();

        return segment;
    },
    // Falls der Nutzer den Mittelpunkt eines Segments zieht, entsteht eine Polyline mit > 2 Punkten.
    // Diese teilen wir sauber wieder in zwei einzelne Segmente auf, damit jedes sein eigenes Label bekommt.
    // Hält verbundene Wegpunkte und Labels beim Ziehen synchron
    syncConnectedSegments = (changedSegment) => {
        const idx = segments.indexOf(changedSegment);
        if (idx === -1) return;

        const currentPoints = changedSegment.getLatLngs(),
            newStart = currentPoints[0],
            newEnd = currentPoints[currentPoints.length - 1];

        if (idx > 0) {
            const prevSegment = segments[idx - 1];
            const prevPoints = prevSegment.getLatLngs();
            prevPoints[prevPoints.length - 1] = newStart;
            prevSegment.setLatLngs(prevPoints);

            if (prevSegment.pm.enabled()) prevSegment.pm.enable();
        }

        if (idx < segments.length - 1) {
            const nextSegment = segments[idx + 1];
            const nextPoints = nextSegment.getLatLngs();
            nextPoints[0] = newEnd;
            nextSegment.setLatLngs(nextPoints);

            if (nextSegment.pm.enabled()) nextSegment.pm.enable();
        }

        updateRouteData();
    },
    setData = () => {
        const data = mapData.value;

	    routeFeature.value = data

        renderRouteLayer(routeFeature.value)

        // Event-Listener für Änderungen an der bestehenden Linie
        routeLayer.on('pm:edit', (mode) => {
			console.info('mode', mode)
	        updateRouteData()
        });
        routeLayer.on('pm:dragend', updateRouteData);

        routeLayer.eachLayer((layer) => {
            bindLayerEvents(layer);
            // Optional: Bearbeitungsmodus direkt beim Laden aktivieren
            layer.pm.enable();
        });

        createSegmentsFromGeoJson(routeFeature.value)
//        loadFromGoeJson(routeFeature.value);

        if (segments.length > 0) {
            const group = L.featureGroup(segments);
            map.fitBounds(group.getBounds(), { padding: [40, 40] })
        }
        // Event-Listener für gelöschte Linien
        map.on('pm:remove', updateRouteData)

        // Initialen Stand einmal erfassen
        updateRouteData()
    },
    bindLayerEvents = (layer) => {
        layer.on('pm:edit', (mode) => {
	        console.info('mode', mode)
	        updateRouteData()
        });
        layer.on('pm:dragend', updateRouteData);
        // Optional: Live-Update schon während des Ziehens eines Wegpunkts!
        layer.on('pm:markerdrag', updateRouteData);
    },
    calculateNauticalMiles = (polylineLayer) => {
        const latlngs = polylineLayer.getLatLngs();
        let totalMeters = 0;

        for (let i = 0; i < latlngs.length - 1; i++) {
            totalMeters += latlngs[i].distanceTo(latlngs[i + 1]);
        }

        // 1 Seemeile = 1852 Meter
        return totalMeters / 1852;
    },
    getSegmentNM = (latlng1, latlng2) => {
        return latlng1.distanceTo(latlng2) / 1852;
    },
    handleSegmentSplitIfNeeded = (segment) => {
        const pts = segment.getLatLngs();
        if (pts.length <= 2) return;

        const idx = segments.indexOf(segment);
        if (idx === -1) return;

        isAutoHealing = true;
        map.removeLayer(segment);
        segments.splice(idx, 1);
        isAutoHealing = false;

        for (let i = 0; i < pts.length - 1; i++) {
            createSegmentLayer([pts[i], pts[i + 1]], idx + i);
        }
    },
    rebuildWaypointMarkers = (waypoints) => {
        if (!map) return;

        // Alte Marker entfernen
        waypointMarkers.forEach((m) => map.removeLayer(m));
        waypointMarkers = [];

        waypoints.forEach((latlng, idx) => {
            const wpNumber = idx + 1;

            // Benutzerdefiniertes Badge-Icon für den Wegpunkt
            const icon = L.divIcon({
                className: 'wp-badge-wrapper',
                html: `<div class="wp-badge">WP ${wpNumber}</div>`,
                iconSize: 10,
                iconAnchor: [22, -8] // Leicht unterhalb des Stützpunktes positioniert, damit der Drag-Punkt frei bleibt!
            });

            const marker = L.marker(latlng, {
                icon,
                interactive: true, // Erlaubt Hover für Koordinaten-Anzeige
                pmIgnore: true     // Wichtig: Geoman soll diesen Info-Marker nicht als editierbares Objekt behandeln
            }).addTo(map);

            // Dezimal-Koordinaten beim Hovern über den WP-Marker anzeigen
            const latStr = latlng.lat.toFixed(5);
            const lngStr = latlng.lng.toFixed(5);
            marker.bindTooltip(`<strong>WP ${wpNumber}</strong><br/>Lat: ${latStr}°<br/>Lng: ${lngStr}°`, {
                direction: 'bottom',
                offset: 0,
                className: 'nautical-hover-tooltip'
            });

            waypointMarkers.push(marker);
        });
    },
    formatLegTime = (nm) => {
        if (!averageSpeedKnots.value || averageSpeedKnots.value <= 0) return '-';

        const hrs = nm / averageSpeedKnots.value,
	        h = Math.floor(hrs),
            m = Math.round((hrs - h) * 60);

        return `${h}h ${String(m).padStart(2, '0')}m`;
    },
    storeWaypointData = async () => {
		const id = mapData.value?.properties?.id,
             resp = await axios.post(API_POINT_URL + id, {
                route_id: id,
                waypoints: allWaypoints.value
            });

        if(resp && resp.data) {
//            setData(resp.data)
        }
    },
    updateRouteData = () => {
        let totalNM = 0;
        const allWaypointsLatLng = [],
            allWaypointsGeoJson = [],
            route_id = routeFeature.value.properties.id;

        allWaypoints.value = []

	    segments.forEach((seg, index) => {
            updateSegmentTooltip(seg, index);

            const pts = seg.getLatLngs();

            for (let i = 0; i < pts.length - 1; i++) {
                totalNM += getSegmentNM(pts[i], pts[i + 1]);
            }
            pts.forEach((pt, ptIdx) => {
                if (index > 0 && ptIdx === 0) {
					return
                }
                allWaypointsLatLng.push(pt)

                allWaypoints.value.push({
                    route_id: route_id,
                    lat: pt.lat.toFixed(6),
                    lng: pt.lng.toFixed(6),
                })
                allWaypointsGeoJson.push([
                    Number(pt.lng.toFixed(6)),
                    Number(pt.lat.toFixed(6))
                ])
	            sequence++
            })
		    let sequence = 1

		    allWaypoints.value = allWaypoints.value.map( (wp, idx) => {
				return {
					name: 'WP-' + idx,
					sequence: idx,
					...wp,
				}
		    })
        })

        totalDistanceNM.value = Number(totalNM.toFixed(2));
        segmentCount.value = segments.length;
        rebuildWaypointMarkers(allWaypointsLatLng);
        geoJsonOutput.value = {
            type: 'Feature',
            geometry: {
                type: 'LineString',
                coordinates: allWaypointsGeoJson
            }
        };
    },
    updateSegmentTooltip = (segment, index) => {
        const pts = segment.getLatLngs()

	    if (pts.length < 2) return;

        let segMeters = 0;
        for (let i = 0; i < pts.length - 1; i++) {
            segMeters += pts[i].distanceTo(pts[i + 1]);
        }
        const nm = segMeters / 1852,
            course = String(getBearing(pts[0], pts[pts.length - 1])).padStart(3, '0'),
            legTime = formatLegTime(nm);

        const tooltipContent = `
    <div style="text-align: left; line-height: 1.4;">
      <strong>Etappe ${index + 1}</strong> (WP ${index + 1} → WP ${index + 2})<br/>
      Distanz: <strong>${nm.toFixed(2)} NM</strong><br/>
      Kurs: <strong>${course}°</strong> | Zeit: <strong>~${legTime}</strong>
    </div>`;

        if (!segment.getTooltip()) {
            segment.bindTooltip(tooltipContent, {
                permanent: false, // Erscheint nur bei MouseOver!
                sticky: true,     // Folgt dem Mauszeiger entlang der Linie
                className: 'nautical-hover-tooltip'
            });
        } else {
            segment.setTooltipContent(tooltipContent);
        }
    },
    loadFromGeoJson = (geoJson) => {
        let coords = [];
        if (geoJson.geometry.type === 'LineString') {
            coords = geoJson.geometry.coordinates
        } else if (geoJson.geometry.type === 'MultiLineString') {
            coords = geoJson.geometry.coordinates.flat()
        }

        for (let i = 0; i < coords.length - 1; i++) {
			const lat = coords[i][1],
				lng = coords[i][0],
                start = L.latLng(lat, lng),
                end = L.latLng(coords[i + 1][1], coords[i + 1][0]);

            createSegmentLayer([start, end]);
        }
    },
    estimatedDuration = computed(() => {
        if (!averageSpeedKnots.value || averageSpeedKnots.value <= 0 || totalDistanceNM.value <= 0) {
            return '0h 00m';
        }
        const totalHours = totalDistanceNM.value / averageSpeedKnots.value;
        const hours = Math.floor(totalHours);
        const minutes = Math.round((totalHours - hours) * 60);
        return `${hours}h ${String(minutes).padStart(2, '0')}m`;
    }),
	removePlannerLayer = () => {
		if (layerGroup && map) {
			layerGroup.clearLayers();
			map.removeLayer(layerGroup);
			routeLayer = null
			layerGroup = null;
		}
	},
	renderRouteLayer = (data) => {
		if (!map) return
		const rawData = toRaw(data)

		map.getPane(paneName).style.zIndex = 600;
		map.getPane(paneName).style.pointerEvents = 'auto';

		let featureCollection = null

		switch (geoJsonType.value) {
			case 'FeatureCollection':
				featureCollection = rawData
				break
			case 'Feature':
				rawData.geometry.coordinates.pop()

				featureCollection = rawData
/*
					{
					"type": "Feature",
					"properties": {
						...rawData.properties
					},
					"geometry": {
						"type": "Point",
						"coordinates": rawData.geometry.coordinates
					}
				}
 */
				break
		}

		if(! featureCollection) return;

		layerGroup = L.layerGroup()
		routeLayer = L.geoJSON(toRaw(featureCollection), {
			style: {
				zIndex: 600,
				color: 'blue',
				weight: 3,
			},
			pane: paneName,
		})
		console.info('featureCollection', featureCollection)
		return;


		layerGroup.addLayer(routeLayer);
//		routeLayer.addTo(map)

		if (routeLayer.getBounds().isValid()) {
			map.fitBounds(routeLayer.getBounds())
		}
	},
	onDrawStart = (e) => {
		if (e.shape === 'Line') {
			controlMode.value = 'Line';
		}
	},
	onDrawEnd = () => {
		if (controlMode.value === 'Line') {
			controlMode.value = null;
		}
	},
	onEditToggle = (e) => {
		controlMode.value = e.enabled ? 'Edit' : null;
	},
	onRemovalToggle = (e) => {
		controlMode.value = e.enabled ? 'Removal' : null;
	},
	// Hilfsfunktion: Aktuelle Koordinaten als saubere Kopie auslesen
	getCurrentCoords = () => {
		if (!currentLineLayer) return [];
		return currentLineLayer.getLatLngs().map((latlng) => [latlng.lat, latlng.lng]);
	},
	// Hilfsfunktion: Koordinaten auf die Karte anwenden & Geoman-Marker neu zeichnen
	applyCoordsToLayer = (coords) => {
		isRestoring = true;
		currentLineLayer.setLatLngs(coords);

		// Wichtig: Wenn der Edit-Modus aktiv ist, muss Geoman die Anfasser (Marker) neu positionieren
		if (isEditMode.value) {
			currentLineLayer.pm.disable();
			enableLineEdit();
		}
		isRestoring = false;
	},
	handleFileSelect = (e) => {
		console.info('file', e)
	},
	save = async (e) => {
		isLoading.value = true
		const formData = new FormData()
		formData.append(`route_group_id`, form.value.group_id)
		formData.append(`user_id`, props.userId)
		formData.append(`name`, form.value.name)
		formData.append(`desc`, form.value.desc)
		formData.append(`gpx`, form.value.gpx ?? null)
		formData.append(`points`, allWaypoints.value)
/*
		const resp = await fetch('/api/routes/' + mapData.value.properties.id, {
			method: 'PUT',
			body: formData
			// Do NOT set Content-Type header manually; fetch sets the multipart boundary automatically
		}, formData)
*/
		const params = {
			route_group_id: mapData.value.group,
			user_id: props.userId,
			points: allWaypoints.value,
			...form.value,
		}
		const resp = await axios.put('/api/routes/' + mapData.value.properties.id, params);

		if(resp.data) {
			mapData.value = resp.data
			form.value.group_id = mapData.value.properties.group?.id ?? null
			featureName.value = mapData.value.properties.name
			geoJsonType.value = mapData.value.type
			setData()
			isLoading.value = false
		}

		console.info('resp', resp.data)
	};

// Wenn der Nutzer die Geschwindigkeit in Knoten ändert -> Tooltips aktualisieren
watchEffect((onCleanup) => {
	const el = offcanvasEl.value
	if (!el) return

	const handleShown = () => {
		$('#map').css({marginLeft: offcanvasWidth})
	}

	const handleHidden = () => {
		$('#map').css({marginLeft: 0})
	}

	// Bootstrap 5 native Events registrieren
	el.addEventListener('shown.bs.offcanvas', handleShown)
	el.addEventListener('hidden.bs.offcanvas', handleHidden)

	// Wichtig: Listener wieder entfernen, wenn das Element verschwindet (z.B. bei v-if)
	onCleanup(() => {
		el.removeEventListener('shown.bs.offcanvas', handleShown)
		el.removeEventListener('hidden.bs.offcanvas', handleHidden)
	})
})

watch(controlMode, (newMode, oldMode) => {
	console.info(`Modus gewechselt von ${oldMode} zu ${newMode}`);
})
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

    map.pm.addControls({
        position: 'topleft',
        editMode: true,         // Punkte per Drag bearbeiten erlauben
        removalMode: true,      // Linien löschen erlauben
        // Restliche Formen ausblenden für eine aufgeräumte Toolbar:
	    dragMode: false,         // Ganze Linie verschieben erlauben
	    drawPolyline: false,     // Linien zeichnen erlauben
        drawMarker: false,
        drawCircleMarker: false,
        drawPolygon: false,
        drawRectangle: false,
        drawCircle: false,
        drawText: false,
        cutPolygon: false,
        rotateMode: false
    });
    map.pm.setLang("de")

	// Listener registrieren
	map.on('pm:drawstart', onDrawStart);
	map.on('pm:drawend', onDrawEnd);
	map.on('pm:globaleditmodetoggled', onEditToggle);
	map.on('pm:globalremovalmodetoggled', onRemovalToggle);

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

    fetchApi()
})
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
    width: 100%;
    height: 100vh;
	margin: 0;
}
#offcanvasDark {
	left: 12px;
	margin-top: 186px;
}
#loader {
    position: absolute;
    width: 100%;
    height: 100vh;
    margin: auto;
    z-index: 10000;
    background-color: transparent;
    div {
        font-size: 1.6rem;
        font-weight: bold;
        color: red;
    }
}
.leaflet-control-draw-measure {
    background-image: url("/images/measure-control.svg");
	background-repeat: no-repeat;
	background-size: cover;
}
#sailing-app {
    display: block;
    width: 100%;
    height: 100%;
    padding: 0;
    font-family: system-ui, sans-serif;
	.editor-controls {
/*
		position: relative;
		float: right;
		top: 12px;
		right: 70px;
*/
		z-index: 1000; /* Wichtig: muss über den Leaflet-Karten-Layern (z-index ~400) liegen */
		background: transparent;
		padding: 8px 12px;
		//		border-radius: 6px;
		//		box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
		display: flex;
		gap: 8px;
		align-items: center;
	}
	.collection-header {
        padding: 10px 10px;
        strong {
            margin-left: 10px;
            font-size: 1.35rem;
            color: white;
        }
        #trackSelector {
            margin-top: -5px;
            margin-left: 20px;
        }
    }
}
textarea {
	height: 150px;
}
.error-banner {
    background: #fee2e2;
    padding: 10px 14px;
    border-radius: 6px;
    border: 1px solid #f87171;
    text-align: center;
    span {
        color: #991b1b;
    }
    table {
        tr {
            td,th {
                color: blue;
                text-align: left;
            }
        }
    }
}
.sailing-dashboard {
    display: flex;
    height: 100vh;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
}
.sidebar {
    width: 320px;
    background: #f8fafc;
    border-right: 1px solid #cbd5e1;
    padding: 16px;
    overflow-y: auto;
}
.filter-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}
.filter-bar select {
    padding: 6px 10px;
    border-radius: 4px;
    border: 1px solid #94a3b8;
}
.track-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.track-list li {
    padding: 10px 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.15s ease;
}
.track-list li:hover,
.track-list li.hovered {
    border-color: #0284c7;
    background: #f0f9ff;
}
.track-list li.active {
    border-color: #7c3aed;
    background: #f5f3ff;
    box-shadow: 0 0 0 1px #7c3aed;
}
.track-title {
    font-weight: 600;
    font-size: 0.95rem;
    color: #0f172a;
    span {
        font-weight: normal;
    }
}
.track-meta {
    font-size: 0.82rem;
    color: #334155;
    margin-top: 4px;
}
.track-date {
    font-size: 0.78rem;
    color: #64748b;
    margin-top: 2px;
}
.track-details-panel {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 16px;
}
.details-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.details-header h4 {
    margin: 0;
    font-size: 1.1rem;
    color: #0f172a;
}
.close-btn {
    background: transparent;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 4px 8px;
    cursor: pointer;
    font-size: 0.85rem;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 12px;
}
.stat-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 10px 12px;
    display: flex;
    flex-direction: column;
}
.stat-label {
    font-size: 0.78rem;
    color: #64748b;
}
.stat-value {
    font-size: 1.05rem;
    font-weight: 600;
    color: #0f172a;
    margin-top: 2px;
}
#sailing-planner {
    position: absolute;
    top: 50px;
    right: 10px;
    border: 1px solid gray;
    z-index: 10000;
    border-radius: 8px;
    background-color: transparent;

    .sailing-planner {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }
    .stats-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        background: #0f172a;
        color: #f8fafc;
        padding: 0.85rem 1.25rem;
        border-radius: 8px;
    }
    .stat-item {
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }
    .stat-item .label {
        font-size: 0.75rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .stat-item strong {
        font-size: 1.15rem;
        color: #38bdf8;
    }
    .speed-control {
        flex-direction: row;
        align-items: center;
        gap: 0.5rem;
        background: #1e293b;
        padding: 0.4rem 0.75rem;
        border-radius: 6px;
    }
    .speed-control input {
        width: 60px;
        padding: 0.25rem 0.4rem;
        border-radius: 4px;
        border: 1px solid #334155;
        background: #0f172a;
        color: #f8fafc;
        font-weight: bold;
        text-align: center;
    }
    .output-panel {
        background: #f4f4f5;
        padding: 1rem;
        border-radius: 8px;
        max-height: 200px;
        overflow-y: auto;
        font-size: 0.85rem;
    }
	.wp-badge-wrapper {
/*
		background-image: url("/images/marker-icon.png");
		background-repeat: no-repeat;
		background-size: cover;
*/
	}
    /* Hover-Tooltip Styling */
    :deep(.nautical-hover-tooltip) {
        background: rgba(15, 23, 42, 0.92);
        color: #f8fafc;
        border: 1px solid #38bdf8;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
    }
    /* Nummerierte Wegpunkt-Badges (WP 1, WP 2...) */
    :deep(.wp-badge) {
        background: #0284c7;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        text-align: center;
        padding: 1px 4px;
        border-radius: 4px;
        border: 1px solid #fff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.4);
        white-space: nowrap;
    }
}
form {
	div {
		padding: 5px;
		margin: 0 10px;
	}
}
</style>
