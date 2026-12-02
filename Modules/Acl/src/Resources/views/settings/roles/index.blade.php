@extends('backend::layouts.app')

@section('title', 'Dashboard | Roles & Permission')
@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'System Settings', 'url' => route('settings.index')],
            ['label' => 'Roles & Permission'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Roles & Permission" />
@endsection

@section('content')
   <x-data-view :data="$lists" title="" url="" />
@endsection