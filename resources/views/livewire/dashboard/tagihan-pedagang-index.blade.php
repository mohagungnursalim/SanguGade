<div
    class="p-6 text-gray-900 dark:text-gray-100"
    x-data="tagihanManager()"
    @pembayaran-saved.window="closePayModal()"
    @tagihan-deleted.window="closeDeleteModal()"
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
            <h1 class="text-2xl font-bold tracking-tight text-gray-800 dark:text-white">Tagihan & Status Pembayaran Retribusi</h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pantau tagihan bulanan, status lunas/menunggak, dan catat pembayaran retribusi per pedagang.</p>
        </div>

        @can('create')
        <div>
            <button
                type="button"
                wire:click="generateTagihanBulanan"
                wire:target="generateTagihanBulanan"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition disabled:opacity-50"
            >
                <i class="fas fa-file-invoice-dollar" wire:loading.remove wire:target="generateTagihanBulanan"></i>
                <i class="fas fa-spinner fa-spin" wire:loading wire:target="generateTagihanBulanan"></i>
                <span>Generate Tagihan Periode Ini</span>
            </button>
        </div>
        @endcan
    </div>

    {{-- 4 Kartu Ringkasan KPI --}}
    @php
        $persenLunas = $summary['total_tagihan'] > 0
            ? round(($summary['total_dibayar'] / $summary['total_tagihan']) * 100, 1)
            : 0;
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-blue-600 dark:text-blue-400">Total Tagihan Periode</span>
            <p class="text-xl font-black text-gray-900 dark:text-white mt-1">Rp {{ number_format($summary['total_tagihan'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ $summary['total_data'] }} pedagang tertagih</p>
        </div>

        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-emerald-600 dark:text-emerald-400">Sudah Terbayar</span>
            <p class="text-xl font-black text-emerald-600 dark:text-emerald-400 mt-1">Rp {{ number_format($summary['total_dibayar'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ $summary['count_lunas'] }} Lunas, {{ $summary['count_sebagian'] }} Sebagian</p>
        </div>

        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-rose-600 dark:text-rose-400">Total Tunggakan</span>
            <p class="text-xl font-black text-rose-600 dark:text-rose-400 mt-1">Rp {{ number_format($summary['total_tunggakan'], 0, ',', '.') }}</p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">{{ $summary['count_belum_bayar'] }} pedagang belum bayar</p>
        </div>

        <div class="p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs">
            <span class="text-[11px] font-bold uppercase text-amber-600 dark:text-amber-400">Persentase Pelunasan</span>
            <p class="text-xl font-black text-gray-900 dark:text-white mt-1">{{ $persenLunas }}%</p>
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mt-2">
                <div class="bg-emerald-500 h-2 rounded-full transition-all" style="width: {{ min(100, $persenLunas) }}%"></div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <div class="lg:col-span-2 relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                <i class="fas fa-search"></i>
            </span>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, NIK, tempat, no. kuitansi..."
                class="w-full pl-9 pr-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white"
            >
        </div>

        <select wire:model.live="filterBulan" class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
            @foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $m => $label)
                <option value="{{ $m }}">{{ $label }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterTahun" class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
            @foreach ($tahunList as $th)
                <option value="{{ $th }}">{{ $th }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus" class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
            <option value="">Semua Status</option>
            <option value="belum_bayar">Belum Bayar</option>
            <option value="sebagian">Sebagian</option>
            <option value="lunas">Lunas</option>
        </select>

        @if(auth()->user()->hasRole('admin|opd'))
        <select wire:model.live="selectedPasarId" class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
            <option value="">Semua Lokasi Pasar</option>
            @foreach($pasars as $pasar)
                <option value="{{ $pasar->id }}">{{ $pasar->nama_pasar }}</option>
            @endforeach
        </select>
        @else
        <select wire:model.live="perPage" class="py-2 px-3 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
            <option value="10">10 Data</option>
            <option value="20">20 Data</option>
            <option value="50">50 Data</option>
            <option value="100">100 Data</option>
            <option value="all">Semua Data</option>
        </select>
        @endif
    </div>

    {{-- Tabel Tagihan --}}
    @can('read')
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 uppercase font-semibold">
                    <tr>
                        <th class="px-3 py-3 w-10 text-center">No</th>
                        <th class="px-4 py-3">Pedagang</th>
                        <th class="px-4 py-3">Tempat / Sarana</th>
                        <th class="px-3 py-3">Pasar</th>
                        <th class="px-4 py-3 text-right">Tagihan</th>
                        <th class="px-4 py-3 text-right">Dibayar</th>
                        <th class="px-4 py-3 text-right">Sisa</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-4 py-3">Tgl Bayar & Kuitansi</th>
                        <th class="px-3 py-3 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($tagihans as $item)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-750 transition">
                        <td class="px-3 py-3 text-center text-gray-500">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900 dark:text-white">{{ $item->pedagang?->nama ?? '-' }}</div>
                            <div class="text-[11px] font-mono text-gray-500">{{ $item->pedagang?->nik ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-800 dark:text-gray-200">{{ $item->pedagang?->nama_tempat ?? '-' }}</div>
                            <div class="text-[11px] text-gray-500">{{ $item->pedagang?->jenis_sarana ?? '-' }} • {{ $item->pedagang?->jenis_usaha ?? '-' }}</div>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">{{ $item->pasar?->nama_pasar ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-semibold whitespace-nowrap">Rp {{ number_format($item->nominal_tagihan, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">Rp {{ number_format($item->nominal_dibayar, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">Rp {{ number_format($item->sisa_tagihan, 0, ',', '.') }}</td>
                        <td class="px-3 py-3 text-center whitespace-nowrap">
                            @if ($item->status === 'lunas')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Lunas</span>
                            @elseif ($item->status === 'sebagian')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">Sebagian</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">Belum Bayar</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            @if ($item->tanggal_bayar)
                                <div class="text-gray-800 dark:text-gray-200">{{ $item->tanggal_bayar->format('d/m/Y') }} ({{ $item->metode_pembayaran ?? 'Tunai' }})</div>
                                <div class="text-[10px] font-mono text-gray-500">{{ $item->nomor_kuitansi ?? '-' }}</div>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1">
                                @can('update')
                                    @if(auth()->user()->hasRole('admin') || auth()->user()->pasar_id === $item->pasar_id)
                                        @if($item->status !== 'lunas')
                                        <button
                                            type="button"
                                            wire:click="tandaiLunas({{ $item->id }})"
                                            wire:target="tandaiLunas({{ $item->id }})"
                                            wire:loading.attr="disabled"
                                            class="p-1.5 text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-900/30 rounded transition disabled:opacity-50"
                                            title="Tandai Lunas Cepat"
                                        >
                                            <i class="fas fa-check-double"></i>
                                        </button>
                                        @endif
                                        <button
                                            type="button"
                                            @click="openPayModal(@js($item))"
                                            class="p-1.5 text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-900/30 rounded transition"
                                            title="Catat / Edit Pembayaran"
                                        >
                                            <i class="fas fa-money-bill-wave"></i>
                                        </button>
                                    @endif
                                @endcan

                                @can('delete')
                                    @if(auth()->user()->hasRole('admin') || auth()->user()->pasar_id === $item->pasar_id)
                                    <button
                                        type="button"
                                        @click="openDeleteModal({{ $item->id }})"
                                        class="p-1.5 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30 rounded transition"
                                        title="Hapus Tagihan"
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
                        <td colspan="10" class="px-4 py-12 text-center text-gray-400 dark:text-gray-500">
                            <i class="fas fa-file-invoice text-3xl mb-2 block"></i>
                            Belum ada tagihan untuk periode ini. Klik <strong>Generate Tagihan Periode Ini</strong> untuk membuat tagihan otomatis dari data pedagang.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($hasMorePages)
            <div class="px-4 py-4 border-t border-gray-200 dark:border-gray-700 text-center">
                <button
                    type="button"
                    wire:click="loadMore"
                    wire:target="loadMore"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2 rounded-lg text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white disabled:opacity-50 transition"
                >
                    <span wire:loading.remove wire:target="loadMore"><i class="fas fa-chevron-down mr-1"></i> Tampilkan Lebih Banyak</span>
                    <span wire:loading wire:target="loadMore"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat...</span>
                </button>
                <p class="text-[11px] text-gray-500 mt-1">Menampilkan {{ $tagihans->count() }} dari {{ $totalFiltered }} tagihan</p>
            </div>
        @endif
    </div>
    @else
    <div class="p-8 text-center bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
        <i class="fas fa-lock text-3xl text-gray-400 mb-2"></i>
        <p class="text-sm font-semibold text-gray-600 dark:text-gray-300">Anda tidak memiliki izin melihat data tagihan.</p>
    </div>
    @endcan

    {{-- MODAL PEMBAYARAN (Alpine Client-Side Modal) --}}
    <div x-show="payModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="payModalOpen" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="closePayModal()"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-lg bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden" @click.stop>
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Catat Pembayaran Retribusi</h3>
                    <button type="button" @click="closePayModal()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
                </div>

                <form wire:submit="savePembayaran" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pedagang</label>
                        <input type="text" wire:model="namaPedagang" readonly class="w-full px-3 py-2 text-xs bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg cursor-not-allowed">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nominal Tagihan (Rp)</label>
                            <input type="number" step="100" wire:model="nominal_tagihan" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg">
                            @error('nominal_tagihan') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nominal Dibayar (Rp)</label>
                            <input type="number" step="100" wire:model="nominal_dibayar" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg font-bold text-emerald-600">
                            @error('nominal_dibayar') <p class="text-red-500 text-[11px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tanggal Bayar</label>
                            <input type="date" wire:model="tanggal_bayar" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Metode Pembayaran</label>
                            <select wire:model="metode_pembayaran" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg">
                                <option value="Tunai">Tunai</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="QRIS">QRIS</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor Kuitansi (Opsional)</label>
                        <input type="text" wire:model="nomor_kuitansi" placeholder="Otomatis jika dikosongkan" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Keterangan</label>
                        <textarea wire:model="keterangan" rows="2" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <button type="button" @click="closePayModal()" class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:text-gray-300">Batal</button>
                        <button type="submit" wire:target="savePembayaran" wire:loading.attr="disabled" class="px-5 py-2 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50">
                            <span wire:loading.remove wire:target="savePembayaran">Simpan Pembayaran</span>
                            <span wire:loading wire:target="savePembayaran"><i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS --}}
    <div x-show="deleteModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div x-show="deleteModalOpen" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="closeDeleteModal()"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 p-6 text-center" @click.stop>
                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4 text-xl"><i class="fas fa-exclamation-triangle"></i></div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white mb-1">Hapus Tagihan?</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">Tagihan periode ini akan dihapus dari daftar.</p>
                <div class="flex justify-center gap-3">
                    <button type="button" @click="closeDeleteModal()" class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:text-gray-300">Batal</button>
                    <button type="button" wire:click="deleteTagihan" wire:target="deleteTagihan" wire:loading.attr="disabled" class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg disabled:opacity-50">
                        <span wire:loading.remove wire:target="deleteTagihan">Ya, Hapus</span>
                        <span wire:loading wire:target="deleteTagihan"><i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function tagihanManager() {
    return {
        payModalOpen: false,
        deleteModalOpen: false,
        notify: { show: false, type: 'success', message: '', _timer: null },

        openPayModal(item) {
            this.$wire.set('tagihanId', item.id);
            this.$wire.set('namaPedagang', item.pedagang?.nama || '-');
            this.$wire.set('nominal_tagihan', item.nominal_tagihan ?? 0);
            this.$wire.set('nominal_dibayar', item.nominal_dibayar > 0 ? item.nominal_dibayar : (item.nominal_tagihan ?? 0));
            this.$wire.set('tanggal_bayar', item.tanggal_bayar ? String(item.tanggal_bayar).substring(0, 10) : '{{ date('Y-m-d') }}');
            this.$wire.set('metode_pembayaran', item.metode_pembayaran || 'Tunai');
            this.$wire.set('nomor_kuitansi', item.nomor_kuitansi || '');
            this.$wire.set('keterangan', item.keterangan || '');
            this.payModalOpen = true;
        },

        closePayModal() {
            this.payModalOpen = false;
        },

        openDeleteModal(id) {
            this.$wire.set('deleteId', id);
            this.deleteModalOpen = true;
        },

        closeDeleteModal() {
            this.deleteModalOpen = false;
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

