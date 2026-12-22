@extends('layouts.app')

@section('title', 'Transaction Stock Movement')

@section('content')
    <x-shared::page-header
        title="Transaction Stock Movement"
        subtitle="Record stock movement IN or OUT">
        <x-slot:actions>
            <a href="{{ route('inventory.index') }}" class="btn-custom btn-custom-light">
                <i class="bi bi-arrow-left me-1"></i> Back to Stock
            </a>
        </x-slot:actions>
    </x-shared::page-header>

    <x-shared::alert />

    <x-modules::transactions.transaction-form :prefill-code="$prefillCode" :prefill-type="$prefillType" />
@endsection
