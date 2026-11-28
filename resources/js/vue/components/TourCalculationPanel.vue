<template>
    <UseDraggable
         id="sailing-planner"
         ref="plannerBox"
         class="drag-box"
         :initial-value="{x: width - 450, y: height - 300}"
    >
        <div class="sailing-planner bg-dark">
	        <div class="stats-item cursor-move float-end"><i class="fa-solid fa-up-down-left-right m-2 float-end"></i></div>
            <div class="stats-bar">
	            <!--div class="stat-item speed-control">
		            <label for="startTime-input">Start:</label>
		            <input
			            id="startTime-input"
			            class="form-control"
			            v-model="startTime"
			            type="datetime-local"
		            />
		            <span>Uhr</span>
	            </div-->
	            <div class="stat-item speed-control">
		            <label for="speed-input">Ø Fahrt:</label>
		            <input
			            id="speed-input"
			            class="form-control"
			            v-model.number="speed"
			            type="number"
			            step="0.5"
			            min="0.5"
			            max="30"
		            />
		            <span>kn</span>
	            </div>
                <div v-if="totalDistanceNM" class="stat-item">
                    <span class="label">Gesamtdistanz</span>
                    <strong>{{ Math.round(totalDistanceNM, 1)  }} NM</strong>
                </div>
                <div class="stat-item">
                    <span class="label">Geschätzte Fahrzeit (ETA)</span>
                    <strong>~ {{ estimatedDuration }}</strong>
                </div>
                <div class="stat-item">
                    <span class="label">Etappen</span>
                    <strong>{{ segmentCount }}</strong>
                </div>
            </div>
        </div>
    </UseDraggable>
</template>

<script setup>
import {ref, computed, watch, useTemplateRef, onMounted} from 'vue'
import { useDraggable, useWindowSize } from '@vueuse/core'
import { UseDraggable } from '@vueuse/components'
import axios from "axios";
import moment from "moment";
import L from "leaflet";

let segments = [],
    waypointMarkers = [];

const props = defineProps(['geojson']),
	API_URL = 'api/route-planner/' + props.properties?.id,
	{ width, height} = useWindowSize(),
	totalDistanceNM = ref('0.00'),
    currentGeoJson = ref(props.geojson),
    segmentCount = ref(0),
    speed = ref(5.0),
    allWaypoints = ref([]),
	el = useTemplateRef('plannerBox'),
    geoJsonOutput = ref(null),
	startTime = ref(moment().format('DD.MM.YYYY HH')),
    getSegmentNM = (latlng1, latlng2) => {
        return latlng1.distanceTo(latlng2) / 1852;
    },
	resetData = () => {
		segments = []
		waypointMarkers = []
		estimatedDuration.value = null
		speed.value = 5.0
		totalDistanceNM.value = 0
		startTime.value = moment().format('DD.MM.YYYY HH')
		segmentCount.value = 0
	},
	updateData = () => {
        if(! currentGeoJson) return;

        let totalNM = 0;
        const allWaypointsLatLng = [],
            allWaypointsGeoJson = [],
            parent_id = currentGeoJson.value.properties.id;

        allWaypoints.value = []
        segments.forEach((seg, index) => {
            const pts = seg;
            for (let i = 0; i < pts.length - 1; i++) {
                totalNM += getSegmentNM(pts[i], pts[i + 1]);
            }

            pts.forEach((pt, ptIdx) => {
                if (index > 0 && ptIdx === 0) return;
                allWaypointsLatLng.push(pt)
                allWaypoints.value.push({
                    route_planner_id: parent_id,
                    lat: pt.lat.toFixed(6),
                    lng: pt.lng.toFixed(6),
                })
                allWaypointsGeoJson.push([
                    Number(pt.lng.toFixed(6)),
                    Number(pt.lat.toFixed(6))
                ])
            })
        })
        totalDistanceNM.value = Number(totalNM.toFixed(2));
        segmentCount.value = segments.length;
    },
	createSegmentsFromGeoJson = (geoJson) => {
		// Koordinaten extrahieren (unterstützt LineString & MultiLineString)
		let coords = [];
		if (geoJson.geometry.type === 'LineString') {
			coords = geoJson.geometry.coordinates;
		} else if (geoJson.geometry.type === 'MultiLineString') {
			coords = geoJson.geometry.coordinates.flat();
		}

		// Für je zwei aufeinanderfolgende Punkte ein eigenes Segment erstellen
		for (let i = 0; i < coords.length - 1; i++) {
			const start = [coords[i][1], coords[i][0]];     // [Lat, Lng]
			const end = [coords[i + 1][1], coords[i + 1][0]]; // [Lat, Lng]
			segments.push([L.latLng(start[0], start[1]), L.latLng(end[0], end[1])])
		}
	},
    estimatedDuration = computed(() => {
        if (!speed.value || speed.value <= 0 || totalDistanceNM.value <= 0) {
            return '0h 00m';
        }
        const totalHours = totalDistanceNM.value / speed.value,
	        totalDays = Math.floor(totalHours / 24),
            hours = Math.floor(totalHours),
            minutes = Math.round((totalHours - hours) * 60);

		if(totalDays > 0) {
			return `${totalDays} Tage ${hours}h ${String(minutes).padStart(2, '0')}m`;
		} else {
			return `${hours}h ${String(minutes).padStart(2, '0')}m`;
		}
    }),
	// functions
	fetchApi = async () => {
		const resp = await axios.post(API_URL, {
			speed: speed.value,
			startTime: startTime.value,
		})

		if(resp && resp.data) {

		}
	}
;

watch(speed, () => {
	updateData()
})
watch(() => props.geojson, (current, prev) => {
	resetData()
	currentGeoJson.value = current
	createSegmentsFromGeoJson(currentGeoJson.value)
	updateData()

});
onMounted(() => {
	currentGeoJson.value = props.geojson
	createSegmentsFromGeoJson(currentGeoJson.value)
	updateData()
})
</script>

<style scoped lang="scss">
#sailing-planner {
    position: absolute;
    bottom: 250px;
    right: 10px;
    width: 400px;
    height: 140px;
    max-height: 400px;
    cursor: grab;
    user-select: none;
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
}
.drag-box {
	position: absolute;
	bottom: 250px;
	right: 10px;
    padding: 0;
    background: #42b883;
    color: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}
.drag-box:active {
    cursor: grabbing;
}
</style>
