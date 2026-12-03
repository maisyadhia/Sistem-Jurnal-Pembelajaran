@extends('layouts.app')

@section('title', 'Hari Libur - E-Jurnal')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Hari Libur Nasional</h2>
            <p class="text-sm text-slate-500">Kelola tanggal merah agar sistem tidak mengirim notifikasi saat libur.</p>
        </div>
        <a href="{{ route('data-master') }}" class="text-sm text-slate-600 hover:text-primary">
            ← Kembali ke Data Master
        </a>
    </div>

    <!-- Form Sync -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-lg flex items-center justify-center">
                <span class="material-symbols-outlined">cloud_sync</span>
            </div>
            <div>
                <h3 class="font-bold text-slate-800">Sinkronisasi Otomatis</h3>
                <p class="text-xs text-slate-500">Ambil data hari libur dari API resmi.</p>
            </div>
        </div>
        
        <form method="POST" action="{{ route('hari-libur.sync') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tahun</label>
                <input type="number" name="tahun" value="{{ date('Y') }}" min="2020" max="2030"
                       class="border border-slate-200 rounded-lg px-3 py-2 text-sm w-32">
            </div>
            <button type="submit" 
                    class="bg-primary text-white px-4 py-2 rounded-lg text-sm hover:bg-primary/90 flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">sync</span>
                Sync Sekarang
            </button>
        </form>

        @if(session('success'))
            <div class="mt-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mt-4 bg-red-50 border border-red-200 text-red-800 px-4 py-2 rounded-lg text-sm">
                {{ session('error') }}
            </div>
        @endif
    </div>

    <!-- Tombol Tambah Libur -->
    <button onclick="openLiburModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center gap-2 hover:bg-blue-700">
        <span class="material-symbols-outlined text-sm">add</span> TAMBAH LIBUR SEKOLAH
    </button>

    <!-- MODAL TAMBAH LIBUR -->
    <div id="modalLibur" class="fixed inset-0 z-50 hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
            <h3 class="text-lg font-bold text-slate-800 mb-4">Tambah Libur Sekolah</h3>
            <form method="POST" action="{{ route('hari-libur.store-manual') }}">
                @csrf
                
                <div class="space-y-4">
                    <!-- 🔥 PILIHAN TIPE: HARIAN ATAU RENTANG -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Tipe Libur</label>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="tipe_libur" value="harian" checked onchange="toggleTipeLibur('harian')" class="text-blue-600 focus:ring-blue-500">
                                <span class="text-sm">Satu Hari</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" name="tipe_libur" value="rentang" onchange="toggleTipeLibur('rentang')" class="text-blue-600 focus:ring-blue-500">
                                <span class="text-sm">Rentang Tanggal</span>
                            </label>
                        </div>
                    </div>

                    <!-- INPUT TANGGAL TUNGGAL (Default) -->
                    <div id="form-tanggal-tunggal">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal</label>
                        <input type="date" name="tanggal" id="input-tanggal" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
                    </div>

                    <!-- INPUT RENTANG TANGGAL (Hidden default) -->
                    <div id="form-rentang-tanggal" class="hidden space-y-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Dari Tanggal</label>
                            <input type="date" name="tanggal_mulai" id="input-tanggal-mulai" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Sampai Tanggal</label>
                            <input type="date" name="tanggal_selesai" id="input-tanggal-selesai" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan Libur</label>
                        <input type="text" name="keterangan" required placeholder="Contoh: Libur Study Tour / Libur Semester" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeLiburModal()" class="px-4 py-2 border rounded-lg text-sm">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPT JS -->
    <script>
    function openLiburModal() { document.getElementById('modalLibur').classList.remove('hidden'); }
    function closeLiburModal() { document.getElementById('modalLibur').classList.add('hidden'); }
    </script>

    <!-- Tabel Hari Libur -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex justify-between items-center">
            <h3 class="font-bold text-slate-800">Daftar Hari Libur</h3>
            <span class="text-sm text-slate-500">{{ $hariLibur->count() }} data</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">No</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">Tanggal</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase">Keterangan</th>
                        <th class="px-4 py-3 text-xs font-bold text-slate-500 uppercase text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($hariLibur as $index => $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-sm">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 text-sm font-medium">
                                {{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('l, d F Y') }}
                            </td>
                            <td class="px-4 py-3 text-sm">
                                {{ $item->keterangan }}
                                <!-- 🔥 TAMBAHKAN BADGE PEMBEDA -->
                                @if($item->is_nasional)
                                    <span class="ml-2 px-2 py-0.5 bg-blue-100 text-blue-700 rounded text-[10px] font-bold uppercase">Nasional</span>
                                @else
                                    <span class="ml-2 px-2 py-0.5 bg-purple-100 text-purple-700 rounded text-[10px] font-bold uppercase">Sekolah</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <!-- Tampilkan tombol hapus HANYA jika bukan libur nasional -->
                                @if(!$item->is_nasional)
                                    <form method="POST" action="{{ route('hari-libur.destroy', $item->id) }}" 
                                        class="inline" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700">
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400 italic" title="Libur nasional tidak bisa dihapus">Terkunci</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400 italic">
                                Belum ada data hari libur. Klik "Sync Sekarang" untuk mengambil dari API.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function openLiburModal() { document.getElementById('modalLibur').classList.remove('hidden'); }
    function closeLiburModal() { document.getElementById('modalLibur').classList.add('hidden'); }

    // 🔥 LOGIKA GANTI TAMPILAN FORM
    function toggleTipeLibur(tipe) {
        const formSingle = document.getElementById('form-tanggal-tunggal');
        const formRentang = document.getElementById('form-rentang-tanggal');
        const inputSingle = document.getElementById('input-tanggal');
        const inputMulai = document.getElementById('input-tanggal-mulai');
        const inputSelesai = document.getElementById('input-tanggal-selesai');

        if (tipe === 'harian') {
            formSingle.classList.remove('hidden');
            formRentang.classList.add('hidden');
            
            // Atur required
            inputSingle.required = true;
            inputMulai.required = false;
            inputSelesai.required = false;
        } else {
            formSingle.classList.add('hidden');
            formRentang.classList.remove('hidden');
            
            // Atur required
            inputSingle.required = false;
            inputMulai.required = true;
            inputSelesai.required = true;
        }
    }
</script>
@endsection