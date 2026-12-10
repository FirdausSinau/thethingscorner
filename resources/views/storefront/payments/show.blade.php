@extends('layouts.storefront')

@section('title', 'Pembayaran ' . $order->order_code . ' · Thethingscorner')

@section('content')
    @php
        $manual = config('payment.manual');
        $isManual = $order->payment_method === \App\Enums\PaymentMethod::ManualTransfer;
        $isPending = $payment?->status === \App\Enums\PaymentStatus::Pending;
    @endphp

    <section class="mx-auto w-full max-w-3xl px-5 py-10 md:px-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Pembayaran</p>
                <h1 class="mt-2 font-display text-3xl text-primary-dark">{{ $order->order_code }}</h1>
                <p class="mt-2 text-sm text-muted">
                    {{ $order->status->label() }} · {{ $order->payment_method->label() }}
                </p>
            </div>

            @if ($token !== '')
                <a href="{{ route('guest.orders.show', ['order' => $order, 'token' => $token]) }}"
                   class="rounded-full border border-border px-4 py-2 text-sm font-medium text-muted transition hover:border-primary/30 hover:text-primary-dark">
                    &larr; Kembali ke pesanan
                </a>
            @else
                <a href="{{ route('orders.show', $order) }}"
                   class="rounded-full border border-border px-4 py-2 text-sm font-medium text-muted transition hover:border-primary/30 hover:text-primary-dark">
                    &larr; Kembali ke pesanan
                </a>
            @endif
        </div>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                {{ session('status') }}
            </div>
        @endif

        @if (! $payment)
            <div class="mt-8 rounded-2xl border border-border bg-surface p-6">
                <p class="font-display text-xl text-primary-dark">Pembayaran belum dibuat</p>
                <p class="mt-2 text-sm text-muted">Buat instruksi pembayaran untuk pesanan ini.</p>
                <form method="POST" action="{{ route('orders.payment.create', ['order' => $order, 'token' => $token]) }}" class="mt-5">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white hover:bg-primary-dark">
                        Buat pembayaran
                    </button>
                </form>
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-border bg-surface p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-display text-xl text-primary-dark">{{ $payment->status->label() }}</p>
                        <p class="mt-1 text-sm text-muted">Nominal: Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                        @if ($payment->expires_at)
                            <p class="mt-1 text-sm text-muted">Bayar sebelum {{ $payment->expires_at->format('d/m/Y H:i:s') }}.</p>
                        @endif
                    </div>
                    <span class="rounded-full bg-primary/10 px-3 py-1.5 text-xs font-semibold text-primary">
                        {{ $payment->provider }}
                    </span>
                </div>

                @if ($payment->status === \App\Enums\PaymentStatus::Paid)
                    <div class="mt-5 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                        Pembayaran sudah diterima. Pesanan akan diproses admin.
                    </div>
                @elseif ($payment->status === \App\Enums\PaymentStatus::Expired || $payment->status === \App\Enums\PaymentStatus::Failed)
                    <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                        Pembayaran {{ $payment->status->label() }}. Buat pembayaran baru jika pesanan masih aktif.
                    </div>
                @elseif ($isManual)
                    <div class="mt-6 rounded-xl border border-border bg-bg p-4 text-sm">
                        <p class="font-semibold">Transfer manual</p>
                        <dl class="mt-3 space-y-1">
                            <div class="flex justify-between gap-4"><dt class="text-muted">Bank</dt><dd>{{ $manual['bank_name'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-muted">Nomor rekening</dt><dd>{{ $manual['account_number'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-muted">Atas nama</dt><dd>{{ $manual['account_holder'] }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-muted">Nominal</dt><dd>Rp {{ number_format($payment->amount, 0, ',', '.') }}</dd></div>
                            <div class="flex justify-between gap-4"><dt class="text-muted">Kode pembayaran</dt><dd class="font-mono text-xs">{{ $payment->external_id }}</dd></div>
                        </dl>
                        <p class="mt-3 text-xs text-muted">Gunakan kode pesanan {{ $order->order_code }} sebagai berita transfer.</p>
                    </div>

                    @if ($payment->proof_path)
                        <div class="mt-4 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                            Bukti transfer sudah diunggah. Menunggu verifikasi admin.
                        </div>
                    @endif

                    @if ($payment->rejection_reason)
                        <div class="mt-4 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                            Bukti ditolak: {{ $payment->rejection_reason }}. Silakan unggah bukti baru.
                        </div>
                    @endif

                    @if ($isPending)
                        <form method="POST" action="{{ route('orders.payment.proof', ['order' => $order, 'token' => $token]) }}"
                              enctype="multipart/form-data" class="mt-5 space-y-3">
                            @csrf
                            <label for="proof" class="block text-sm font-medium">Upload bukti transfer</label>
                            <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,application/pdf" required
                                   class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                            <p class="text-xs text-muted">JPG, PNG, atau PDF. Maksimal 2 MB.</p>
                            @error('proof') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                            <button type="submit" class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white hover:bg-primary-dark">
                                Kirim bukti
                            </button>
                        </form>
                    @endif
                @else
                    <div class="mt-6 rounded-xl border border-border bg-bg p-4 text-sm">
                        <p class="font-semibold">Instruksi pembayaran</p>
                        <p class="mt-2 text-muted">Kode pembayaran: <strong>{{ $payment->external_id }}</strong></p>
                        <p class="mt-1 text-muted">Nominal: Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
                        <p class="mt-1 text-muted">Selesaikan pembayaran sesuai metode {{ $order->payment_method->label() }}.</p>
                    </div>

                    @if ($payment->payment_url && $isPending)
                        <a href="{{ $payment->payment_url }}" target="_blank" rel="noopener noreferrer"
                           class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white transition hover:bg-primary-dark">
                            Buka halaman pembayaran
                        </a>
                    @endif

                    @if (config('payment.fake.enabled') && $payment->provider === 'fake')
                        <form method="POST" action="{{ route('orders.payment.simulate', ['order' => $order, 'token' => $token]) }}" class="mt-5">
                            @csrf
                            <button type="submit" class="min-h-11 rounded-xl border border-primary/30 bg-primary/5 px-6 py-3 text-sm font-semibold text-primary-dark">
                                Simulasikan pembayaran
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        @endif

        @include('storefront.orders.partials.summary', ['order' => $order])
        @include('storefront.orders.partials.items', ['order' => $order])
    </section>
@endsection
