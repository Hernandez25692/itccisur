<x-app-layout>
    @include('calendario_editorial.formulario', ['publicacion' => null, 'fechaSugerida' => $fechaSugerida ?? null])
</x-app-layout>
