@extends('backend::layouts.app')

@section('title', 'Restaurant')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Restaurant'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Restaurant" />
@endsection


@section('content')    
    <x-data-view :data="$lists" title="" />
@endsection