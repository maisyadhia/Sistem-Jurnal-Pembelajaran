@extends('layouts.app')

@section('title', 'Data Guru - E-Jurnal')

@section('content')
<div class="mb-4">
    <a href="{{ route('data-master') }}" 
       class="inline-flex items-center gap-2 text-sm text-slate-600 hover:text-primary transition-colors">
        <span class="material-symbols-outlined text-sm">arrow_back</span>
        Kembali ke Data Master
    </a>
</div>

<div class="flex flex-wrap gap-2 mb-4">
    <!-- Tombol Export -->
    <a href="{{ route('data-master.export.guru') }}" 
       class="bg-green-600 text-white px-4 py-2 rounded-lg font-label-caps text-[11px] flex items-center gap-2 hover:opacity-90 transition-opacity">
        <span class="material-symbols-outlined text-sm">download</span> EXPORT EXCEL
    </a>

    <!-- Form Import Langsung Pilih File (CSV & XLSX) -->
    <form id="formDirectImport" method="POST" action="{{ route('data-master.import.guru') }}" 
          enctype="multipart/form-data" class="inline-flex items-center">
        @csrf
        <label class="bg-blue-600 text-white px-4 py-2 rounded-lg font-label-caps text-[11px] flex items-center gap-2 hover:opacity-90 transition-opacity cursor-pointer">
            <span class="material-symbols-outlined text-sm">upload</span> 
            <span>IMPORT EXCEL</span>
            <input type="file" name="file" accept=".csv, .xlsx, .xls" class="hidden" onchange="this.form.submit()">
        </label>
    </form>

    <!-- Tombol Download Template -->
    <a href="{{ route('data-master.guru.download-template') }}" 
    class="bg-slate-600 text-white px-4 py-2 rounded-lg font-label-caps text-[11px] flex items-center gap-2 hover:bg-slate-700 transition-colors">
        <span class="material-symbols-outlined text-sm">download</span> DOWNLOAD TEMPLATE
    </a>
</div>

<div class="bg-surface-container-lowest border border-outline-variant rounded-xl">
    <div class="p-6 border-b border-outline-variant flex justify-between items-center">
        <div>
            <h2 class="font-headline-md text-headline-md text-on-background">Data Guru</h2>
            <p class="font-body-sm text-body-sm text-on-surface-variant">Kelola data guru.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('data-master.guru.create') }}" 
               class="bg-primary text-on-primary px-4 py-2 rounded-lg font-label-caps text-[11px] flex items-center gap-2 hover:opacity-90 transition-opacity">
                <span class="material-symbols-outlined text-sm">add</span> TAMBAH GURU
            </a>
        </div>
    </div>

    <div class="p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low border-b border-outline-variant">
                    <tr>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant">NAMA</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant">KODE</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant">NIK</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant">NO HP</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant">ROLE</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant text-center">STATUS</th>
                        <th class="px-4 py-3 font-label-caps text-label-caps text-on-surface-variant text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse($guru as $item)
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <!-- 1. NAMA -->
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-[10px]">
                                        {{ strtoupper(substr($item->nama_guru, 0, 2)) }}
                                    </div>
                                    <span class="font-data-tabular text-data-tabular">{{ $item->nama_guru }}</span>
                                </div>
                            </td>
                            
                            <!-- 2. KODE -->
                            <td class="px-4 py-4">{{ $item->kode_guru }}</td>
                            
                            <!-- 3. NIK -->
                            <td class="px-4 py-4">{{ $item->nik }}</td>
                            
                            <!-- 4. NO HP -->
                            <td class="px-4 py-4">{{ $item->no_hp ?? '-' }}</td>
                            
                            <!-- 5. ROLE -->
                            <td class="px-4 py-4">
                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                    {{ $item->role == 'admin' ? 'bg-red-100 text-red-700' : '' }}
                                    {{ $item->role == 'guru' ? 'bg-blue-100 text-blue-700' : '' }}">
                                    {{ strtoupper($item->role) }}
                                </span>
                            </td>

                            <!-- 6. STATUS (KOLOM BARU) -->
                            <td class="px-4 py-4 text-center">
                                @if($item->is_aktif)
                                    <span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs font-semibold">Aktif</span>
                                @else
                                    <span class="px-2 py-1 bg-red-100 text-red-700 rounded-full text-xs font-semibold">Non-Aktif</span>
                                @endif
                            </td>

                            <!-- 7. AKSI (HANYA SATU BLOK INI) -->
                            <td class="px-4 py-4 text-right">
                                <div class="flex justify-end gap-1 items-center">
                                    <!-- TOMBOL TOGGLE STATUS -->
                                    <form action="{{ route('data-master.guru.toggle-aktif', $item->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        @if($item->is_aktif)
                                            <button type="submit" title="Nonaktifkan Guru" class="p-1.5 text-amber-600 hover:text-amber-800 transition-colors" onclick="return confirm('Nonaktifkan guru ini?')">
                                                <span class="material-symbols-outlined text-lg">person_off</span>
                                            </button>
                                        @else
                                            <button type="submit" title="Aktifkan Guru" class="p-1.5 text-green-600 hover:text-green-800 transition-colors" onclick="return confirm('Aktifkan kembali guru ini?')">
                                                <span class="material-symbols-outlined text-lg">person_check</span>
                                            </button>
                                        @endif
                                    </form>

                                    <!-- TOMBOL EDIT -->
                                    <a href="{{ route('data-master.guru.edit', $item->id) }}" 
                                    class="p-1.5 text-on-surface-variant hover:text-primary transition-colors">
                                        <span class="material-symbols-outlined text-lg">edit</span>
                                    </a>
                                    
                                    <!-- TOMBOL HAPUS -->
                                    <button onclick="openDeleteModal('{{ $item->id }}', '{{ $item->nama_guru }}', 'GURU')" 
                                            class="p-1.5 text-on-surface-variant hover:text-error transition-colors">
                                        <span class="material-symbols-outlined text-lg">delete</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <!-- Ubah colspan menjadi 7 karena ada 7 kolom (Nama, Kode, NIK, NoHP, Role, Status, Aksi) -->
                            <td colspan="7" class="px-4 py-8 text-center text-on-surface-variant">
                                <span class="material-symbols-outlined text-3xl block mx-auto mb-2">inbox</span>
                                Belum ada data guru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============ MODAL POPUP DELETE ============ -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden modal-overlay flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl modal-content">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-red-600 text-2xl">delete_forever</span>
            </div>
            <div>
                <h3 class="text-lg font-bold text-slate-800">Hapus Data?</h3>
                <p class="text-sm text-slate-500">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
        </div>

        <div class="bg-red-50 rounded-xl p-4 mb-6">
            <p class="text-sm text-red-700">
                <span class="font-semibold">Data yang akan dihapus:</span><br>
                <span id="deleteItemName" class="font-medium">-</span>
                <span id="deleteItemCategory" class="text-xs text-red-500 ml-2">-</span>
            </p>
        </div>

        <div class="flex gap-3 justify-end">
            <button onclick="closeDeleteModal()" 
                    class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition-all text-sm font-medium">
                Batal
            </button>
            <button id="confirmDeleteBtn" 
                    class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white transition-all text-sm font-medium flex items-center gap-2">
                <span class="material-symbols-outlined text-sm">delete</span>
                Hapus
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let deleteData = null;

function openDeleteModal(id, name, category) {
    deleteData = { id: id, name: name, category: category };
    document.getElementById('deleteItemName').textContent = name;
    document.getElementById('deleteItemCategory').textContent = '(' + category + ')';
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
    deleteData = null;
}

document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
    if (!deleteData) return;
    const { id, name, category } = deleteData;

    this.disabled = true;
    this.innerHTML = '<span class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full mr-2"></span> Menghapus...';

    let route = '/admin/data-master/guru/' + id;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = route;

    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = '{{ csrf_token() }}';
    form.appendChild(csrfInput);

    const methodInput = document.createElement('input');
    methodInput.type = 'hidden';
    methodInput.name = '_method';
    methodInput.value = 'DELETE';
    form.appendChild(methodInput);

    document.body.appendChild(form);
    form.submit();
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') closeDeleteModal();
});

document.getElementById('deleteModal').addEventListener('click', function(event) {
    if (event.target === this) closeDeleteModal();
});
</script>
@endpush