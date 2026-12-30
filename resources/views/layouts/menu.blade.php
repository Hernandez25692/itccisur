{{-- Opciones del menú (config/vistas.php), las mismas en escritorio y móvil --}}
@foreach ($menu as $seccion => $opciones)
    <div class="mb-4">
        <p class="solo-abierto px-4 py-2 text-xs font-semibold text-blue-300 uppercase tracking-wide">{{ $seccion }}</p>
        @foreach ($opciones as $opcion)
            <a href="{{ route($opcion['ruta']) }}" title="{{ $opcion['titulo'] }}" @if ($opcion['actual']) aria-current="page" @endif
                class="opcion-menu flex items-center px-4 {{ $movil ? 'py-4' : 'py-3' }} rounded-lg transition-colors duration-200 {{ $opcion['actual'] ? 'bg-[#C5A049] text-white shadow-lg' : 'text-blue-100 hover:bg-blue-900/30' }}">
                <i class="fas {{ $opcion['icono'] }} w-5 text-lg text-center flex-shrink-0"></i>
                <span class="solo-abierto ml-3 font-medium leading-tight">{{ $opcion['titulo'] }}</span>
            </a>
        @endforeach
    </div>
@endforeach
