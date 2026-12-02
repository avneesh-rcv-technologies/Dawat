@extends('backend::layouts.app')

@section('title', 'Featured Items')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Food Management'],
            ['label' => 'Featured Items'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Featured Items" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" />
@endsection