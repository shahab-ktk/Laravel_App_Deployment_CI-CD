@extends('layouts.app')

@section('title', 'Order '.$order->id.' - SabziCart')

@section('content')
    <h1>Order #{{ $order->id }}</h1>
    <p>Customer: {{ $order->customer_name }}</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->product_name }} × {{ $item->quantity }}:
                Rs. {{ number_format((float) $item->line_total, 2) }}</li>
        @endforeach
    </ul>
    <strong>Total: Rs. {{ number_format((float) $order->total, 2) }}</strong>
@endsection
