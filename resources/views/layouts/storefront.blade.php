<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Thethingscorner')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-dvh flex-col bg-bg text-ink antialiased">
    <header class="sticky top-0 z-20 border-b border-border bg-surface/95 backdrop-blur">
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-5 py-4 md:px-8">
            <a href="{{ route('home') }}" class="group inline-flex items-baseline gap-2">
                <span class="font-display text-xl font-semibold tracking-tight text-primary-dark">Thethingscorner</span>
                <span class="hidden text-[10px] uppercase tracking-[0.25em] text-muted sm:inline">Bandung</span>
            </a>

            <div class="flex items-center gap-2 text-sm sm:gap-3">
                <a href="{{ route('catalog.index') }}"
                   class="rounded-full px-3 py-2 font-medium text-primary-dark transition hover:bg-primary/5">
                    Katalog
                </a>

                @auth
                    @if (! auth()->user()->isAdmin())
                        <a href="{{ route('cart.index') }}"
                           class="rounded-full px-3 py-2 font-medium text-primary-dark transition hover:bg-primary/5">
                            Keranjang
                        </a>
                        <a href="{{ route('orders.index') }}"
                           class="rounded-full px-3 py-2 font-medium text-primary-dark transition hover:bg-primary/5">
                            Pesanan
                        </a>
                        <a href="{{ route('notifications.index') }}"
                           class="relative rounded-full px-3 py-2 font-medium text-primary-dark transition hover:bg-primary/5">
                            Notifikasi
                            @php $unread = auth()->user()->unreadNotifications()->count(); @endphp
                            @if ($unread > 0)
                                <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                    {{ $unread > 9 ? '9+' : $unread }}
                                </span>
                            @endif
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-full border border-border px-4 py-2 font-medium text-muted transition hover:border-primary/30 hover:text-primary-dark">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-full px-3 py-2 font-medium text-primary-dark transition hover:bg-primary/5">
                        Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="rounded-full bg-primary px-4 py-2 font-medium text-white transition hover:bg-primary-dark">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if (session('status'))
            <div class="mx-auto mt-4 w-full max-w-6xl px-5 md:px-8">
                <div class="rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mx-auto mt-4 w-full max-w-6xl px-5 md:px-8">
                <div class="rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-border bg-surface">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-5 py-8 text-xs text-muted md:flex-row md:items-center md:justify-between md:px-8">
            <p>Handmade custom shoes · Bandung</p>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('legal.privacy') }}" class="hover:text-primary-dark">Kebijakan privasi</a>
                <a href="{{ route('legal.terms') }}" class="hover:text-primary-dark">Syarat &amp; ketentuan</a>
                <a href="{{ route('privacy.request') }}" class="hover:text-primary-dark">Permintaan data</a>
            </div>
            <p>&copy; {{ date('Y') }} Thethingscorner</p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

