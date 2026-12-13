@extends('layouts.default')

@section('main')
    <div class="index-header mt-3 p-0 row">
        <div class="ms-0 col col-lg-2 float-start">
            <x-btn-create class="ms-3" route="{{ route('admin.route-groups.create') }}"/>
        </div>
        <div class="col col-lg-3 flex-nowrap float-end"></div>
    </div>
    <div class="m-3">
        @if($data->total() > 0)
            {{ $data->links() }}
            <x-table :items="$data"
                     :fields="['ID','Name','Jahr','KM','NM','Routen']"
                     hasActions isSmall
            >
                @foreach($data as $item)
                    <tr>
                        @bindData($item)
                        <x-td field="id" />
                        <x-td field="name" />
                        <x-td field="year" />
	                    <x-td field="km" />
	                    <x-td field="nm" />
                        <x-td field="routes" count />
                        <x-action routePrefix="admin.route-groups" edit delete />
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
