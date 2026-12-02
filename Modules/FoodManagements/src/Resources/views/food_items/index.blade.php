@extends('backend::layouts.app')

@section('title', 'Food Items')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Food Items'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Food Items" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" />
@endsection
