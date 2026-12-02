@extends('backend::layouts.app')

@section('title', 'Food Category')

@section('breadcrumbs')
    @php
        // Check if coming from restaurant context
        $restaurantId = session('category_restaurant_id');
        $restaurant = $restaurantId ? \Modules\Restaurant\Models\Restaurant::find($restaurantId) : null;

        if ($restaurant) {
            $breadcrumbs = [
                ['label' => 'Dashboard', 'url' => route('dashboard.index')],
                ['label' => 'Restaurants', 'url' => route('admin.restaurant.index')],
                ['label' => $restaurant->name, 'url' => route('admin.restaurant.edit', $restaurant->id)],
                ['label' => 'Food Management', 'url' => route('admin.restaurant.edit', $restaurant->id) . '?tab=food'],
                ['label' => 'Food Category'],
            ];
        } else {
            $breadcrumbs = [
                ['label' => 'Dashboard', 'url' => route('dashboard.index')],
                ['label' => 'Food Category'],
            ];
        }
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Food Category" />
@endsection

@section('content')

  <x-data-view :data="$lists" title="Category Management" url="" />

@endsection