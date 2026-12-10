@extends('layouts.admin')

@section('title', 'Permintaan Data · Thethingscorner')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-muted">Privasi</p>
            <h1 class="mt-2 font-display text-3xl text-primary-dark">Permintaan data</h1>
            <p class="mt-2 text-sm text-muted">Permintaan akses, koreksi, penghapusan, portabilitas, dan keberatan.</p>
        </div>

        <form method="GET" action="{{ route('admin.privacy-requests.index') }}" class="flex items-end gap-2">
            <div>
                <label for="status" class="text-xs font-medium text-muted">Status</label>
                <select id="status" name="status" class="mt-1 rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">Filter</button>
        </form>
    </div>

    @if (session('status'))
        <div class="mt-5 rounded-xl border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">{{ session('status') }}</div>
    @endif

    <div class="mt-6 space-y-4">
        @forelse ($requests as $privacyRequest)
            <article class="rounded-2xl border border-border bg-surface p-5 text-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $privacyRequest->typeLabel() }} · {{ $privacyRequest->email }}</p>
                        <p class="text-xs text-muted">
                            {{ $privacyRequest->created_at->format('d/m/Y H:i') }}
                            · {{ $privacyRequest->statusLabel() }}
                            @if ($privacyRequest->user)
                                · akun {{ $privacyRequest->user->name }}
                            @endif
                        </p>
                    </div>
                    <span class="rounded-full bg-bg px-3 py-1 text-xs font-semibold text-muted">
                        #{{ $privacyRequest->id }}
                    </span>
                </div>

                <p class="mt-3 whitespace-pre-line text-muted">{{ $privacyRequest->details }}</p>

                @if ($privacyRequest->notes)
                    <p class="mt-3 rounded-xl border border-border bg-bg px-4 py-3 text-muted">
                        Catatan: {{ $privacyRequest->notes }}
                    </p>
                @endif

                @if ($privacyRequest->status === \App\Models\PrivacyRequest::STATUS_REQUESTED)
                    <form method="POST" action="{{ route('admin.privacy-requests.handle', $privacyRequest) }}" class="mt-4 grid gap-3 sm:grid-cols-[140px_1fr_auto]">
                        @csrf
                        <select name="status" class="rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                            <option value="handled">Selesai</option>
                            <option value="rejected">Tolak</option>
                        </select>
                        <input name="notes" placeholder="Catatan tindakan" maxlength="2000"
                               class="rounded-lg border border-border bg-surface px-3 py-2 text-sm">
                        <button type="submit" class="min-h-10 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary-dark">
                            Simpan
                        </button>
                    </form>
                @elseif ($privacyRequest->handler)
                    <p class="mt-3 text-xs text-muted">
                        Ditangani {{ $privacyRequest->handler->name }} pada {{ $privacyRequest->handled_at?->format('d/m/Y H:i') }}.
                    </p>
                @endif
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-border bg-surface px-5 py-10 text-center text-sm text-muted">
                Belum ada permintaan data.
            </p>
        @endforelse
    </div>

    <div class="mt-6">{{ $requests->links() }}</div>
@endsection
