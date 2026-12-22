@extends('layouts.app')

@section('title', 'Transaction History')

@section('content')
    <x-shared::page-header
        title="Transaction History"
        subtitle="List of all approved and rejected stock transactions" />

    <x-shared::alert />

    <x-modules::transactions.history-table :transactions="$transactions" :active-status="$activeStatus" />
@endsection
