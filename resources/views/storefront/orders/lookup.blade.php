@extends('layouts.storefront')

@section('title', 'Lacak Pesanan · Thethingscorner')

@section('content')
    <section class="mx-auto w-full max-w-xl px-5 py-10 md:px-8 md:py-14">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Pesanan tamu</p>
        <h1 class="mt-3 font-display text-3xl text-primary-dark">Lacak pesanan</h1>
        <p class="mt-3 text-sm leading-6 text-muted">
            Masukkan kode pesanan dan email yang dipakai saat checkout.
        </p>

        <form method="POST" action="{{ route('guest.orders.lookup.store') }}" class="mt-8 space-y-4">
            @csrf
            <div>
                <label for="order_code" class="text-sm font-medium text-ink">Kode pesanan</label>
                <input id="order_code" name="order_code" type="text" value="{{ old('order_code') }}" required
                       class="mt-2 min-h-11 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm text-ink outline-none transition focus:border-primary/40 focus:ring-2 focus:ring-primary/10">
                @error('order_code') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="text-sm font-medium text-ink">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-2 min-h-11 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm text-ink outline-none transition focus:border-primary/40 focus:ring-2 focus:ring-primary/10">
                @error('email') <p class="mt-1 text-sm text-danger">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                    class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-dark">
                Cari pesanan
            </button>
        </form>

        <p class="mt-6 text-sm text-muted">
            Punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-primary-dark underline">Masuk di sini</a>.
        </p>
    </section>
@endsection
