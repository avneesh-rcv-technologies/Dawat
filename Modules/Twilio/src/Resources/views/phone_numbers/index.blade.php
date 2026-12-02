@extends('backend::layouts.app')

@section('title', 'Phone Numbers | Twilio')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Phone Numbers'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Phone Numbers" />
@endsection

@section('content')
<x-data-view :data="$lists" title="Phone Numbers" url="" />
@endsection