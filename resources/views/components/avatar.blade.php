{{-- Foto de perfil o, si no tiene, su inicial. El tamaño va en class --}}
@props(['usuario'])

<span {{ $attributes->merge(['class' => 'rounded-full bg-[#C5A049] text-white font-semibold inline-flex items-center justify-center overflow-hidden flex-shrink-0']) }}>
    @if ($usuario->foto_url)
        <img src="{{ $usuario->foto_url }}" alt="" class="w-full h-full object-cover">
    @else
        {{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}
    @endif
</span>
