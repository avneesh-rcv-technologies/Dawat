@extends('backend::layouts.app')

@section('title', 'Food Tags')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Food Tags'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Food Tags" />
@endsection

@section('content')
    <x-data-view :data="$lists" title="" />
@endsection
