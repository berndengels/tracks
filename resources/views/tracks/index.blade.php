@extends('layouts.default')

@section('main')
    <div id="app">
        <sailing-tracks-map
            :north-east='{!! $northEast !!}'
            :south-west='{!! $southWest !!}'
            :center='{!! $center !!}'
            :track-year-options='{!! $trackYearOptions !!}'
            :route-year-options='{!! $routeYearOptions !!}'
            :zoom='{!! $zoom !!}'
            :max-zoom='{!! $maxZoom !!}'
            :km='{!! $km !!}'
            :nm='{!! $nm !!}'
        ></sailing-tracks-map>
    </div>
@endsection
