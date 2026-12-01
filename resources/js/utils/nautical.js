// src/utils/nautical.js

const EARTH_RADIUS_M = 6371000,
	METERS_PER_NM = 1852,
	METERS_PER_KM = 1000,
	toRad = (deg) => (deg * Math.PI) / 180,
	toDeg = (rad) => (rad * 180) / Math.PI;

/**
 * Berechnet Distanz (NM), rechtweisenden Kurs (0-360°) und Mittelpunkt zwischen zwei LatLngs
 */
export function calculateLegData(latlng1, latlng2) {
	// 1. Distanz in Seemeilen (Haversine)
	const dLat = toRad(latlng2.lat - latlng1.lat),
		dLng = toRad(latlng2.lng - latlng1.lng),
		lat1 = toRad(latlng1.lat),
		lat2 = toRad(latlng2.lat),
		a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2),
		c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)),
		distanceNm = (EARTH_RADIUS_M * c) / METERS_PER_NM,
		distanceKm = (EARTH_RADIUS_M * c) / METERS_PER_KM,
		// 2. Kurs (Initial Bearing in Grad 000° - 359°)
		y = Math.sin(dLng) * Math.cos(lat2),
		x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLng),
		bearing = (toDeg(Math.atan2(y, x)) + 360) % 360,
		// 3. Mittelpunkt für die Label-Platzierung
		midLat = (latlng1.lat + latlng2.lat) / 2,
		midLng = (latlng1.lng + latlng2.lng) / 2;

	return {
		distanceNm: distanceNm.toFixed(1),
		distanceKm: distanceKm.toFixed(1),
		bearing: Math.round(bearing).toString().padStart(3, '0'), // z.B. "045°" statt "45°"
		midPoint: [midLat, midLng],
	};
}
