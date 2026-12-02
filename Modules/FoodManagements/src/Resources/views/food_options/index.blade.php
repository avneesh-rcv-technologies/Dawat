@extends('backend::layouts.app')

@section('title', 'Food Options')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Food Options'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Food Options" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" />
@endsection
