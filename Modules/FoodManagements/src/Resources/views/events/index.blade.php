@extends('backend::layouts.app')

@section('title', 'Food Events')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Food Events'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Food Events" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" />
@endsection