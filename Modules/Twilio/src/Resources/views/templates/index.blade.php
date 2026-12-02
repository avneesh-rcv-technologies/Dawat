@extends('backend::layouts.app')

@section('title', 'SMS Templates')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'SMS Templates'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="SMS Templates" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" url="" />   
@endsection

