@extends('backend::layouts.app')
@section('title', 'Blogs Category')
@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Blog Categories'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Blog Categories" />
@endsection
@section('content')
    @include("blogs::components.tabs")
    <x-data-view :data="$lists" title="Blogs Category" />
@endsection