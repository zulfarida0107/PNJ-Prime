@extends('auth.layouts.auth')

@section('title', 'Lupa Password Mitra Industri B2B')

@section('content')
@php
    $isStepTwo = is_array($resetState) && ! empty($resetState['email']) && ! empty($resetState['demo_code']);
@endphp

{{-- Top Accent Strip --}}
<div class="h-1 w-full bg-[#00877A] shrink-0"></div>

{{-- Header Card --}}
<div class="px-6 pt-3 pb-2.5 text-center shrink-0">
    <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#E6F4F2] border border-[#00877A]/20 text-[#00877A] text-[10px] font-bold tracking-wide uppercase mb-1">
        <span class="w-1.5 h-1.5 rounded-full bg-[#00877A]"></span>
        <span>Pemulihan Akun Mitra B2B</span>
    </div>
    <h1 class="text-base font-bold text-[#0F172A] tracking-tight">Lupa Password Mitra Industri</h1>
    <p class="mt-0.5 text-[11px] text-slate-500 leading-snug">
        @if ($isStepTwo)
            Masukkan kode verifikasi 6 digit dan buat kata sandi baru untuk akun kemitraan Anda.
        @else
            Verifikasi identitas badan usaha untuk mengatur ulang kata sandi akun Mitra B2B.
        @endif
    </p>
</div>

{{-- Indikator Progres 2 Langkah --}}
<div class="grid grid-cols-2 border-y border-slate-200 text-[11px] shrink-0">
    <div class="flex items-center justify-center gap-1.5 py-1.5 {{ $isStepTwo ? 'bg-slate-50/70 text-[#00877A] font-semibold' : 'bg-white text-[#00877A] font-bold border-b-2 border-[#00877A]' }}">
        <span class="flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold {{ $isStepTwo ? 'bg-[#00877A] text-white' : 'bg-[#E6F4F2] text-[#00877A] border border-[#00877A]/30' }}">
            @if ($isStepTwo)
                <svg width="10" height="10" class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            @else
                1
            @endif
        </span>
        <span>Verifikasi Identitas</span>
    </div>
    <div class="flex items-center justify-center gap-1.5 py-1.5 {{ $isStepTwo ? 'bg-white text-[#00877A] font-bold border-b-2 border-[#00877A]' : 'bg-slate-50/50 text-slate-400 font-semibold' }}">
        <span class="flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold {{ $isStepTwo ? 'bg-[#E6F4F2] text-[#00877A] border border-[#00877A]/30' : 'bg-slate-100 text-slate-400 border border-slate-200' }}">
            2
        </span>
        <span>Password Baru</span>
    </div>
</div>

{{-- Body Card --}}
<div class="flex-1 px-6 py-4 flex flex-col justify-between gap-3">
    <div class="space-y-2.5">
        {{-- Flash & Status Messages --}}
        @if (session('success'))
            <div class="flex items-start gap-2 px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] leading-snug">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-emerald-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error') || ! empty($expiredNotice))
            <div class="flex items-start gap-2 px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] leading-snug">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-rose-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span>{{ session('error') ?: $expiredNotice }}</span>
            </div>
        @endif

        @if (session('info'))
            <div class="flex items-start gap-2 px-2.5 py-1.5 rounded-lg bg-sky-50 border border-sky-200 text-sky-800 text-[11px] leading-snug">
                <svg width="14" height="14" class="w-3.5 h-3.5 text-sky-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if (! $isStepTwo)
            {{-- ============================================================= --}}
            {{-- LANGKAH 1: VERIFIKASI IDENTITAS (EMAIL KEMITRAAN + NPWP)      --}}
            {{-- ============================================================= --}}
            <div class="flex items-start gap-2 px-3 py-2 rounded-lg bg-[#E6F4F2]/70 border border-[#00877A]/20">
                <svg width="16" height="16" class="w-4 h-4 text-[#00877A] shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                    <path d="m9 12 2 2 4-4"></path>
                </svg>
                <p class="text-[11px] text-slate-600 leading-snug">
                    Masukkan <strong class="text-[#0F172A]">Email Kemitraan</strong> dan <strong class="text-[#0F172A]">NPWP Badan Usaha</strong> yang terdaftar. Sistem akan menerbitkan kode verifikasi 6 digit yang berlaku selama 10 menit.
                </p>
            </div>

            <form action="{{ route('password.mitra.verify') }}" method="POST" class="space-y-2.5">
                @csrf

                {{-- Email Kemitraan --}}
                <div>
                    <label for="reset_email" class="block text-[11px] font-semibold text-slate-700 mb-0.5">
                        Email Kemitraan <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </span>
                        <input type="email"
                               id="reset_email"
                               name="email"
                               value="{{ old('email') }}"
                               required
                               autocomplete="email"
                               placeholder="nama@perusahaan.co.id"
                               class="w-full h-9 pl-9 pr-3 text-xs text-[#0F172A] placeholder:text-slate-400 bg-white border {{ $errors->has('email') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/20' }} rounded-lg focus:outline-none focus:ring-2 transition-colors">
                    </div>
                    @error('email')
                        <p class="mt-0.5 text-[10px] font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- NPWP Badan Usaha --}}
                <div>
                    <label for="reset_npwp" class="block text-[11px] font-semibold text-slate-700 mb-0.5">
                        NPWP Badan Usaha <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                        </span>
                        <input type="text"
                               id="reset_npwp"
                               name="npwp"
                               value="{{ old('npwp') }}"
                               required
                               inputmode="numeric"
                               maxlength="30"
                               placeholder="Contoh: 0123456789012345"
                               class="tabular-nums w-full h-9 pl-9 pr-3 text-xs text-[#0F172A] placeholder:text-slate-400 bg-white border {{ $errors->has('npwp') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/20' }} rounded-lg focus:outline-none focus:ring-2 transition-colors">
                    </div>
                    @error('npwp')
                        <p class="mt-0.5 text-[10px] font-medium text-rose-600">{{ $message }}</p>
                    @else
                        <p class="mt-0.5 text-[10px] text-slate-400">Masukkan 15–16 digit NPWP perusahaan sesuai data registrasi KYC.</p>
                    @enderror
                </div>

                {{-- Tombol Lanjutkan --}}
                <button type="submit"
                        class="w-full h-9 inline-flex items-center justify-center gap-2 bg-[#00877A] hover:bg-[#006E63] text-white text-xs font-bold px-4 rounded-xl transition-colors">
                    <span>Verifikasi Identitas &amp; Kirim Kode</span>
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>
        @else
            {{-- ============================================================= --}}
            {{-- LANGKAH 2: SIMULASI NOTIFIKASI EMAIL LOKAL + PASSWORD BARU    --}}
            {{-- ============================================================= --}}
            <div class="rounded-xl border border-[#00877A]/25 bg-[#E6F4F2]/55 p-3 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="inline-flex items-center gap-1.5 text-[10px] font-bold tracking-wide text-[#00877A] uppercase">
                        <svg width="13" height="13" class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <span>Simulasi Notifikasi Email Lokal</span>
                    </div>
                    <span id="reset-countdown-badge"
                          data-remaining="{{ (int) ($resetState['remaining_seconds'] ?? 600) }}"
                          class="tabular-nums inline-flex items-center gap-1 rounded-full bg-white border border-[#00877A]/20 px-2 py-0.5 text-[10px] font-bold text-[#00877A]">
                        Berlaku 10:00
                    </span>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-lg bg-white border border-slate-200/80 px-3 py-2">
                    <div class="min-w-0">
                        <p class="truncate text-[10px] font-semibold text-slate-700">
                            {{ $resetState['company_name'] ?? 'Mitra B2B' }}
                        </p>
                        <p class="truncate text-[10px] text-slate-500">
                            Kepada: <span class="font-medium text-slate-700">{{ $resetState['email'] }}</span>
                        </p>
                        @if (! empty($resetState['npwp_masked']))
                            <p class="tabular-nums text-[9.5px] text-slate-400">
                                NPWP: {{ $resetState['npwp_masked'] }} &bull; {{ $resetState['issued_at'] ?? '' }}
                            </p>
                        @endif
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="text-[9.5px] font-semibold tracking-wide text-slate-400 uppercase">Kode Verifikasi</p>
                        <div class="mt-0.5 flex items-center gap-1.5">
                            <span id="sim-otp-code" class="tabular-nums text-base font-extrabold tracking-[0.22em] text-[#00877A]">
                                {{ $resetState['demo_code'] }}
                            </span>
                            <button type="button"
                                    id="copy-sim-otp-btn"
                                    data-code="{{ $resetState['demo_code'] }}"
                                    class="rounded-md border border-[#00877A]/25 bg-[#E6F4F2] px-2 py-0.5 text-[10px] font-bold text-[#00877A] hover:bg-[#00877A] hover:text-white transition-colors">
                                Pakai
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <form action="{{ route('password.mitra.reset') }}" method="POST" class="space-y-2">
                @csrf

                {{-- Kode Verifikasi 6 Digit --}}
                <div>
                    <label for="reset_code" class="block text-[11px] font-semibold text-slate-700 mb-0.5">
                        Kode Verifikasi 6 Digit <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="reset_code"
                           name="code"
                           value="{{ old('code') }}"
                           required
                           maxlength="6"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           placeholder="Masukkan 6 digit kode verifikasi"
                           class="tabular-nums tracking-[0.2em] w-full h-9 px-3 text-xs font-semibold text-[#0F172A] placeholder:tracking-normal placeholder:font-normal placeholder:text-slate-400 bg-white border {{ $errors->has('code') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/20' }} rounded-lg focus:outline-none focus:ring-2 transition-colors">
                    @error('code')
                        <p class="mt-0.5 text-[10px] font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Password Baru & Konfirmasi --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <label for="reset_new_password" class="block text-[11px] font-semibold text-slate-700 mb-0.5">
                            Password Baru <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password"
                                   id="reset_new_password"
                                   name="password"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Min. 8 karakter"
                                   class="w-full h-9 pl-3 pr-8 text-xs text-[#0F172A] placeholder:text-slate-400 bg-white border {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/20' }} rounded-lg focus:outline-none focus:ring-2 transition-colors">
                            <button type="button"
                                    data-toggle-password="reset_new_password"
                                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                                    aria-label="Tampilkan atau sembunyikan password baru">
                                <svg data-eye-open width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-eye-closed width="14" height="14" class="w-3.5 h-3.5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="reset_new_password_confirmation" class="block text-[11px] font-semibold text-slate-700 mb-0.5">
                            Konfirmasi Password <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password"
                                   id="reset_new_password_confirmation"
                                   name="password_confirmation"
                                   required
                                   minlength="8"
                                   autocomplete="new-password"
                                   placeholder="Ulangi password baru"
                                   class="w-full h-9 pl-3 pr-8 text-xs text-[#0F172A] placeholder:text-slate-400 bg-white border {{ $errors->has('password') ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-[#00877A] focus:ring-[#00877A]/20' }} rounded-lg focus:outline-none focus:ring-2 transition-colors">
                            <button type="button"
                                    data-toggle-password="reset_new_password_confirmation"
                                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                <svg data-eye-open width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg data-eye-closed width="14" height="14" class="w-3.5 h-3.5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
                @error('password')
                    <p class="-mt-1 text-[10px] font-medium text-rose-600">{{ $message }}</p>
                @enderror

                {{-- Tombol Simpan --}}
                <button type="submit"
                        class="w-full h-9 inline-flex items-center justify-center gap-2 bg-[#00877A] hover:bg-[#006E63] text-white text-xs font-bold px-4 rounded-xl transition-colors">
                    <svg width="14" height="14" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    <span>Simpan Password Baru</span>
                </button>
            </form>
        @endif
    </div>

    {{-- Bottom Utility Row --}}
    <div class="pt-1 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px]">
        @if ($isStepTwo)
            <form action="{{ route('password.mitra.cancel') }}" method="POST">
                @csrf
                <button type="submit" class="font-semibold text-slate-500 hover:text-[#00877A] transition-colors">
                    &larr; Ganti Email / Ulangi Verifikasi
                </button>
            </form>
        @else
            <span class="text-[10.5px] text-slate-400">Khusus akun Mitra Industri B2B</span>
        @endif

        <a href="{{ route('login.mitra') }}" class="font-semibold text-[#00877A] hover:text-[#006E63] transition-colors">
            Kembali ke Login Mitra
        </a>
    </div>
</div>

{{-- Footer Card --}}
<div class="bg-slate-50 border-t border-slate-100 px-6 py-2 text-center text-[11px] text-slate-500 shrink-0">
    Butuh bantuan verifikasi NPWP atau akun kemitraan?
    <span class="font-semibold text-slate-700">kemitraan@pnj.ac.id</span>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const useBtn = document.getElementById('copy-sim-otp-btn');
        const codeInput = document.getElementById('reset_code');
        if (useBtn && codeInput) {
            useBtn.addEventListener('click', function () {
                const code = useBtn.getAttribute('data-code') || '';
                codeInput.value = code;
                codeInput.focus();
                useBtn.textContent = 'Terisi';
                setTimeout(function () {
                    useBtn.textContent = 'Pakai';
                }, 1500);
            });
        }

        const badge = document.getElementById('reset-countdown-badge');
        if (badge) {
            let remaining = parseInt(badge.getAttribute('data-remaining') || '0', 10);

            function renderCountdown() {
                if (remaining <= 0) {
                    badge.textContent = 'Kedaluwarsa';
                    badge.classList.remove('text-[#00877A]', 'border-[#00877A]/20');
                    badge.classList.add('text-rose-600', 'border-rose-200', 'bg-rose-50');
                    return;
                }
                const mins = Math.floor(remaining / 60);
                const secs = remaining % 60;
                badge.textContent = 'Berlaku ' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            }

            renderCountdown();
            const timer = setInterval(function () {
                remaining -= 1;
                renderCountdown();
                if (remaining <= 0) {
                    clearInterval(timer);
                }
            }, 1000);
        }
    })();
</script>
@endpush
