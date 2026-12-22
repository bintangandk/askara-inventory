@extends('layouts.app')

@section('title', 'Master Products')

@section('content')
    <x-shared::page-header
        title="Master Products"
        subtitle="Manage furniture products, initial stock, and product photos" />

    <x-shared::alert />

    <x-modules::products.product-table :products="$products" :search="$search" />
@endsection
