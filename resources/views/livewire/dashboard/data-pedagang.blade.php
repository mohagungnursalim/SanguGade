<div wire:poll.5s
    class="p-6 text-gray-900 dark:text-gray-100"
    x-data="pedagangManager()"
    x-init="init()"
    @pedagang-saved.window="closeModal()"
    @pedagang-deleted.window="closeDeleteModal()"
    @bulk-deleted.window="closeBulkDeleteModal()"
    @all-restored.window="closeRestoreAllModal()"
    @excel-imported.window="closeImportModal()"
    @notify.window="showNotify($event.detail)"
>
    {{-- Floating Toast Notification --}}
    <div
        x-show="notify.show"
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        x-cloak
        class="fixed top-5 right-5 z-[100] flex items-center gap-3 px-5 py-3 rounded-xl shadow-lg text-white text-xs font-semibold"
        :class="notify.type === 'success' ? 'bg-green-600' : 'bg-red-600'"
    >
        <i class="fas" :class="notify.type === 'success' ? 'fa-check-circle' : 'fa-times-circle'"></i>
        <span x-text="notify.message"></span>
    </div>

    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-gray-800 dark:text-white">Data Pedagang</h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola data pedagang pasar, sarana, tarif retribusi per meter, dan titik kordinat.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Tombol Import Excel --}}
            @can('create')
                @can('import')
                <button
                    type="button"
                    @click="openImportModal()"
                    class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-700 rounded-lg shadow-sm transition">
                    <i class="fas fa-file-import text-blue-500"></i> Import Excel
                </button>
                @endcan
            @endcan

            {{-- Tombol Export Excel --}}
            @can('read')
                @can('export')
                <button
                    type="button"
                    wire:click="exportExcel"
                    wire:target="exportExcel"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition disabled:opacity-50">
                    <i class="fas fa-file-excel" wire:loading.remove wire:target="exportExcel"></i>
                    <i class="fas fa-spinner fa-spin" wire:loading wire:target="exportExcel"></i>
                    Export Excel
                </button>    
                @endcan
            @if ($lastExportFile)
                <button
                    type="button"
                    wire:click="downloadExport('{{ $lastExportFile }}')"
                    wire:target="downloadExport"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300 rounded-lg shadow-sm transition disabled:opacity-50"
                >
                    <i class="fas fa-download"></i> Unduh Hasil Export
                </button>
            @endif
            @endcan

            {{-- Tombol Tambah Pedagang (Client-side Alpine Modal) --}}
            @can('create')
            <button
                type="button"
                @click="openCreateModal()"
                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition"
            >
                <i class="fas fa-plus text-xs"></i> Tambah Pedagang
            </button>
            @endcan
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-6 flex flex-col md:flex-row gap-4 items-center justify-between">
        {{-- Input Pencarian --}}
        <div class="flex-1 w-full md:w-auto relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                <i class="fas fa-search"></i>
            </span>
            <input
                type="text"
                wire:model.live.debounce.500ms="search"
                placeholder="Cari berdasarkan nama, NIK, nama tempat, jenis sarana, jenis usaha..."
                class="w-full pl-9 pr-4 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-gray-900 dark:text-white"
            >
        </div>

        <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 w-full md:w-auto">
            {{-- Filter Per Page (10 / 20 / 50 / 100 / Semua) --}}
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <label class="text-xs text-gray-500 dark:text-gray-400 font-medium whitespace-nowrap">Tampilkan:</label>
                <select
                    wire:model.live.debounce.500ms="perPage"
                    class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-gray-900 dark:text-white font-medium"
                >
                    <option value="10">10 Data</option>
                    <option value="20">20 Data</option>
                    <option value="50">50 Data</option>
                    <option value="100">100 Data</option>
                    <option value="all">Semua Data</option>
                </select>
            </div>

            {{-- Filter Lokasi Pasar (Hanya Admin) --}}
            @if(auth()->user()->hasRole('admin|opd'))
            <div class="w-full sm:w-56">
                <select
                    wire:model.live.debounce.500ms="selectedPasarId"
                    class="w-full py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-blue-500 focus:border-blue-500 text-gray-900 dark:text-white"
                >
                    <option value="">Semua Lokasi Pasar</option>
                    @foreach($pasars as $pasar)
                        <option value="{{ $pasar->id }}">{{ $pasar->nama_pasar }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            {{-- Toggle Data Aktif / Data Terhapus (Soft Delete) --}}
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="$toggle('showTrashed')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border transition {{ $showTrashed ? 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800' : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100 dark:bg-gray-700 dark:text-gray-200 dark:border-gray-600 dark:hover:bg-gray-600' }}"
                    title="Tampilkan data yang telah dihapus (soft delete)">
                    <i class="fas {{ $showTrashed ? 'fa-trash-restore' : 'fa-trash' }}"></i>
                    <span>{{ $showTrashed ? 'Tampilkan Data Aktif' : 'Lihat Sampah' }}</span>
                </button>

                @if($showTrashed && $totalFiltered > 0 && (auth()->user()->can('update') || auth()->user()->can('delete')))
                <button
                    type="button"
                    @click="openRestoreAllModal()"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition"
                >
                    <i class="fas fa-undo text-xs"></i>
                    <span>Pulihkan Semua</span>
                </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Floating Action Bar Saat Memilih Checklist (Bulk Delete) --}}
    @if(count($selectedPedagangs) > 0)
    <div class="bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl p-3 mb-4 flex flex-col sm:flex-row items-center justify-between gap-3 shadow-xs animate-in fade-in duration-200">
        <div class="flex items-center gap-2 text-xs text-blue-800 dark:text-blue-300 font-medium">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-[11px]">
                {{ count($selectedPedagangs) }}
            </span>
            <span>pedagang terpilih untuk tindakan massal.</span>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="$set('selectedPedagangs', [])"
                class="px-3 py-1.5 text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white rounded-lg transition"
            >
                Batalkan Pilihan
            </button>
            @if($showTrashed && (auth()->user()->can('update') || auth()->user()->can('delete')))
            <button
                type="button"
                wire:click="bulkRestore"
                wire:loading.attr="disabled"
                wire:target="bulkRestore"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition disabled:opacity-50"
            >
                <i class="fas fa-undo text-xs"></i>
                <span wire:loading.remove wire:target="bulkRestore">Pulihkan Terpilih ({{ count($selectedPedagangs) }})</span>
                <span wire:loading wire:target="bulkRestore">Memulihkan...</span>
            </button>
            @endif
            @can('delete')
            <button
                type="button"
                @click="openBulkDeleteModal()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-sm transition"
            >
                <i class="fas fa-trash-alt text-xs"></i> {{ $showTrashed ? 'Hapus Permanen Terpilih' : 'Hapus Terpilih' }} ({{ count($selectedPedagangs) }})
            </button>
            @endcan
        </div>
    </div>
    @endif

    {{-- Tabel Data Pedagang --}}
    @can('read')
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 uppercase font-semibold">
                    <tr>
                        <th class="px-3 py-3 w-8 text-center">
                            <input
                                type="checkbox"
                                wire:model.live.debounce.500ms="selectAll"
                                class="rounded border-gray-300 dark:border-gray-600 text-blue-600 shadow-xs focus:ring-blue-500 cursor-pointer"
                                title="Pilih Semua di Halaman Ini"
                            >
                        </th>
                        <th class="px-3 py-3 w-10 text-center">No</th>
                        <th class="px-4 py-3">Nama Pedagang</th>
                        <th class="px-4 py-3">NIK</th>
                        <th class="px-4 py-3">Alamat Tinggal</th>
                        <th class="px-4 py-3">Nama Tempat</th>
                        <th class="px-3 py-3">Jenis Sarana</th>
                        <th class="px-3 py-3 text-right">Ukuran</th>
                        <th class="px-3 py-3 text-right">Tarif / m²</th>
                        <th class="px-4 py-3 text-right">Total Tarif / Bln</th>
                        <th class="px-3 py-3">Jenis Usaha</th>
                        <th class="px-4 py-3">Titik Kordinat</th>
                        <th class="px-4 py-3">Lokasi Usaha</th>
                        <th class="px-4 py-3">Keterangan</th>
                        @role(['admin','opd'])
                        <th class="px-3 py-3">Pasar</th>
                        @endrole
                        <th class="px-3 py-3 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($pedagangs as $index => $item)
                    <tr class="hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700 transition {{ in_array((string)$item->id, $selectedPedagangs, true) ? 'bg-blue-50/70 dark:bg-blue-950/30' : '' }}">
                        <td class="px-3 py-3 text-center">
                            <input
                                type="checkbox"
                                wire:model.live.debounce.500ms="selectedPedagangs"
                                value="{{ (string)$item->id }}"
                                class="rounded border-gray-300 dark:border-gray-600 text-blue-600 shadow-xs focus:ring-blue-500 cursor-pointer"
                            >
                        </td>
                        <td class="px-3 py-3 text-center font-medium text-gray-500">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                            {{ $item->nama }}
                        </td>
                        <td class="px-4 py-3 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">
                            {{ $item->nik ? \Illuminate\Support\Str::mask($item->nik, '*', 4, max(0, strlen($item->nik) - 8)) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 min-w-[140px] max-w-xs truncate" title="{{ $item->alamat }}">
                            {{ $item->alamat ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-200 whitespace-nowrap font-medium">
                            {{ $item->nama_tempat ?? '-' }}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                                {{ $item->jenis_sarana }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-right font-medium whitespace-nowrap">
                            {{ $item->ukuran ? number_format($item->ukuran, 2, ',', '.') . ' m²' : '-' }}
                        </td>
                        <td class="px-3 py-3 text-right font-medium whitespace-nowrap">
                            {{ $item->tarif_per_meter ? 'Rp ' . number_format($item->tarif_per_meter, 0, ',', '.') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                            {{ $item->tarif_bulanan ? 'Rp ' . number_format($item->tarif_bulanan, 0, ',', '.') : 'Rp 0' }}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                {{ $item->jenis_usaha }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px] whitespace-nowrap">
                            @if($item->latitude && $item->longitude)
                                <a
                                    href="https://www.google.com/maps?q={{ $item->latitude }},{{ $item->longitude }}"
                                    target="_blank"
                                    class="text-blue-600 hover:underline flex items-center gap-1"
                                    title="Buka di Maps"
                                >
                                    <i class="fas fa-map-marker-alt text-red-500"></i>
                                    {{ round($item->latitude, 4) }}, {{ round($item->longitude, 4) }}
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 min-w-[140px] max-w-xs truncate" title="{{ $item->alamat_usaha }}">
                            {{ $item->alamat_usaha ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 min-w-[140px] max-w-xs truncate" title="{{ $item->keterangan }}">
                            {{ $item->keterangan ?? '-' }}
                        </td>
                        @role(['admin', 'opd'])
                        <td class="px-3 py-3 whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">
                            {{ $item->pasar?->nama_pasar ?? '-' }}
                        </td>
                        @endrole

                        
                        <td class="px-3 py-3 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1">
                                {{-- Tombol Edit via Alpine (Zero roundtrip) --}}
                                {{-- Tombol Edit via Alpine (Hanya untuk data aktif) --}}
                                @if(!$showTrashed)
                                    @can('update')
                                        @if(auth()->user()->hasRole('admin') || auth()->user()->pasar_id === $item->pasar_id)
                                        <button
                                            type="button"
                                            @click="openEditModal(@js($item))"
                                            class="p-1.5 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 rounded hover:bg-blue-50 dark:hover:bg-blue-900/30 transition"
                                            title="Edit Pedagang"
                                        >
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        @endif
                                    @endcan
                                @endif

                                {{-- Tombol Hapus via Alpine confirmation --}}
                                @can('delete')
                                    @if(auth()->user()->hasRole('admin') || auth()->user()->pasar_id === $item->pasar_id)
                                    <button
                                        type="button"
                                        @click="openDeleteModal(@js($item))"
                                        class="p-1.5 text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 rounded hover:bg-red-50 dark:hover:bg-red-900/30 transition"
                                        title="{{ $showTrashed ? 'Hapus Permanen' : 'Hapus Pedagang' }}"
                                    >
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="16" class="px-4 py-12 text-center text-gray-400 dark:text-gray-500">
                            <i class="fas fa-store-slash text-3xl mb-2 block"></i>
                            Belum ada data pedagang yang ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Load More Pagination --}}
        @if ($hasMorePages)
            <div class="px-4 py-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                <div class="flex flex-col items-center gap-2">
                    <button
                        type="button"
                        wire:click="loadMore"
                        wire:loading.attr="disabled"
                        wire:target="loadMore"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm"
                    >
                        <span wire:loading.remove wire:target="loadMore">
                            <i class="fa-solid fa-chevron-down mr-1"></i>
                            Tampilkan Lebih Banyak
                        </span>
                        <span wire:loading wire:target="loadMore">
                            <i class="fa-solid fa-spinner fa-spin mr-1"></i>
                            Memuat Data...
                        </span>
                    </button>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                        Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $pedagangs->count() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $totalFiltered }}</span> pedagang
                    </span>
                </div>
            </div>
        @elseif($pedagangs->isNotEmpty())
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700/60 text-center">
                <span class="text-[11px] text-gray-400 dark:text-gray-500">
                    Menampilkan seluruh {{ $totalFiltered }} data pedagang
                </span>
            </div>
        @endif
    </div>
    @else
    <div class="p-8 text-center bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
        <i class="fas fa-lock text-3xl text-gray-400 mb-2"></i>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">Anda tidak memiliki izin membaca data pedagang.</p>
    </div>
    @endcan

    {{-- =========================================================================
         MODAL CREATE / EDIT PEDAGANG (Client-Side Alpine Modal, Zero Roundtrip)
    ========================================================================== --}}
    <div
        x-show="modalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
    >
        <div
            x-show="modalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
            @click="closeModal()"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="modalOpen"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative w-full max-w-2xl bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transform transition-all my-8"
                @click.stop
            >
                {{-- Modal Header --}}
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="mode === 'create' ? 'Tambah Data Pedagang' : 'Edit Data Pedagang'"></h3>
                    <button
                        type="button"
                        @click="closeModal()"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1.5 rounded-lg"
                    >
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>

                {{-- Modal Form --}}
                <form wire:submit="save" class="p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Nama --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Pedagang <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                wire:model="nama"
                                placeholder="Contoh: Budi Santoso"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('nama') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('nama') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- NIK --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">NIK (16 Digit)</label>
                            <input
                                type="text"
                                wire:model="nik"
                                placeholder="Contoh: 7271012345678901"
                                maxlength="20"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('nik') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('nik') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Alamat Tinggal --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Alamat Tinggal</label>
                        <textarea
                            wire:model="alamat"
                            rows="2"
                            placeholder="Alamat domisili tempat tinggal pedagang..."
                            class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('alamat') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                        ></textarea>
                        @error('alamat') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Nama Tempat --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Tempat</label>
                        <input
                            type="text"
                            wire:model="nama_tempat"
                            placeholder="Contoh: Kios A, Los 5, Lapak 3"
                            class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('nama_tempat') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                        >
                        @error('nama_tempat') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        {{-- Jenis Sarana --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jenis Sarana <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                wire:model="jenis_sarana"
                                placeholder="Kios / Los / Lapak / Tenda"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('jenis_sarana') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('jenis_sarana') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Jenis Usaha --}}
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jenis Usaha <span class="text-red-500">*</span></label>
                            <input
                                type="text"
                                wire:model="jenis_usaha"
                                placeholder="Sembako / Sayur / Ikan / Daging / Pakaian"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('jenis_usaha') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('jenis_usaha') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Ukuran, Tarif/m2, Total Tarif Bulanan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-gray-50 dark:bg-gray-750 p-3 rounded-xl border border-gray-200 dark:border-gray-700">
                        <span class="col-span-full text-[11px] font-semibold text-red-500 dark:text-red-300 mb-1">*Perhitungan Tarif Retribusi sesuai ketentuan Pasar.</span>

                        </span>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1">Ukuran (m²)</label>
                            <input
                                type="number"
                                step="0.01"
                                wire:model.live.debounce.500ms="ukuran"
                                wire:change="calculateTarifBulanan"
                                placeholder="Contoh: 6.00"
                                class="w-full px-3 py-1.5 text-xs rounded-lg text-gray-900 dark:text-white border @error('ukuran') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-white dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('ukuran') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1">Tarif per meter (m²)</label>
                            <input
                                type="number"
                                step="100"
                                wire:model.live.debounce.500ms="tarif_per_meter"
                                wire:change="calculateTarifBulanan"
                                placeholder="Contoh: 25000"
                                class="w-full px-3 py-1.5 text-xs rounded-lg text-gray-900 dark:text-white border @error('tarif_per_meter') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-white dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('tarif_per_meter') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1">Total Tarif Ditagih (Rp)</label>
                            <input
                                type="number"
                                step="100"
                                wire:model="tarif_bulanan"
                                placeholder="Otomatis terhitung"
                                class="w-full px-3 py-1.5 text-xs rounded-lg font-bold text-emerald-600 dark:text-emerald-400 border @error('tarif_bulanan') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-white dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('tarif_bulanan') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Titik Kordinat (Lat & Long) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Latitude</label>
                            <input
                                type="text"
                                wire:model="latitude"
                                placeholder="Contoh: -0.891234"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('latitude') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('latitude') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Longitude</label>
                            <input
                                type="text"
                                wire:model="longitude"
                                placeholder="Contoh: 119.876543"
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('longitude') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            >
                            @error('longitude') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Lokasi Usaha & Keterangan --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Lokasi Usaha (Kios/Lapak/Los)</label>
                            <textarea
                                wire:model="alamat_usaha"
                                rows="2"
                                placeholder="Contoh: Blok A No. 12, Pintu Timur Pasar..."
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('alamat_usaha') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            ></textarea>
                            @error('alamat_usaha') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Keterangan</label>
                            <textarea
                                wire:model="keterangan"
                                rows="2"
                                placeholder="Catatan atau keterangan tambahan..."
                                class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('keterangan') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                            ></textarea>
                            @error('keterangan') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Pasar Selection (Hanya Admin yang bisa ubah, Operator terkunci ke pasarnya) --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Lokasi Pasar <span class="text-red-500">*</span></label>
                        @if(auth()->user()->hasRole('admin'))
                        <select
                            wire:model="pasar_id"
                            class="w-full px-3 py-2 text-xs rounded-lg text-gray-900 dark:text-white border @error('pasar_id') border-red-500 bg-red-50 dark:bg-red-950/30 focus:ring-red-500 focus:border-red-500 @else bg-gray-50 dark:bg-gray-700 border-gray-300 dark:border-gray-600 focus:ring-blue-500 focus:border-blue-500 @enderror"
                        >
                            <option value="">Pilih Pasar</option>
                            @foreach($pasars as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_pasar }}</option>
                            @endforeach
                        </select>
                        @else
                        <input
                            type="text"
                            readonly
                            value="{{ auth()->user()->pasar?->nama_pasar ?? 'Pasar Terdaftar' }}"
                            class="w-full px-3 py-2 text-xs rounded-lg text-gray-700 dark:text-gray-200 cursor-not-allowed border @error('pasar_id') border-red-500 bg-red-50 dark:bg-red-950/30 @else bg-gray-100 dark:bg-gray-600 border-gray-300 dark:border-gray-500 @enderror"
                        >
                        @endif
                        @error('pasar_id') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    {{-- Footer Buttons --}}
                    <div class="flex items-center justify-center gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button
                            type="button"
                            @click="closeModal()"
                            class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:target="save"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition disabled:opacity-50">
                            <span wire:loading.remove wire:target="save">Simpan Data</span>
                            <span wire:loading wire:target="save"><i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL IMPORT EXCEL
    ========================================================================== --}}
    <div
        x-show="importModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
    >
        <div
            x-show="importModalOpen"
            class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
            @click="closeImportModal()"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                class="relative w-full max-w-lg bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden transform transition-all my-8"
                @click.stop
            >
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Import Data Pedagang (.XLSX / .XLS)</h3>
                    <button
                        type="button"
                        @click="closeImportModal()"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1.5 rounded-lg"
                    >
                        <i class="fas fa-times text-base"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="p-3 bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 rounded-xl text-xs text-blue-800 dark:text-blue-300">
                        <div class="flex items-center justify-between font-semibold mb-1">
                            <span><i class="fas fa-info-circle mr-1"></i> Format Kolom Excel:</span>
                            <button
                                type="button"
                                wire:click="downloadTemplateExcel"
                                wire:target="downloadTemplateExcel"
                                wire:loading.attr="disabled"
                                class="text-green-600 hover:underline font-bold disabled:opacity-50"
                            >
                                <i class="fas fa-file-excel mr-1" wire:loading.remove wire:target="downloadTemplateExcel"></i>
                                <i class="fas fa-spinner fa-spin mr-1" wire:loading wire:target="downloadTemplateExcel"></i>
                                Unduh Template Excel (.xlsx)
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-600 dark:text-gray-400">
                            Nama, NIK, Alamat Tinggal, Nama Tempat, Jenis Sarana, Ukuran, Tarif per meter (m2), Total tarif bulanan (Rp), Jenis Usaha, Titik Kordinat (lat, lng), Alamat Usaha, Keterangan, Pasar
                        </p>
                        <p class="text-[10px] text-blue-600 dark:text-blue-400 mt-1 font-medium">
                            <i class="fas fa-bolt mr-1"></i> File akan diproses di background Queue (aman untuk ribuan data sekaligus).
                        </p>
                    </div>

                    <form wire:submit="importExcel" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih File Excel (.xlsx)</label>
                            <input
                                type="file"
                                wire:model="excelFile"
                                accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-gray-700 dark:file:text-gray-300 rounded-lg cursor-pointer border @error('excelFile') border-red-500 bg-red-50 dark:bg-red-950/30 @else border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 @enderror"
                            >
                            @error('excelFile') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                            <button
                                type="button"
                                @click="closeImportModal()"
                                class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 transition"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                wire:target="importExcel,excelFile"
                                wire:loading.attr="disabled"
                                class="px-5 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="importExcel">Mulai Import</span>
                                <span wire:loading wire:target="importExcel"><i class="fas fa-spinner fa-spin mr-1"></i> Mengimpor Excel...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL KONFIRMASI DELETE (Alpine Modal)
    ========================================================================== --}}
    <div
        x-show="deleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
    >
        <div
            x-show="deleteModalOpen"
            class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
            @click="closeDeleteModal()"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 p-6 text-center transform transition-all"
                @click.stop
            >
                <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Hapus Data Pedagang?</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                    Apakah Anda yakin ingin {{ $showTrashed ? 'menghapus permanen' : 'menghapus' }} pedagang <span class="font-bold text-gray-900 dark:text-white" x-text="targetPedagang?.nama"></span>? {{ $showTrashed ? 'Data akan dihapus secara permanen dari database dan tidak dapat dipulihkan.' : 'Data yang dihapus akan dipindahkan ke sampah.' }}
                </p>

                <div class="flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="closeDeleteModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="delete"
                        wire:target="delete"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="delete">{{ $showTrashed ? 'Ya, Hapus Permanen' : 'Ya, Hapus' }}</span>
                        <span wire:loading wire:target="delete"><i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL KONFIRMASI BULK DELETE (Alpine Modal)
    ========================================================================== --}}
    <div
        x-show="bulkDeleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
    >
        <div
            x-show="bulkDeleteModalOpen"
            class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
            @click="closeBulkDeleteModal()"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 p-6 text-center transform transition-all"
                @click.stop
            >
                <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Hapus Massal Pedagang?</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                    Apakah Anda yakin ingin {{ $showTrashed ? 'menghapus permanen' : 'menghapus' }} <span class="font-bold text-red-600 dark:text-red-400">{{ count($selectedPedagangs) }} pedagang</span> yang dipilih? {{ $showTrashed ? 'Data akan dihapus secara permanen dan tidak dapat dibatalkan.' : 'Tindakan ini tidak dapat dibatalkan.' }}
                </p>

                <div class="flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="closeBulkDeleteModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="bulkDelete"
                        wire:target="bulkDelete"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="bulkDelete">Ya, Hapus Semua</span>
                        <span wire:loading wire:target="bulkDelete"><i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Konfirmasi Pulihkan Semua (AlpineJS) --}}
    <div
        x-show="restoreAllModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div
            x-show="restoreAllModalOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"
            @click="closeRestoreAllModal()"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 p-6 text-center transform transition-all"
                @click.stop
            >
                <div class="w-12 h-12 rounded-full bg-emerald-100 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mx-auto mb-4 text-xl">
                    <i class="fas fa-undo"></i>
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Pulihkan Semua Pedagang?</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                    Apakah Anda yakin ingin memulihkan semua <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $totalFiltered }} data pedagang</span> yang terhapus? Data akan dikembalikan ke daftar pedagang aktif.
                </p>

                <div class="flex items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="closeRestoreAllModal()"
                        class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="restoreAll"
                        wire:target="restoreAll"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition disabled:opacity-50"
                    >
                        <span wire:loading.remove wire:target="restoreAll">Ya, Pulihkan Semua</span>
                        <span wire:loading wire:target="restoreAll"><i class="fas fa-spinner fa-spin mr-1"></i> Memulihkan...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<style>
    [x-data="pedagangManager()"] input::placeholder,
    [x-data="pedagangManager()"] textarea::placeholder {
        color: #9ca3af;
        opacity: 1;
    }
</style>
<script>
function pedagangManager() {
    return {
        modalOpen: false,
        deleteModalOpen: false,
        bulkDeleteModalOpen: false,
        restoreAllModalOpen: false,
        importModalOpen: false,
        mode: 'create', // 'create' | 'edit'
        targetPedagang: null,
        notify: {
            show: false,
            type: 'success',
            message: '',
            _timer: null,
        },

        init() {
            // ready
        },

        openCreateModal() {
            this.mode = 'create';
            this.targetPedagang = null;
            this.$wire.resetForm();
            this.modalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        openEditModal(item) {
            this.mode = 'edit';
            this.targetPedagang = item;

            // Set ke Livewire component via Alpine client-side tanpa roundtrip server
            this.$wire.set('pedagangId', item.id);
            this.$wire.set('nama', item.nama || '');
            this.$wire.set('nik', item.nik || '');
            this.$wire.set('alamat', item.alamat || '');
            this.$wire.set('nama_tempat', item.nama_tempat || '');
            this.$wire.set('jenis_sarana', item.jenis_sarana || '');
            this.$wire.set('ukuran', item.ukuran || '');
            this.$wire.set('tarif_per_meter', item.tarif_per_meter || '');
            this.$wire.set('tarif_bulanan', item.tarif_bulanan || '');
            this.$wire.set('jenis_usaha', item.jenis_usaha || '');
            this.$wire.set('latitude', item.latitude || '');
            this.$wire.set('longitude', item.longitude || '');
            this.$wire.set('alamat_usaha', item.alamat_usaha || '');
            this.$wire.set('keterangan', item.keterangan || '');
            this.$wire.set('pasar_id', item.pasar_id || '');

            this.modalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeModal() {
            this.modalOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        openDeleteModal(item) {
            this.targetPedagang = item;
            this.$wire.set('deleteId', item.id);
            this.$wire.set('deleteName', item.nama || '');
            this.deleteModalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeDeleteModal() {
            this.deleteModalOpen = false;
            this.targetPedagang = null;
            document.body.classList.remove('overflow-hidden');
        },

        openBulkDeleteModal() {
            this.bulkDeleteModalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeBulkDeleteModal() {
            this.bulkDeleteModalOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        openRestoreAllModal() {
            this.restoreAllModalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeRestoreAllModal() {
            this.restoreAllModalOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        openImportModal() {
            this.importModalOpen = true;
            document.body.classList.add('overflow-hidden');
        },

        closeImportModal() {
            this.importModalOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        showNotify(detail) {
            clearTimeout(this.notify._timer);
            const payload = Array.isArray(detail) ? (detail[0] || {}) : (detail || {});
            this.notify.type = payload.type ?? 'success';
            this.notify.message = payload.message ?? '';
            this.notify.show = true;
            this.notify._timer = setTimeout(() => { this.notify.show = false; }, 3500);
        }
    };
}
</script>
@endpush
