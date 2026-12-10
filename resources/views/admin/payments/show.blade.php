@extends('layouts.admin')

@section('title', 'Pembayaran ' . $payment->external_id . ' · Thethingscorner')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-muted">Pembayaran</p>
            <h1 class="mt-2 font-display text-3xl text-primary-dark">{{ $payment->external_id }}</h1>
            <p class="mt-2 text-sm text-muted">
                {{ $payment->provider }} · {{ $payment->method->label() }} · {{ $payment->status->label() }}
            </p>
        </div>
        <a href="{{ route('admin.payments.index') }}" class="rounded-full border border-border px-4 py-2 text-sm font-medium text-muted">
            &larr; Kembali
        </a>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
            @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
        </div>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <div class="rounded-2xl border border-border bg-surface p-5 text-sm">
            <h2 class="font-display text-xl text-primary-dark">Informasi pembayaran</h2>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Pesanan</dt><dd><a href="{{ route('admin.orders.show', $payment->order) }}" class="font-medium text-primary-dark underline">{{ $payment->order?->order_code }}</a></dd></div>
                <div><dt class="text-xs text-muted">Nominal</dt><dd>Rp {{ number_format($payment->amount, 0, ',', '.') }}</dd></div>
                <div><dt class="text-xs text-muted">Dibuat</dt><dd>{{ $payment->created_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-xs text-muted">Kedaluwarsa</dt><dd>{{ $payment->expires_at?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-xs text-muted">Dibayar</dt><dd>{{ $payment->paid_at?->format('d/m/Y H:i') ?? '-' }}</dd></div>
                <div><dt class="text-xs text-muted">Diverifikasi</dt><dd>{{ $payment->verifier?->name ?? '-' }}</dd></div>
            </dl>

            @if ($payment->proof_path)
                <a href="{{ route('admin.payments.proof', $payment) }}"
                   class="mt-5 inline-flex rounded-xl border border-primary/30 bg-primary/5 px-4 py-2 text-sm font-semibold text-primary-dark">
                    Lihat bukti transfer
                </a>
            @else
                <p class="mt-5 text-sm text-muted">Belum ada bukti transfer.</p>
            @endif

            @if ($payment->rejection_reason)
                <p class="mt-4 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                    Ditolak: {{ $payment->rejection_reason }}
                </p>
            @endif
        </div>

        <div class="rounded-2xl border border-border bg-surface p-5 text-sm">
            <h2 class="font-display text-xl text-primary-dark">Pesanan</h2>
            <p class="mt-3">Penerima: {{ $payment->order?->recipient }}</p>
            <p class="text-muted">{{ $payment->order?->address }}</p>
            <p class="text-muted">{{ $payment->order?->city }} {{ $payment->order?->postal_code }}</p>
            <p class="mt-2">Total: Rp {{ number_format($payment->order?->total ?? 0, 0, ',', '.') }}</p>

            <ul class="mt-4 space-y-2 border-t border-border pt-3">
                @foreach ($payment->order?->items ?? [] as $item)
                    <li class="flex justify-between gap-3">
                        <span>{{ $item->product_name }} ({{ $item->color }}, {{ $item->size }}) x{{ $item->qty }}</span>
                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    @if ($payment->provider === 'manual' && $payment->status === \App\Enums\PaymentStatus::Pending)
        <div class="mt-5 grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="rounded-2xl border border-success/20 bg-success/5 p-5">
                @csrf
                <p class="font-semibold text-success">Verifikasi pembayaran</p>
                <p class="mt-1 text-sm text-muted">Pastikan nominal dan bukti transfer sesuai.</p>
                <button type="submit" class="mt-4 min-h-11 rounded-xl bg-success px-5 py-2.5 text-sm font-semibold text-white">
                    Verifikasi
                </button>
            </form>

            <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" class="rounded-2xl border border-danger/20 bg-danger/5 p-5">
                @csrf
                <label for="note" class="font-semibold text-danger">Tolak bukti</label>
                <textarea id="note" name="note" rows="3" required
                          class="mt-2 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm"
                          placeholder="Alasan penolakan"></textarea>
                <button type="submit" class="mt-3 min-h-11 rounded-xl bg-danger px-5 py-2.5 text-sm font-semibold text-white">
                    Tolak
                </button>
            </form>
        </div>
    @endif
@endsection
