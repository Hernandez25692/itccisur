{{--
    Logo real de una red social con su color oficial. Uso: <x-red-social red="FACEBOOK" class="text-2xl" />
    El tamaño sale del font-size. Font Awesome 6.4.0 (cargado en el layout) no trae el logo de X: va en SVG.
--}}
@props(['red'])

@php
    $iconos = [
        'FACEBOOK' => 'fa-brands fa-facebook',
        'INSTAGRAM' => 'fa-brands fa-instagram',
        'X' => null,
        'LINKEDIN' => 'fa-brands fa-linkedin',
        'YOUTUBE' => 'fa-brands fa-youtube',
        'WHATSAPP' => 'fa-brands fa-whatsapp',
        'TIKTOK' => 'fa-brands fa-tiktok',
        'OTRA' => 'fa-solid fa-globe',
    ];
    $clave = strtoupper((string) $red);
    $icono = array_key_exists($clave, $iconos) ? $iconos[$clave] : 'fa-solid fa-globe';
    $nombre = \App\Models\CalendarioEditorial::NOMBRES_REDES[$clave] ?? ucfirst(strtolower($clave));
@endphp

<span {{ $attributes->merge(['class' => 'red-logo red-logo--' . strtolower($clave)]) }} role="img" aria-label="{{ $nombre }}" title="{{ $nombre }}">
    @if ($icono)
        <i class="{{ $icono }}" aria-hidden="true"></i>
    @else
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932ZM17.61 20.644h2.039L6.486 3.24H4.298Z" />
        </svg>
    @endif
</span>

@once
    <style>
        .red-logo { display: inline-flex; flex-shrink: 0; align-items: center; justify-content: center; width: 1.15em; height: 1.15em; line-height: 1; }
        .red-logo i { display: inline-block; font-size: 1em; line-height: 1; }
        .red-logo svg { width: .92em; height: .92em; fill: currentColor; }
        .red-logo--facebook { color: #0866ff; }
        .red-logo--instagram i {
            background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285aeb 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .red-logo--x { color: #000; }
        .red-logo--linkedin { color: #0a66c2; }
        .red-logo--youtube { color: #ff0000; }
        .red-logo--whatsapp { color: #25d366; }
        .red-logo--tiktok { color: #000; }
        .red-logo--tiktok i { text-shadow: -.055em -.045em 0 #25f4ee, .055em .045em 0 #fe2c55; }
        .red-logo--otra { color: #64748b; }
    </style>
@endonce
