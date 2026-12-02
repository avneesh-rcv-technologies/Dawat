@extends('backend::layouts.app')

@section('title', 'Tax Category')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Tax Categories'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Tax Categories" />
@endsection

@section('content')
<x-data-view :data="$lists" title="Tax Category" url="" />   
@endsection

