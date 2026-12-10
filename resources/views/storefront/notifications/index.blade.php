@extends('layouts.storefront')

@section('title', 'Notifikasi · Thethingscorner')

@section('content')
    <section class="mx-auto w-full max-w-3xl px-5 py-10 md:px-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Pesanan</p>
                <h1 class="mt-2 font-display text-3xl text-primary-dark">Notifikasi</h1>
            </div>

            @if ($notifications->isNotEmpty())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="min-h-10 rounded-xl border border-border px-4 py-2 text-sm font-medium text-muted hover:border-primary/30 hover:text-primary-dark">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="mt-8 rounded-2xl border border-dashed border-border bg-surface px-6 py-12 text-center text-sm text-muted">
                Belum ada notifikasi.
            </div>
        @else
            <div class="mt-6 space-y-3">
                @foreach ($notifications as $notification)
                    <article class="rounded-2xl border {{ $notification->read_at ? 'border-border bg-surface' : 'border-primary/20 bg-primary/5' }} p-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $notification->data['title'] ?? 'Notifikasi' }}</p>
                                <p class="mt-1 text-muted">{{ $notification->data['body'] ?? '' }}</p>
                                <p class="mt-2 text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</p>
                            </div>

                            @if (! $notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-semibold text-primary underline">
                                        Tandai dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        @if (! empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}"
                               class="mt-3 inline-flex text-xs font-semibold text-primary-dark underline">
                                Buka pesanan
                            </a>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="mt-6">{{ $notifications->links() }}</div>
        @endif
    </section>
@endsection
