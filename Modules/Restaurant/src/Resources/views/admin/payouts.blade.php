@extends('backend::layouts.app')

@section('title', 'Payouts')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Payouts'],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Payouts" />
@endsection

@section('content')
    @include('restaurant::admin.partials.payouts')
@endsection
