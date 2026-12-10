@extends('layouts.storefront')

@section('title', 'Ajukan refund · ' . $order->order_code)

@section('content')
    <section class="mx-auto w-full max-w-2xl px-5 py-10 md:px-8">
        <a href="{{ $backUrl }}" class="text-sm text-muted hover:text-primary-dark">&larr; Kembali ke pesanan</a>

        <h1 class="mt-3 font-display text-3xl text-primary-dark">Ajukan refund</h1>
        <p class="mt-2 text-sm text-muted">
            Pesanan {{ $order->order_code }} · {{ $typeLabel }}
        </p>

        @if ($errors->any())
            <div class="mt-5 rounded-xl border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" class="mt-7 space-y-5">
            @csrf

            <div class="rounded-2xl border border-border bg-surface p-5 text-sm">
                <div class="flex justify-between gap-4">
                    <span class="text-muted">Nominal pembayaran</span>
                    <span class="font-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</span>
                </div>
                <div class="mt-2 flex justify-between gap-4">
                    <span class="text-muted">Total pesanan</span>
                    <span>Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                </div>
            </div>

            <div>
                <label for="amount" class="block text-sm font-medium">Nominal refund</label>
                <input id="amount" name="amount" type="number" min="1" max="{{ $payment->amount }}"
                       value="{{ old('amount', $payment->amount) }}" readonly required
                       class="mt-1 min-h-11 w-full rounded-xl border border-border bg-bg px-4 py-2.5 text-sm">
                <p class="mt-1 text-xs text-muted">Refund Fase 1 dikembalikan penuh sesuai nominal pembayaran.</p>
            </div>

            <div>
                <label for="reason" class="block text-sm font-medium">Alasan</label>
                <textarea id="reason" name="reason" rows="4" required maxlength="1000"
                          class="mt-1 w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm">{{ old('reason') }}</textarea>
            </div>

            <div>
                <label for="evidence" class="block text-sm font-medium">Bukti</label>
                <input id="evidence" name="evidence" type="file" accept="image/jpeg,image/png,application/pdf"
                       @if (in_array($type, [\App\Models\Refund::TYPE_AFTER_DELIVERY, \App\Models\Refund::TYPE_LOST], true)) required @endif
                       class="mt-1 block w-full rounded-xl border border-border bg-surface px-4 py-2.5 text-sm">
                <p class="mt-1 text-xs text-muted">JPG, PNG, atau PDF maksimal 2 MB. Wajib untuk refund setelah diterima dan paket hilang.</p>
            </div>

            <label class="flex items-start gap-2 text-sm text-muted">
                <input type="checkbox" name="terms" value="1" required @checked(old('terms'))
                       class="mt-0.5 h-4 w-4 rounded border-border">
                <span>Saya menyetujui syarat refund dan menyatakan data yang saya berikan benar.</span>
            </label>

            <button type="submit"
                    class="min-h-11 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white hover:bg-primary-dark">
                Kirim pengajuan refund
            </button>
        </form>
    </section>
@endsection
