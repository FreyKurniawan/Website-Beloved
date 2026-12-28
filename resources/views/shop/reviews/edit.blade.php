@extends('layouts.app')

@section('title', 'Ubah Ulasan')

@section('content')
<div style="max-width:560px;margin:2rem auto;padding:0 1.25rem">
    <h1 style="font-size:1.4rem;font-weight:800;margin-bottom:1rem">Ubah ulasan: {{ $review->product->name }}</h1>

    @foreach ($errors->all() as $error)
    <p style="color:#b91c1c">{{ $error }}</p>
    @endforeach

    <form method="POST" action="{{ route('reviews.update', $review) }}" style="display:grid;gap:.75rem">
        @csrf
        @method('PUT')

        <label>Rating
            <select name="rating">
                @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected((int) old('rating', $review->rating) === $i)>{{ $i }}</option>
                @endfor
            </select>
        </label>

        <label>Ukuran
            <select name="fit">
                <option value="">-- Pilih --</option>
                @foreach (\App\Models\Review::FIT_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(old('fit', $review->fit) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>

        @foreach (\App\Models\Review::HIGHLIGHTS as $highlight)
        <label>
            <input type="checkbox" name="highlights[]" value="{{ $highlight }}"
                @checked(in_array($highlight, old('highlights', $review->highlights ?? [])))>
            {{ $highlight }}
        </label>
        @endforeach

        <label>Ulasan
            <textarea name="body" rows="4" style="width:100%" required>{{ old('body', $review->body) }}</textarea>
        </label>

        <button type="submit">Simpan perubahan</button>
    </form>
</div>
@endsection