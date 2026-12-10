@extends('layouts.storefront')

@section('title', 'Kebijakan Privasi · Thethingscorner')

@section('content')
    <article class="mx-auto w-full max-w-3xl px-5 py-10 md:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-accent">Legal</p>
        <h1 class="mt-2 font-display text-3xl text-primary-dark">Kebijakan Privasi</h1>
        <p class="mt-2 text-sm text-muted">Versi {{ config('privacy.version') }}</p>

        @if (config('privacy.is_draft'))
            <div class="mt-6 rounded-xl border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-ink">
                Dokumen ini masih draf. Kebijakan final, masa retensi, dan kontak DPO akan diisi setelah client memberikan teks resmi.
            </div>
        @endif

        <div class="mt-8 space-y-8 text-sm leading-7 text-ink">
            <section>
                <h2 class="font-display text-xl text-primary-dark">1. Pengendali data</h2>
                <p class="mt-2">
                    {{ config('privacy.controller') }} adalah pengendali data pribadi untuk layanan toko ini.
                    Pertanyaan, permintaan akses, koreksi, atau penghapusan data dapat dikirim ke
                    <a href="mailto:{{ config('privacy.dpo_email') }}" class="font-semibold text-primary underline">{{ config('privacy.dpo_email') }}</a>.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">2. Data yang dikumpulkan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Nama, email, nomor telepon, dan alamat pengiriman.</li>
                    <li>Riwayat pesanan, pembayaran, pengiriman, dan refund.</li>
                    <li>Data akun: email, password terenkripsi, dan preferensi alamat.</li>
                    <li>Data teknis: alamat IP, user agent, dan log keamanan.</li>
                    <li>Bukti pembayaran dan bukti refund yang diunggah.</li>
                </ul>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">3. Tujuan dan dasar pemrosesan</h2>
                <p class="mt-2">
                    Data dipakai untuk memproses pesanan, pembayaran, pengiriman, refund, layanan pelanggan,
                    keamanan akun, pencegahan penyalahgunaan, dan kewajiban hukum. Dasar pemrosesan adalah
                    pelaksanaan kontrak, persetujuan, kewajiban hukum, dan kepentingan sah yang sah.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">4. Pembagian data</h2>
                <p class="mt-2">
                    Data dapat dibagikan seperlunya kepada penyedia pembayaran (Midtrans), penyedia pengiriman
                    (Biteship), dan penyedia infrastruktur. Data tidak dijual kepada pihak lain.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">5. Retensi</h2>
                <p class="mt-2">{{ config('privacy.retention') }}</p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">6. Hak subjek data</h2>
                <p class="mt-2">
                    Anda berhak meminta akses, koreksi, penghapusan, pembatasan, portabilitas, dan keberatan
                    atas pemrosesan data. Permintaan akan diverifikasi dan diproses sesuai kebijakan client.
                </p>
                <a href="{{ route('privacy.request') }}"
                   class="mt-3 inline-flex min-h-11 items-center rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-dark">
                    Ajukan permintaan data
                </a>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">7. Keamanan</h2>
                <p class="mt-2">
                    Akses admin dibatasi berdasarkan peran, bukti transfer dan bukti refund disimpan di penyimpanan
                    privat, perubahan admin dicatat dalam audit log, dan webhook provider diverifikasi.
                </p>
            </section>

            <section>
                <h2 class="font-display text-xl text-primary-dark">8. Perubahan kebijakan</h2>
                <p class="mt-2">
                    Versi baru akan dicatat bersama persetujuan pengguna. Tanggal dan versi persetujuan disimpan
                    untuk keperluan audit.
                </p>
            </section>
        </div>
    </article>
@endsection
