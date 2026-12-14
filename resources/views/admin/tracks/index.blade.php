@extends('layouts.default')

@section('main')
    <x-form class="form-floating m-3" method="post" action="{{ route('admin.tracks.store') }}" enctype="multipart/form-data">
        <div class="row w-full">
            <div class="col-sm-12 col-lg-6">
	            <x-form-select name="track_group_id" :options="$groupOptions" placeholder="Gruppe" />
                <x-form-input floating class="w-full mt-3" type="file" name="gpx" label="GPX-Datei" />
            </div>
            <div class="col-sm-12 col-lg-6">
                <x-form-submit floating label="Speichern" />
            </div>
        </div>
    </x-form>
    <div class="text-primary ms-3">Insgesamt: {{ $totalKM }} KM {{ $totalNM }} NM (Total: {{ $data->total() }})</div>
    <div class="m-3">
        @if($data->total() > 0)
            {{ $data->links() }}
            <x-table :items="$data"
                     :fields="['ID:md','Name','Start', 'Ende:md', 'KM:md', 'NM:md', 'Points:md', 'Aktiv']"
                     hasActions isSmall
            >
                @foreach($data as $item)
                    <tr>
                        @bindData($item)
                        <x-td field="id:md" />
                        <x-td field="name" />
                        <x-td field="start" dateformat="d.m.Y H:i" />
                        <x-td field="end:md" dateformat="d.m.Y H:i" />
                        <x-td field="km:md" />
                        <x-td field="nm:md" />
	                    <x-td field="points_count:md" />
                        <x-td field="active" bool />
                        <x-action routePrefix="admin.tracks" edit delete />
                        @endBindData
                    </tr>
                @endforeach
            </x-table>
            {{ $data->links() }}
        @else
            <div class="m-3">
                <h4>Keine Daten vorhanden</h4>
            </div>
        @endif
    </div>
@endsection

@push('inline-scripts')
    <script>
        $(document).ready(() => {
            Edit.toggle("/admin/tracks/toggle", "active", true);
        });
    </script>
@endpush
