@extends('layouts.app')

@section('title', 'Edit Product')

@section('content')
    <x-shared::page-header
        title="Edit Product"
        :subtitle="'Update product details for '.$product->code.' - '.$product->name">
        <x-slot:actions>
            <a href="{{ route('products.index') }}" class="btn-custom btn-custom-light">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </x-slot:actions>
    </x-shared::page-header>

    <x-shared::alert />

    <x-modules::products.product-form :product="$product" :has-transactions="$hasTransactions" />
@endsection
