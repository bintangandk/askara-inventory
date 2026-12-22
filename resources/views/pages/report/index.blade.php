@extends('layouts.app')

@section('title', 'Stock Report')

@section('content')
    <x-shared::page-header
        title="Stock Report"
        subtitle="Everything you need to know about your stock" />

    <x-modules::report.stock-dashboard
        :summary="$summary"
        :latest-transactions="$latestTransactions"
        :overview="$overview"
        :product-performance="$productPerformance" />
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/libs/apexcharts/apexcharts.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
@endpush
