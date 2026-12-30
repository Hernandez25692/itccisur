<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-data="{ mobileMenuOpen: false }">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>CCISUR TI – Sistema de Tecnología</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    {{-- Antes de pintar, para que el menú contraído no parpadee al cambiar de página --}}
    <script>
        try { if (localStorage.getItem('menu-cerrado') === '1') document.documentElement.classList.add('menu-cerrado'); } catch (e) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            width: 100%;
        }

        .sidebar-mobile-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }

        .sidebar-mobile-overlay.active {
            opacity: 1;
            pointer-events: all;
        }

        .mobile-menu-container {
            transform: translateX(-100%);
            transition: transform 0.3s ease;
        }

        .mobile-menu-container.active {
            transform: translateX(0);
        }

        .sidebar-desktop {
            display: none;
            width: 16rem;
            flex-shrink: 0;
        }

        @media (min-width: 1024px) {
            .sidebar-desktop {
                display: flex;
            }
        }

        /* Menú contraído: solo iconos */
        .menu-cerrado .sidebar-desktop { width: 5rem; }
        .menu-cerrado .sidebar-desktop .solo-abierto { display: none; }
        .menu-cerrado .sidebar-desktop img[alt="CCISUR logo"] { height: 2rem; }
        .menu-cerrado .sidebar-desktop .opcion-menu { justify-content: center; padding-left: .75rem; padding-right: .75rem; }

        [data-menu] { scrollbar-width: thin; scrollbar-color: rgba(147, 197, 253, .35) transparent; }
        .opcion-menu:focus-visible { outline: 2px solid #C5A049; outline-offset: 2px; }
    </style>
</head>

<body class="font-sans antialiased bg-gradient-to-b from-slate-50 via-white to-slate-100 text-gray-800">
    <div class="flex h-screen overflow-hidden" @keydown.escape.window="mobileMenuOpen = false">

        <div class="sidebar-mobile-overlay" :class="{ 'active': mobileMenuOpen }" @click="mobileMenuOpen = false"></div>

        @php
            $usuarioActual = Auth::user();
            $menu = \App\Services\Vistas::menu($usuarioActual);
        @endphp

        <aside class="sidebar-desktop bg-gradient-to-b from-[#0C1C3C] to-[#1A2A4F] shadow-2xl flex-col">
            <div class="px-3 py-4 border-b border-blue-900/30 bg-gradient-to-r from-blue-900/40 to-transparent flex-shrink-0 flex flex-col items-center space-y-1">
                <div class="p-3 bg-[#C5A049]/20 rounded-lg">
                    <img src="{{ asset('storage/logos/logo2.png') }}" alt="CCISUR logo" class="h-14 w-auto max-w-full object-contain">
                </div>
                <div class="solo-abierto text-center">
                    <p class="text-white font-bold text-lg leading-tight">CCISUR-TI</p>
                    <p class="text-blue-300 text-xs leading-tight">Gestión Integrada</p>
                </div>
            </div>

            <nav data-menu="escritorio" aria-label="Menú principal" class="flex-1 min-h-0 px-3 py-4 overflow-y-auto">
                @include('layouts.menu', ['movil' => false])
            </nav>

            <div class="px-3 py-4 border-t border-blue-900/30 flex-shrink-0">
                <a href="{{ route('profile.edit') }}" title="Mi perfil" @if (request()->routeIs('profile.*')) aria-current="page" @endif
                    class="opcion-menu flex items-center px-3 py-3 rounded-lg transition-colors duration-200 {{ request()->routeIs('profile.*') ? 'bg-[#C5A049]' : 'bg-blue-900/20 hover:bg-blue-900/40' }}">
                    <x-avatar :usuario="$usuarioActual" class="w-10 h-10 ring-2 ring-white/20" />
                    <span class="solo-abierto ml-3 flex-1 min-w-0">
                        <span class="block text-sm font-semibold text-white truncate">{{ $usuarioActual->name }}</span>
                        <span class="block text-xs truncate {{ request()->routeIs('profile.*') ? 'text-white' : 'text-blue-300' }}">Mi perfil</span>
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" title="Cerrar Sesión"
                        class="w-full flex items-center justify-center px-4 py-2 text-sm text-blue-100 hover:bg-red-900/30 rounded-lg transition-colors duration-200">
                        <i class="fas fa-sign-out-alt w-4"></i>
                        <span class="solo-abierto ml-2">Cerrar Sesión</span>
                    </button>
                </form>
            </div>
        </aside>

        <aside data-menu="movil"
            class="lg:hidden fixed top-0 left-0 h-full w-80 max-w-[85vw] bg-gradient-to-b from-[#0C1C3C] to-[#1A2A4F] shadow-2xl z-50 overflow-y-auto mobile-menu-container"
            :class="{ 'active': mobileMenuOpen }" :inert="!mobileMenuOpen">

            <div class="sticky top-0 bg-[#0C1C3C] z-10">
                <div class="flex items-center justify-between px-4 py-3 border-b border-blue-900/30">
                    <a href="{{ route('profile.edit') }}" class="flex items-center min-w-0 flex-1">
                        <x-avatar :usuario="$usuarioActual" class="w-12 h-12 text-lg ring-2 ring-white/20" />
                        <span class="ml-3 min-w-0">
                            <span class="block text-sm font-semibold text-white truncate">{{ $usuarioActual->name }}</span>
                            <span class="block text-xs text-blue-300 truncate">Mi perfil</span>
                        </span>
                    </a>
                    <button type="button" @click="mobileMenuOpen = false" aria-label="Cerrar menú"
                        class="text-white hover:text-[#C5A049] p-2 flex-shrink-0">
                        <i class="fas fa-times text-2xl"></i>
                    </button>
                </div>
            </div>

            <nav aria-label="Menú principal" class="px-3 py-4">
                @include('layouts.menu', ['movil' => true])

                <form method="POST" action="{{ route('logout') }}" class="border-t border-blue-900/30 pt-4">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center justify-center px-6 py-3 text-sm text-white bg-red-600 hover:bg-red-700 rounded-lg">
                        <i class="fas fa-sign-out-alt w-5"></i>
                        <span class="ml-3 font-medium">Cerrar Sesión</span>
                    </button>
                </form>
            </nav>
        </aside>

        {{-- El menú se queda donde estaba al cambiar de página, siempre con la opción actual a la vista --}}
        <script>
            document.querySelectorAll('[data-menu]').forEach(menu => {
                const clave = 'menu-' + menu.dataset.menu;
                const guardar = () => { try { sessionStorage.setItem(clave, menu.scrollTop); } catch (e) {} };
                try { menu.scrollTop = sessionStorage.getItem(clave) || 0; } catch (e) {}

                const actual = menu.querySelector('nav [aria-current], [aria-current]');
                if (actual && menu.clientHeight) {
                    const m = menu.getBoundingClientRect(), o = actual.getBoundingClientRect();
                    const techo = menu.dataset.menu === 'movil' ? 80 : 0;
                    if (o.top < m.top + techo || o.bottom > m.bottom) menu.scrollTop += o.top - m.top - (m.height - o.height) / 2;
                }
                menu.addEventListener('scroll', guardar, { passive: true });
            });

            function alternarMenu() {
                const cerrado = document.documentElement.classList.toggle('menu-cerrado');
                try { localStorage.setItem('menu-cerrado', cerrado ? '1' : '0'); } catch (e) {}
            }
        </script>

        <div class="flex-1 min-w-0 flex flex-col overflow-hidden">

            <header class="bg-white shadow-sm border-b flex-shrink-0">
                <div class="flex items-center justify-between px-4 sm:px-6 py-3 sm:py-4 gap-2 sm:gap-4">
                    <button type="button" @click.stop="mobileMenuOpen = !mobileMenuOpen" aria-label="Abrir menú"
                        class="lg:hidden text-gray-600 hover:text-gray-900 transition-colors flex-shrink-0">
                        <i class="fas fa-bars text-xl"></i>
                    </button>

                    <button type="button" onclick="alternarMenu()" aria-label="Contraer o abrir el menú"
                        class="hidden lg:block text-gray-600 hover:text-gray-900 transition-colors flex-shrink-0">
                        <i class="fas fa-bars text-xl"></i>
                    </button>

                    <div class="lg:hidden flex items-center space-x-2 min-w-0">
                        <div class="w-8 h-8 bg-[#C5A049] rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-laptop-code text-white text-sm"></i>
                        </div>
                        <span class="font-bold text-gray-800 truncate text-sm">CCISUR-TI</span>
                    </div>

                    <div class="text-sm text-gray-500 flex-shrink-0" x-data="{ time: '' }" x-init="const updateTime = () => {
                        time = new Date().toLocaleString('es-ES', {
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit',
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit'
                        });
                    };
                    updateTime();
                    setInterval(updateTime, 1000);">
                        <div class="hidden md:flex items-center space-x-2">
                            <i class="fas fa-clock text-[#C5A049]"></i>
                            <span x-text="time" class="font-medium"></span>
                        </div>
                        <div class="md:hidden">
                            <span x-text="time.split(',')[1]?.trim() || ''" class="font-medium text-xs"></span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 sm:gap-3 flex-shrink-0">
                        <a href="{{ route('profile.edit') }}" title="Mi perfil"
                            class="flex items-center gap-2 px-2 py-1 rounded-lg text-sm text-gray-600 hover:text-[#0C1C3C] hover:bg-gray-100 transition-colors">
                            <x-avatar :usuario="$usuarioActual" class="w-8 h-8 text-sm" />
                            <span class="hidden lg:inline">Mi perfil</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" aria-label="Cerrar Sesión"
                                class="flex items-center px-2 py-2 text-sm text-gray-600 hover:text-red-600 transition-colors whitespace-nowrap">
                                <i class="fas fa-sign-out-alt"></i>
                                <span class="ml-2 hidden lg:inline">Cerrar Sesión</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            @isset($header)
                <div class="px-4 sm:px-6 py-3 sm:py-6 flex-shrink-0">
                    <div class="bg-white shadow-sm rounded-xl p-4 sm:p-6 border border-gray-200">
                        <h1
                            class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900 flex items-center gap-3 sm:gap-4">
                            <span
                                class="inline-block w-1 h-6 sm:h-7 lg:h-8 bg-[#C5A049] rounded-full flex-shrink-0"></span>
                            <span class="truncate">{{ $header }}</span>
                        </h1>
                    </div>
                </div>
            @endisset

            <main class="flex-1 overflow-auto px-4 sm:px-6 py-4 sm:py-6">
                <div class="bg-white shadow-sm rounded-xl p-4 sm:p-6 lg:p-8 border border-gray-200 min-h-full">
                    <div class="prose prose-sm sm:prose prose-slate max-w-none">
                        {{ $slot }}
                    </div>
                </div>
            </main>

            <footer class="bg-white border-t px-4 sm:px-6 py-3 sm:py-4 text-center flex-shrink-0">
                <div class="text-xs sm:text-sm text-gray-500">
                    &copy; {{ date('Y') }} CCISUR-TI. Todos los derechos reservados.
                    <span class="hidden sm:inline">| Sistema de Gestión Tecnológica</span>
                    <span class="hidden sm:inline">| Desarrollado por José Hernandez</span>
                </div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</body>

</html>
