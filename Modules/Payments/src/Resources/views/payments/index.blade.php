@extends('backend::layouts.app')

@section('title', 'Payments')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Payments'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Payments" />
@endsection

@section('content')
<x-data-view :data="$lists" title="Payments" url="" />
   
@endsection

@section('scripts')

@endsection