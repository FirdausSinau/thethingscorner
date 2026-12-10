@extends('layouts.admin')

@section('title', 'Pembayaran Admin · Thethingscorner')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-muted">Operasional</p>
            <h1 class="mt-2 font-display text-3xl text-primary-dark">Pembayaran</h1>
            <p class="mt-2 text-sm text-muted">Antrean verifikasi transfer manual dan status pembayaran.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="status" class="text-xs font-medium text-muted">Status</label>
            <select id="status" name="status" class="mt-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="provider" class="text-xs font-medium text-muted">Provider</label>
            <input id="provider" name="provider" value="{{ request('provider') }}" placeholder="manual / fake"
                   class="mt-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm">
        </div>
        <div class="min-w-56 flex-1">
            <label for="q" class="text-xs font-medium text-muted">Cari</label>
            <input id="q" name="q" value="{{ request('q') }}" placeholder="Kode pesanan atau external ID"
                   class="mt-1 w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm">
        </div>
        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">
            Filter
        </button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-border bg-surface">
        <table class="min-w-full text-sm">
            <thead class="bg-bg text-left text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">External ID</th>
                    <th class="px-4 py-3">Pesanan</th>
                    <th class="px-4 py-3">Provider</th>
                    <th class="px-4 py-3">Metode</th>
                    <th class="px-4 py-3">Nominal</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Dibuat</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $payment->external_id }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.orders.show', $payment->order) }}" class="font-medium text-primary-dark underline">
                                {{ $payment->order?->order_code ?? '-' }}
                            </a>
                        </td>
                        <td class="px-4 py-3">{{ $payment->provider }}</td>
                        <td class="px-4 py-3">{{ $payment->method->label() }}</td>
                        <td class="px-4 py-3">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">{{ $payment->status->label() }}</td>
                        <td class="px-4 py-3">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.payments.show', $payment) }}" class="font-medium text-primary-dark underline">Detail</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-muted">Belum ada pembayaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $payments->links() }}</div>
@endsection
