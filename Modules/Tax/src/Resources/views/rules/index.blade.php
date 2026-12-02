@extends('backend::layouts.app')

@section('title', 'TaxRule')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Tax Rules'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Tax Rules" />
@endsection

@section('content')
{{-- @include('admin::components.common.back-button', ['route' => route('admin.tax-category.index'), 'name' => 'Tax Rule']) --}}

<x-data-view :data="$lists" title="" url="" />   
@endsection

