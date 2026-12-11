@php($steps = [1 => 'Kirim kode', 2 => 'Sandi baru', 3 => 'Selesai'])
 
<ol class="steps">
    @foreach ($steps as $no => $label)
        <li class="{{ $no === $step ? 'is-active' : ($no < $step ? 'is-done' : '') }}">{{ $no }}. {{ $label }}</li>
    @endforeach
</ol>
