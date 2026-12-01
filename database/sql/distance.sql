UPDATE routes t
SET t.km = (
    SELECT COALESCE(SUM(
        ST_Distance_Sphere(
                POINT(lng, lat),
                POINT(prev_lng, prev_lat)
        ) / 1000 -- Umrechnung von Metern in Km
    ), 0)
    FROM (
        SELECT
        lat,
        lng,
        LAG(lat) OVER (ORDER BY id ASC) AS prev_lat,
        LAG(lng) OVER (ORDER BY id ASC) AS prev_lng
        FROM route_points
        WHERE tour_id = t.id
        ) AS segments
    WHERE prev_lat IS NOT NULL
)
WHERE t.id = 8;
