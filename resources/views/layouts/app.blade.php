<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ITDS Zoom Session Tracker')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        itds: {
                            blue: '#1E40AF',
                            darkBlue: '#1E3A8A',
                            gold: '#EAB308',
                            goldHover: '#CA8A04',
                            red: '#DC2626',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col font-sans">

    <nav class="bg-itds-blue border-b-4 border-itds-gold shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-3">
                    <img src="{{ asset('logo-itds.png') }}" alt="Logo ITDS" class="w-10 h-10 rounded-full bg-white p-0.5 border-2 border-itds-gold shadow">
                    <div>
                        <span class="text-white font-bold text-lg tracking-wide block leading-none">
                            ZOOM SESSION TRACKER
                        </span>
                        <span class="text-itds-gold text-xs font-semibold tracking-wider uppercase">
                            ITDS Lubuk Pakam — Perkuliahan Hybrid
                        </span>
                    </div>
                </div>

                @auth
                <div class="flex items-center space-x-4">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-itds-gold font-medium uppercase">
                            {{ auth()->user()->role === 'dosen' ? 'NIDN: ' : 'NIM: ' }} {{ auth()->user()->nomor_induk }}
                        </p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold px-4 py-2 rounded-lg text-sm shadow transition">
                            Keluar
                        </button>
                    </form>
                </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if(session('success'))
            <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-600 text-emerald-800 p-4 rounded-r-lg shadow-sm">
                <span class="font-medium text-sm">{{ session('success') }}</span>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} Sistem Web-Based Zoom Session Tracker — ITDS Lubuk Pakam.
    </footer>

</body>
</html>
