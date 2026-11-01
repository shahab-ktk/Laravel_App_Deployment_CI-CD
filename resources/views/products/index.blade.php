@extends('layouts.app')

@section('title', 'SabziCart - Fresh produce')

@section('content')
    <h1>Fresh produce</h1>
    <p class="intro">Browse the current SabziCart demo catalogue.</p>

    <section class="product-grid">
        @forelse ($products as $product)
            <article class="product-card">
                <h2>{{ $product->name }}</h2>
                <p>{{ $product->description }}</p>
                <p class="price">Rs. {{ number_format((float) $product->price, 2) }}</p>
                <p>Available: {{ $product->stock }}</p>
            </article>
        @empty
            <p>No active products are available yet. Run the database seeder.</p>
        @endforelse
    </section>

    {{ $products->links() }}
@endsection
