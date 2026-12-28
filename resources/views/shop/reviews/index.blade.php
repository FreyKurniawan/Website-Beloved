@extends('layouts.app')

@section('title', 'Ulasan Saya')

@section('content')
<div style="max-width:760px;margin:2rem auto;padding:0 1.25rem">
    <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:1rem">Ulasan Saya</h1>

    @forelse ($reviews as $review)
    <div style="border:1px solid #e5e7eb;border-radius:12px;padding:1.25rem;margin-bottom:1rem">
        <strong>{{ $review->product->name }}</strong> · {{ $review->rating }}/5 ★
        <p style="margin:.5rem 0">{{ $review->body }}</p>
        <a href="{{ route('reviews.edit', $review) }}">Ubah</a>
        <form method="POST" action="{{ route('reviews.destroy', $review) }}" style="display:inline;margin-left:1rem"
            onsubmit="return confirm('Hapus ulasan ini?')">
            @csrf
            @method('DELETE')
            <button type="submit">Hapus</button>
        </form>
    </div>
    @empty
    <p>Belum ada ulasan.</p>
    @endforelse

    {{ $reviews->links() }}
</div>
@endsection