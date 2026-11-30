@php
    $method = $payment->method;
    $isQris = $method === \App\Enums\PaymentMethod::Qris;

    $cells = [];

    if ($isQris) {
        $seed = abs(crc32($payment->external_id));

        for ($i = 0; $i < 64; $i++) {
            $cells[] = (($seed >> ($i % 31)) & 1) === 1;
        }
    }
@endphp

<div class="mt-6 rounded-2xl border border-border bg-bg p-5 text-sm">
    <h2 class="font-display text-xl text-primary-dark">{{ $method->label() }}</h2>

    @if ($isQris)
        <div class="mt-4 flex flex-col gap-5 sm:flex-row sm:items-center">
            <div class="w-40 rounded-2xl border border-border bg-surface p-3">
                <div class="grid grid-cols-8 gap-1" aria-hidden="true">
                    @foreach ($cells as $filled)
                        <span class="aspect-square rounded-[2px] {{ $filled ? 'bg-ink' : 'bg-surface' }}"></span>
                    @endforeach
                </div>
            </div>

            <div>
                <p class="font-medium">QR simulasi</p>
                <p class="mt-1 text-muted">
                    Ini bukan QR asli. Pada mode demo, gunakan tombol simulasi pembayaran di bawah.
                </p>
                <p class="mt-3 text-xs text-muted">Kode: {{ $payment->external_id }}</p>
            </div>
        </div>
    @elseif ($method === \App\Enums\PaymentMethod::Va)
        <p class="mt-1 text-muted">Gunakan nomor Virtual Account simulasi berikut saat membayar.</p>

        <div class="mt-4 rounded-xl border border-border bg-surface px-4 py-3">
            <p class="text-xs uppercase tracking-[0.16em] text-muted">Nomor VA</p>
            <p class="mt-1 font-display text-2xl text-primary-dark">{{ $payment->external_id }}</p>
        </div>
    @else
        <p class="mt-1 text-muted">Buka e-wallet simulasi dan masukkan kode pembayaran berikut.</p>

        <div class="mt-4 rounded-xl border border-border bg-surface px-4 py-3">
            <p class="text-xs uppercase tracking-[0.16em] text-muted">Kode pembayaran</p>
            <p class="mt-1 font-display text-2xl text-primary-dark">{{ $payment->external_id }}</p>
        </div>
    @endif

    <p class="mt-4 text-xs text-muted">
        Status pembayaran diperbarui otomatis setelah provider mengirim konfirmasi.
    </p>
</div>
