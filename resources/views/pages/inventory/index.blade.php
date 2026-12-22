@extends('layouts.app')

@section('title', 'Inventory Stock')

@section('content')
    <x-shared::page-header
        title="Inventory Stock"
        subtitle="Summary of final stock and furniture product movements">
        <x-slot:actions>
            <x-modules::inventory.new-transaction-link :url="route('transactions.create')" />
        </x-slot:actions>
    </x-shared::page-header>

    <x-shared::alert />

    <x-modules::inventory.stock-table
        :products="$products"
        :active-status="$activeStatus"
        :search="$search"
        :threshold="$threshold" />
@endsection
