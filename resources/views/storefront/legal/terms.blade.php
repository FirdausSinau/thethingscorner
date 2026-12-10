@extends('layouts.storefront')

@section('title', 'Syarat dan Ketentuan · Thethingscorner')

@section('content')
    <article class="mx-auto w-full max-w-3xl px-5 py-10 md:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Legal</p>
        <h1 class="mt-2 font-display text-3xl text-primary-dark">Syarat dan Ketentuan</h1>
        <p class="mt-2 text-sm text-muted">Versi {{ config('privacy.version') }}</p>

        @if (config('privacy.is_draft'))
            <div class="mt-6 rounded-xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-ink">
                Dokumen ini masih draf. Syarat refund, retur, biaya kirim, dan produk custom akan diisi setelah client memberikan T&C resmi.
            </div>
        @endif

        <div class="mt-8 space-y-8 text-sm leading-7 text-ink">
            <section>
                <h2 class="font-display text-xl text-primary-dark">1. Pesanan</h2>
                <p class="mt-2">
                    Pesanan dianggap sah setelah pembayaran diterima atau diverifikasi admin. Stok dialokasikan
                    saat checkout dan dapat dilepas bila pembayaran kedaluwarsa.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">2. Harga dan pembayaran</h2>
                <p class="mt-2">
                    Harga ditampilkan dalam Rupiah. Metode pembayaran dapat berubah sesuai ketersediaan provider.
                    Transfer manual diverifikasi berdasarkan bukti yang diunggah.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">3. Pengiriman</h2>
                <p class="mt-2">
                    Ongkir dihitung dari berat dan tujuan. Nomor resi dan status pengiriman ditampilkan di halaman
                    pesanan. Paket yang hilang atau dikembalikan akan ditangani melalui proses refund.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">4. Refund dan retur</h2>
                <p class="mt-2">
                    Refund sebelum pengiriman, setelah pesanan selesai, paket returned, dan paket lost diproses
                    oleh Admin Master. Refund setelah diterima memerlukan bukti dan persetujuan T&C. Barang yang
                    kembali masuk stok hanya untuk retur; paket hilang tidak menambah stok. Detail batas waktu,
                    biaya kirim, dan pengecualian produk custom menunggu T&C final client.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">5. Custom PO</h2>
                <p class="mt-2">
                    Produk custom mengikuti ketentuan khusus yang disepakati saat pemesanan. Pembatalan produk
                    custom dapat dibatasi.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">6. Kontak</h2>
                <p class="mt-2">
                    Pertanyaan tentang pesanan atau syarat ini dapat dikirim ke
                    <a href="mailto:{{ config('privacy.dpo_email') }}" class="font-semibold text-primary underline">{{ config('privacy.dpo_email') }}</a>.
                </p>
            </section>
        </div>
    </article>
@endsection
