@extends('layouts.app')

@section('title', 'Pengaturan Profil - SIMJAR')

@section('content')
    @php
        $dashboardUrl = \Illuminate\Support\Facades\Route::has('guru.dashboard')
            ? route('guru.dashboard')
            : (\Illuminate\Support\Facades\Route::has('dashboard')
                ? route('dashboard')
                : url('/dashboard'));

        $countryCodes = [
            '+62' => 'ID (+62)',
            '+60' => 'MY (+60)',
            '+65' => 'SG (+65)',
            '+673' => 'BN (+673)',
            '+63' => 'PH (+63)',
            '+66' => 'TH (+66)',
            '+84' => 'VN (+84)',
            '+81' => 'JP (+81)',
            '+82' => 'KR (+82)',
            '+86' => 'CN (+86)',
            '+1'  => 'US/CA (+1)',
            '+44' => 'UK (+44)',
            '+61' => 'AU (+61)',
            '+966' => 'SA (+966)',
            '+971' => 'AE (+971)',
        ];

        $rawPhone = (string) ($guru->no_hp ?? '');
        $digitsOnly = preg_replace('/[^0-9]/', '', $rawPhone);

        $detectedCode = '+62';
        $detectedNumber = '';

        if ($digitsOnly !== '') {
            $sortedPrefixes = collect(array_keys($countryCodes))
                ->map(fn($code) => ltrim($code, '+'))
                ->sortByDesc(fn($p) => strlen($p))
                ->values();

            $matchedPrefix = null;
            foreach ($sortedPrefixes as $prefix) {
                if (str_starts_with($digitsOnly, $prefix) && strlen($digitsOnly) > strlen($prefix)) {
                    $matchedPrefix = $prefix;
                    break;
                }
            }

            if ($matchedPrefix !== null) {
                $detectedCode = '+' . $matchedPrefix;
                $detectedNumber = ltrim(substr($digitsOnly, strlen($matchedPrefix)), '0');
            } else {
                $detectedCode = '+62';
                $detectedNumber = ltrim($digitsOnly, '0');
            }
        }

        $selectedCode = old('kode_negara', $detectedCode);
        $localNumber = old('no_hp_lokal', $detectedNumber);
    @endphp

    <div class="max-w-2xl mx-auto w-full flex flex-col gap-6 pt-4 pb-8 px-3 md:px-6">
        <!-- Header + Tombol Kembali di Atas -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-slate-800">Pengaturan Profil</h2>
                <p class="text-xs text-slate-500">Kelola foto profil, nomor WhatsApp, dan keamanan sandi akun Anda.</p>
            </div>

            <a href="{{ $dashboardUrl }}"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-sm shrink-0 self-start sm:self-auto">
                <span class="material-symbols-outlined text-base">arrow_back</span>
                <span>Kembali</span>
            </a>
        </div>

        <!-- FORM UTAMA TERPADU -->
        <form id="profileForm" action="{{ route('guru.profile.update') }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            <!-- 1. Ganti Foto Profil -->
            <div class="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-slate-200/80">
                <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-600">photo_camera</span>
                    Ganti Foto Profil
                </h3>

                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 bg-slate-900 text-white rounded-full flex items-center justify-center font-bold text-lg overflow-hidden shrink-0 shadow-inner">
                        @if(isset($guru->foto) && !empty($guru->foto))
                            <img src="{{ asset(ltrim($guru->foto, '/')) }}" alt="Avatar" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr($guru->nama_guru ?? session('user_name', 'G'), 0, 2)) }}
                        @endif
                    </div>
                    <div class="flex-1">
                        <input type="file" name="photo" accept="image/png, image/jpeg, image/jpg"
                            class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer">
                        <p class="text-[10px] text-slate-400 mt-1">Format: JPG, JPEG, PNG (Maks. 2MB)</p>
                    </div>
                </div>
            </div>

            <!-- 2. Informasi Akun & Nomor WhatsApp -->
            <div class="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col gap-4">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-600">badge</span>
                    Informasi Kontak
                </h3>

                <!-- Nama Guru (Read-only) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Guru</label>
                    <p class="text-xs font-bold text-slate-800 bg-slate-100 px-3 py-2 rounded-xl border border-slate-200">
                        {{ $guru->nama_guru ?? ($user->name ?? 'Guru') }}
                    </p>
                </div>

                <!-- Input Kode Negara + Nomor WhatsApp -->
                <div>
                    <label for="no_hp_lokal" class="block text-xs font-bold text-slate-700 mb-1">Nomor WhatsApp</label>
                    <div class="flex items-stretch gap-2">
                        <select id="kode_negara" name="kode_negara"
                            class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:outline-none focus:border-teal-500 shrink-0">
                            @foreach($countryCodes as $code => $label)
                                <option value="{{ $code }}" {{ $selectedCode === $code ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <input type="text" id="no_hp_lokal" name="no_hp_lokal" value="{{ $localNumber }}"
                            inputmode="numeric" pattern="[0-9]*"
                            placeholder="81234567890"
                            class="flex-1 min-w-0 px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-teal-500">
                    </div>

                    <input type="hidden" id="no_hp" name="no_hp" value="{{ old('no_hp', $guru->no_hp ?? '') }}">

                    <p class="text-[10px] text-slate-400 mt-1">
                        *Pilih kode negara, lalu ketik nomor tanpa angka <strong class="text-slate-600">0</strong> di depan (contoh: <span class="font-mono">81234567890</span>).
                    </p>
                </div>
            </div>

            <!-- 3. Ubah Password (Opsional) -->
            <div class="bg-white p-5 md:p-6 rounded-2xl shadow-sm border border-slate-200/80 flex flex-col gap-4">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <span class="material-symbols-outlined text-teal-600">lock</span>
                    Ubah Password <span class="text-[10px] font-normal text-slate-400">(Opsional)</span>
                </h3>

                <!-- Password Saat Ini -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Saat Ini</label>
                    <div class="relative">
                        <input type="password" name="current_password" id="current_password" autocomplete="current-password"
                            class="w-full px-3 py-2 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-teal-500">
                        <button type="button" onclick="togglePassword('current_password', 'icon_current')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <span class="material-symbols-outlined text-base" id="icon_current">visibility</span>
                        </button>
                    </div>
                </div>

                <!-- Password Baru -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru</label>
                    <div class="relative">
                        <input type="password" name="new_password" id="new_password" autocomplete="new-password"
                            class="w-full px-3 py-2 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-teal-500">
                        <button type="button" onclick="togglePassword('new_password', 'icon_new')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <span class="material-symbols-outlined text-base" id="icon_new">visibility</span>
                        </button>
                    </div>

                    <!-- Pemberitahuan Panjang Password Saat Mengetik -->
                    <p id="passwordLengthMsg" class="hidden text-[11px] font-semibold mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm" id="passwordLengthIcon">info</span>
                        <span id="passwordLengthText"></span>
                    </p>
                </div>

                <!-- Konfirmasi Password Baru -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                    <div class="relative">
                        <input type="password" name="new_password_confirmation" id="new_password_confirmation" autocomplete="new-password"
                            class="w-full px-3 py-2 pr-10 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 focus:outline-none focus:border-teal-500">
                        <button type="button" onclick="togglePassword('new_password_confirmation', 'icon_confirm')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <span class="material-symbols-outlined text-base" id="icon_confirm">visibility</span>
                        </button>
                    </div>
                    <p id="passwordMatchMsg" class="hidden text-[11px] font-semibold mt-1.5"></p>
                </div>
            </div>

            <!-- Tombol Submit + Tombol Batal (muncul saat form mulai diisi/diubah) -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ $dashboardUrl }}" id="btnCancelProfile"
                    class="hidden inline-flex items-center justify-center px-5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition-all shadow-sm">
                    Batal
                </a>

                <button type="submit"
                    class="px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-xs font-bold transition-all shadow-md">
                    Update Data Profil
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        function togglePassword(fieldId, iconId) {
            const input = document.getElementById(fieldId);
            const icon = document.getElementById(iconId);

            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                icon.textContent = 'visibility';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('profileForm');
            const btnCancel = document.getElementById('btnCancelProfile');
            const countrySelect = document.getElementById('kode_negara');
            const localInput = document.getElementById('no_hp_lokal');
            const hiddenNoHp = document.getElementById('no_hp');

            const newPassInput = document.getElementById('new_password');
            const confirmPassInput = document.getElementById('new_password_confirmation');

            const lengthMsg = document.getElementById('passwordLengthMsg');
            const lengthIcon = document.getElementById('passwordLengthIcon');
            const lengthText = document.getElementById('passwordLengthText');
            const matchMsg = document.getElementById('passwordMatchMsg');

            function syncFullPhoneNumber() {
                if (!countrySelect || !localInput || !hiddenNoHp) return;

                const codeDigits = countrySelect.value.replace(/[^0-9]/g, '');
                let localDigits = localInput.value.replace(/[^0-9]/g, '');

                if (codeDigits && localDigits.startsWith(codeDigits) && localDigits.length > codeDigits.length) {
                    localDigits = localDigits.slice(codeDigits.length);
                }

                localDigits = localDigits.replace(/^0+/, '');

                if (localInput.value !== localDigits) {
                    localInput.value = localDigits;
                }

                hiddenNoHp.value = localDigits ? (codeDigits + localDigits) : '';
            }

            function updatePasswordLengthFeedback() {
                if (!newPassInput || !lengthMsg || !lengthIcon || !lengthText) return;

                const len = newPassInput.value.length;

                if (len === 0) {
                    lengthMsg.classList.add('hidden');
                    checkPasswordMatch();
                    return;
                }

                lengthMsg.classList.remove('hidden');

                if (len < 6) {
                    const kurang = 6 - len;
                    lengthMsg.className = 'text-[11px] font-semibold mt-1.5 flex items-center gap-1 text-red-600';
                    lengthIcon.textContent = 'error';
                    lengthText.textContent = `Password minimal 6 karakter (kurang ${kurang} karakter lagi)`;
                } else {
                    lengthMsg.className = 'text-[11px] font-semibold mt-1.5 flex items-center gap-1 text-emerald-600';
                    lengthIcon.textContent = 'check_circle';
                    lengthText.textContent = `Panjang password sudah sesuai (${len} karakter, minimal 6 karakter)`;
                }

                checkPasswordMatch();
            }

            function checkPasswordMatch() {
                if (!newPassInput || !confirmPassInput || !matchMsg) return;

                const pass = newPassInput.value;
                const confirm = confirmPassInput.value;

                if (confirm.length === 0) {
                    matchMsg.classList.add('hidden');
                    return;
                }

                matchMsg.classList.remove('hidden');
                if (pass === confirm) {
                    matchMsg.textContent = '✓ Konfirmasi password cocok';
                    matchMsg.className = 'text-[11px] font-semibold mt-1.5 text-emerald-600';
                } else {
                    matchMsg.textContent = '✕ Konfirmasi password belum sama';
                    matchMsg.className = 'text-[11px] font-semibold mt-1.5 text-red-600';
                }
            }

            syncFullPhoneNumber();

            if (countrySelect) {
                countrySelect.addEventListener('change', syncFullPhoneNumber);
            }

            if (localInput) {
                localInput.addEventListener('input', syncFullPhoneNumber);
            }

            if (newPassInput) {
                newPassInput.addEventListener('input', updatePasswordLengthFeedback);
            }

            if (confirmPassInput) {
                confirmPassInput.addEventListener('input', checkPasswordMatch);
            }

            if (form) {
                form.addEventListener('submit', syncFullPhoneNumber);

                if (btnCancel) {
                    const showCancelButton = () => {
                        btnCancel.classList.remove('hidden');
                    };

                    form.addEventListener('input', showCancelButton);
                    form.addEventListener('change', showCancelButton);
                }
            }
        });
    </script>
@endpush
