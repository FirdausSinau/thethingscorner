@extends('layouts.storefront')

@section('title', 'Permintaan Data · Thethingscorner')

@section('content')
    <section class="mx-auto w-full max-w-2xl px-5 py-10 md:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Privasi</p>
        <h1 class="mt-2 font-display text-3xl text-primary-dark">Permintaan data pribadi</h1>
        <p class="mt-2 text-sm text-muted">
            Gunakan formulir ini untuk meminta akses, koreksi, penghapusan, portabilitas, atau keberatan
            atas pemrosesan data. Kami akan memverifikasi identitas sebelum memproses.
        </p>

        @if (session('status'))
            <div class="mt-5 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('privacy.request.store') }}" class="mt-7 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" required value="{{ old('email', auth()->user()?->email) }}"
                       class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm">
            </div>

            <div>
                <label for="type" class="block text-sm font-medium">Jenis permintaan</label>
                <select id="type" name="type" required
                        class="mt-1 min-h-11 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm">
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="details" class="block text-sm font-medium">Detail permintaan</label>
                <textarea id="details" name="details" rows="5" required maxlength="3000"
                          class="mt-1 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm">{{ old('details') }}</textarea>
            </div>

            <label class="flex items-start gap-2 text-sm text-muted">
                <input type="checkbox" name="accepted" value="1" required @checked(old('accepted'))
                       class="mt-0.5 h-4 w-4 rounded border-border">
                <span>
                    Saya menyatakan data yang saya berikan benar dan menyetujui pemrosesan permintaan ini sesuai
                    <a href="{{ route('legal.privacy') }}" class="font-semibold text-primary underline">kebijakan privasi</a>.
                </span>
            </label>

            <button type="submit" class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white hover:bg-primary-dark">
                Kirim permintaan
            </button>
        </form>
    </section>
@endsection
