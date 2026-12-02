@extends('backend::layouts.app')

@section('title', 'Notification | Logs')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'System Settings', 'url' => route('settings.index')],
            ['label' => 'Notification Logs'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Notification Logs" />
@endsection

@section('content')
<x-data-view :data="$lists" title="" url="" />
   
@endsection

