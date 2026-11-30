@php
    $manual = config('payment.manual');
    $maxKb = (int) config('payment.proof.max_kb', 2048);
@endphp

<div class="mt-6 rounded-2xl border border-border bg-bg p-5 text-sm">
    <h2 class="font-display text-xl text-primary-dark">Transfer manual</h2>
    <p class="mt-1 text-muted">
        Transfer sesuai nominal tagihan, lalu unggah bukti transfer di bawah.
    </p>

    <dl class="mt-4 space-y-2">
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Bank</dt>
            <dd class="font-medium">{{ $manual['bank_name'] }}</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Nomor rekening</dt>
            <dd class="font-medium">{{ $manual['account_number'] }}</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt class="text-muted">Atas nama</dt>
            <dd class="font-medium">{{ $manual['account_holder'] }}</dd>
        </div>
        <div class="flex justify-between gap-3 border-t border-border pt-2">
            <dt class="text-muted">Nominal</dt>
            <dd class="font-semibold">Rp {{ number_format($payment->amount, 0, ',', '.') }}</dd>
        </div>
    </dl>

    @if ($payment->proof_path)
        <div class="mt-4 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-success">
            Bukti transfer sudah diunggah. Menunggu verifikasi admin.
        </div>
    @endif

    <form method="POST"
          action="{{ route('payments.proof', ['order' => $order->order_code]) }}"
          enctype="multipart/form-data"
          class="mt-5 space-y-3">
        @csrf

        <div>
            <label for="proof" class="block font-medium">
                Upload bukti transfer
            </label>
            <p class="mt-1 text-xs text-muted">JPG, PNG, atau PDF. Maksimal {{ number_format($maxKb / 1024, 1, ',', '.') }} MB.</p>
            <input id="proof"
                   name="proof"
                   type="file"
                   required
                   accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                   class="mt-2 block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-primary/10 file:px-3 file:py-1 file:text-xs file:font-medium file:text-primary-dark">

            @error('proof')
                <p class="mt-2 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-dark">
            Unggah bukti
        </button>
    </form>
</div>
