@extends('layouts.app')

@section('title', 'Add Product')

@section('content')
    <x-shared::page-header
        title="Add Product"
        subtitle="Add a new furniture product to master products">
        <x-slot:actions>
            <a href="{{ route('products.index') }}" class="btn-custom btn-custom-light">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </x-slot:actions>
    </x-shared::page-header>

    <x-shared::alert />

    <x-modules::products.product-form :generated-code="$generatedCode" />
@endsection
