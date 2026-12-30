<x-app-layout>
    @include('ventanilla.estilos')
    <div class="vt">
        <h1>{{ $config['titulo'] }}</h1>
        <div class="aviso ojo" style="margin-top:14px">
            Su usuario todavía no está vinculado a un receptor activo. Pida al encargado de Control y Producción
            que lo vincule en Ventanilla › Receptores.
        </div>
    </div>
</x-app-layout>
