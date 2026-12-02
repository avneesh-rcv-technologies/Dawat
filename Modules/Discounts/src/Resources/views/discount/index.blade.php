@extends('backend::layouts.app')

@section('title', 'Discounts')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Discounts'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Discounts" />
@endsection

@section('content')
<x-data-view :data="$lists" title="Discounts" url="" />   
@endsection

