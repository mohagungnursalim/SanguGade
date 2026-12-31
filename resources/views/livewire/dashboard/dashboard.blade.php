<div class="space-y-6" wire:poll.5000ms>
    {{-- =====================================================================
         KOP FILTER DASHBOARD

    {{-- =====================================================================
         KOP INFORMASI DASHBOARD
    ====================================================================== --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="p-2.5 bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300 rounded-xl">
                    <i class="fa-solid fa-chart-line text-2xl"></i>
                </span>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-gray-800 dark:text-white">
                        Dashboard Monitoring Sangu Gade
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Sistem Informasi dan Monitoring Pengelolaan Pasar.
                    </p>
                </div>
            </div>
        </div>

        {{-- Badge Status Cache Global & Tombol Cetak Laporan PDF --}}
        <div class="flex flex-wrap items-center gap-2" x-data="{ printModalOpen: false, printTimeframe: '{{ $timeframe }}' }">
           @can('read')
                @can('export')
                <button
                    type="button"
                    @click="printModalOpen = true"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>Cetak Laporan (PDF)</span>
                </button>
                @endcan
           @endcan

            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Diperbarui {{ $lastUpdated->diffForHumans() }}
            </span>

            @can('read')
                @can('export')
                {{-- Modal Filter Cetak Laporan PDF --}}
                <div
                    x-show="printModalOpen"
                    x-cloak
                    class="fixed inset-0 z-50 overflow-y-auto"
                    role="dialog"
                    aria-modal="true">
                    <div x-show="printModalOpen" class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="printModalOpen = false"></div>
                    <div class="flex min-h-full items-center justify-center p-4">
                        <div
                            class="relative w-full max-w-lg bg-white dark:bg-gray-800 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-700 overflow-hidden"
                            @click.stop
                        >
                            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <i class="fa-solid fa-file-pdf text-rose-600"></i>
                                    Filter Cetak Laporan Rekapitulasi
                                </h3>
                                <button type="button" @click="printModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 p-1 rounded-lg">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
    
                            <form
                                action="{{ route('dashboard.laporan-rekapitulasi.cetak') }}"
                                method="GET"
                                target="_blank"
                                @submit="printModalOpen = false"
                                class="p-6 space-y-4"
                            >
                                {{-- Filter Pasar: Admin & OPD bisa pilih, Operator terkunci --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pasar</label>
                                    @if(auth()->user()->hasRole('admin|opd'))
                                        <select name="pasar_id" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                            <option value="">Semua Pasar (Konsolidasi)</option>
                                            @foreach($pasars as $p)
                                                <option value="{{ $p->id }}" @selected((string)$pasarId === (string)$p->id)>{{ $p->nama_pasar }} ({{ $p->kecamatan }})</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input
                                            type="text"
                                            readonly
                                            value="{{ auth()->user()->pasar?->nama_pasar ?? 'Pasar Terdaftar' }}"
                                            class="w-full px-3 py-2 text-xs bg-gray-100 dark:bg-gray-600 border border-gray-300 dark:border-gray-500 rounded-lg text-gray-700 dark:text-gray-200 cursor-not-allowed"
                                        >
                                        <input type="hidden" name="pasar_id" value="{{ auth()->user()->pasar_id }}">
                                    @endif
                                </div>
    
                                {{-- Jenis Periode --}}
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jenis Periode Laporan</label>
                                    <select name="timeframe" x-model="printTimeframe" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                        <option value="bulan">Per Bulan</option>
                                        <option value="tahun">Per Tahun (Semua Tahun)</option>
                                        <option value="hari">Per Hari (Bulan Terpilih)</option>
                                        <option value="periode">Rentang Tanggal (A ke B)</option>
                                    </select>
                                </div>
    
                                {{-- Tahun & Bulan --}}
                                <div class="grid grid-cols-2 gap-4" x-show="printTimeframe !== 'periode' && printTimeframe !== 'tahun'">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tahun</label>
                                        <select name="tahun" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                            @foreach($tahunList as $th)
                                                <option value="{{ $th }}" @selected((int)$selectedTahun === (int)$th)>{{ $th }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Bulan</label>
                                        <select name="bulan" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                            @foreach([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $num => $namaBln)
                                                <option value="{{ $num }}" @selected((int)$selectedBulan === (int)$num)>{{ $namaBln }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
    
                                {{-- Rentang Tanggal --}}
                                <div class="grid grid-cols-2 gap-4" x-show="printTimeframe === 'periode'">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Dari Tanggal</label>
                                        <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Sampai Tanggal</label>
                                        <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 text-xs bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-900 dark:text-white">
                                    </div>
                                </div>
    
                                <div class="flex justify-end gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                                    <button type="button" @click="printModalOpen = false" class="px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">
                                        Batal
                                    </button>
                                    <button type="submit" class="inline-flex items-center gap-2 px-5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-xs transition">
                                        <i class="fa-solid fa-print"></i>
                                        <span>Cetak Laporan</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>         
                @endcan
            @endcan

        </div>
    </div>

    {{-- =====================================================================
         4 KARTU STATISTIK UTAMA (MENGIKUTI FILTERING AKTIF)
    ====================================================================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Total Pendapatan Retribusi Sesuai Filter --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm relative overflow-hidden group">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Retribusi (Filter)</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-900/40 dark:text-emerald-300 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-vault"></i>
                </span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                Rp {{ number_format($totalPendapatan, 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1">
                <i class="fa-solid fa-receipt text-emerald-500"></i>
                <span>{{ number_format($totalTransaksi) }} transaksi pada filter aktif</span>
            </p>
        </div>

        {{-- Total Pasar Terkelola / Terpilih --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm relative overflow-hidden group">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Pasar Dipantau</span>
                <span class="w-9 h-9 rounded-xl bg-blue-100 text-blue-600 dark:bg-blue-900/40 dark:text-blue-300 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-shop"></i>
                </span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ $totalPasar }} Pasar
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1 truncate" title="{{ $namaFilterPasar }}">
                <i class="fa-solid fa-location-dot text-blue-500"></i>
                <span>{{ $namaFilterPasar }}</span>
            </p>
        </div>

        {{-- Total Pedagang --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm relative overflow-hidden group">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400">Total Pedagang</span>
                <span class="w-9 h-9 rounded-xl bg-purple-100 text-purple-600 dark:bg-purple-900/40 dark:text-purple-300 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-users"></i>
                </span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ number_format($totalPedagang) }} Orang
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1">
                <i class="fa-solid fa-door-open text-purple-500"></i>
                <span>{{ number_format(($pasarTotals->total_kios ?? 0) + ($pasarTotals->total_los ?? 0) + ($pasarTotals->total_lapak ?? 0) + ($pasarTotals->total_ruko ?? 0)) }} total Kios, Los, Lapak & Ruko</span>
            </p>
        </div>

        {{-- Luas Total Lahan --}}
        <div class="p-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm relative overflow-hidden group">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400">Total Luas Lahan</span>
                <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-300 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-ruler-combined"></i>
                </span>
            </div>
            <p class="text-2xl font-black text-gray-900 dark:text-white">
                {{ number_format($pasarTotals->total_luas ?? 0) }} m²
            </p>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1">
                <i class="fa-solid fa-check-circle text-green-500"></i>
                <span>{{ number_format($pasarTotals->total_baik ?? 0) }} unit sarana baik</span>
            </p>
        </div>
    </div>

    {{-- =====================================================================
         PANEL GRAFIK PENDAPATAN PASAR (LINE CHART) DENGAN FILTER LENGKAP
    ====================================================================== --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6"
         x-data="chartManager()"
         x-init="initChart(@js($chartData))"
         @chart-data-updated.window="updateChart($event.detail.chartData)"
    >
        {{-- Header Grafik & Tab Timeframe (Tahun / Bulan / Hari / Periode A ke B) --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 pb-5 border-b border-gray-100 dark:border-gray-700">
            <div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-chart-line text-emerald-600 text-lg"></i>
                    <h2 class="text-lg font-black text-gray-900 dark:text-white">
                        Tren Pendapatan Retribusi Pasar
                    </h2>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Pantau pergerakan penerimaan retribusi pasar
                </p>
            </div>

            {{-- Tab Pilihan Timeframe: Pertahun, Perbulan, Perhari, Periode --}}
            <div class="flex items-center p-1 bg-gray-100 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
                <button
                    type="button"
                    wire:click="setTimeframe('tahun')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $timeframe === 'tahun' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                >
                    <i class="fa-regular fa-calendar mr-1"></i> Per Tahun
                </button>
                <button
                    type="button"
                    wire:click="setTimeframe('bulan')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $timeframe === 'bulan' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                >
                    <i class="fa-regular fa-calendar-days mr-1"></i> Per Bulan
                </button>
                <button
                    type="button"
                    wire:click="setTimeframe('hari')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $timeframe === 'hari' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                >
                    <i class="fa-solid fa-clock mr-1"></i> Per Hari
                </button>
                <button
                    type="button"
                    wire:click="setTimeframe('periode')"
                    class="px-3 py-1.5 text-xs font-bold rounded-lg transition {{ $timeframe === 'periode' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                >
                    <i class="fa-solid fa-arrows-left-right mr-1"></i> Periode (A ke B)
                </button>
            </div>
        </div>

        {{-- BARIS FILTER INPUT: FILTER PASAR, TAHUN, BULAN, DAN PERIODE TANGGAL A KE B --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 my-4 p-4 bg-gray-50 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-700">
            {{-- 1. Filter Pasar --}}
            <div>
                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                    <i class="fa-solid fa-shop text-emerald-600 mr-1"></i> Filter Pasar:
                </label>
                <select
                    wire:model.live="pasarId"
                    class="w-full text-xs py-2 px-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-emerald-500 font-medium"
                >
                    <option value="">Semua Pasar (Konsolidasi)</option>
                    @foreach ($pasars as $p)
                        <option value="{{ $p->id }}">{{ $p->nama_pasar }} ({{ $p->kecamatan }})</option>
                    @endforeach
                </select>
            </div>

            {{-- 2. Filter Tahun (muncul jika mode bulan / hari) --}}
            <div class="{{ $timeframe === 'periode' || $timeframe === 'tahun' ? 'opacity-50 pointer-events-none' : '' }}">
                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                    <i class="fa-regular fa-calendar mr-1 text-blue-600"></i> Pilih Tahun:
                </label>
                <select
                    wire:model.live="selectedTahun"
                    class="w-full text-xs py-2 px-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 font-medium"
                >
                    @foreach ($tahunList as $th)
                        <option value="{{ $th }}">{{ $th }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 3. Filter Bulan (muncul saat mode per hari) --}}
            <div class="{{ $timeframe !== 'hari' ? 'opacity-50 pointer-events-none' : '' }}">
                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                    <i class="fa-regular fa-calendar-days mr-1 text-purple-600"></i> Pilih Bulan (Mode Hari):
                </label>
                <select
                    wire:model.live="selectedBulan"
                    class="w-full text-xs py-2 px-3 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-purple-500 font-medium"
                >
                    @foreach ([
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ] as $num => $namaBln)
                        <option value="{{ $num }}">{{ $namaBln }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 4. Filter Periode Tanggal A ke B --}}
            <div class="{{ $timeframe !== 'periode' ? 'opacity-50 pointer-events-none' : '' }}">
                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 mb-1">
                    <i class="fa-solid fa-arrows-left-right mr-1 text-amber-600"></i> Rentang Tanggal (A ke B):
                </label>
                <div class="flex items-center gap-1.5">
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="w-1/2 text-[11px] py-1.5 px-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500"
                    />
                    <span class="text-xs text-gray-400 font-bold">-</span>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="w-1/2 text-[11px] py-1.5 px-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-amber-500"
                    />
                </div>
            </div>
        </div>

        {{-- Ringkasan Mini Chart --}}
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4 px-2">
            <div class="flex items-center gap-4">
                <div>
                    <span class="text-[10px] text-gray-400 uppercase font-bold tracking-wider block">Total Pada Periode Ini:</span>
                    <span class="text-lg font-black text-emerald-600 dark:text-emerald-400" x-text="formatRupiah(chartData?.total)">Rp {{ number_format($chartData['total'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="hidden sm:block border-l border-gray-200 dark:border-gray-700 pl-4">
                    <span class="text-[10px] text-gray-400 uppercase font-bold tracking-wider block">Tertinggi:</span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="formatRupiah(chartData?.max)">Rp {{ number_format($chartData['max'] ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="hidden sm:block border-l border-gray-200 dark:border-gray-700 pl-4">
                    <span class="text-[10px] text-gray-400 uppercase font-bold tracking-wider block">Rata-rata:</span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300" x-text="formatRupiah(chartData?.avg)">Rp {{ number_format($chartData['avg'] ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-1 p-1 bg-gray-100 dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700"
                     role="group"
                     aria-label="Jenis grafik pendapatan">
                    <button
                        type="button"
                        @click="setChartType('line')"
                        :aria-pressed="chartType === 'line'"
                        :class="chartType === 'line' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                        class="px-2.5 py-1.5 text-xs font-bold rounded-md transition"
                    >
                        <i class="fa-solid fa-chart-line mr-1"></i> Line
                    </button>
                    <button
                        type="button"
                        @click="setChartType('bar')"
                        :aria-pressed="chartType === 'bar'"
                        :class="chartType === 'bar' ? 'bg-white dark:bg-gray-700 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                        class="px-2.5 py-1.5 text-xs font-bold rounded-md transition"
                    >
                        <i class="fa-solid fa-chart-column mr-1"></i> Bar
                    </button>
                </div>

                <div wire:loading wire:target="timeframe, pasarId, selectedTahun, selectedBulan, startDate, endDate, setTimeframe" class="text-xs text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5 font-bold">
                    <i class="fas fa-spinner fa-spin"></i> Memperbarui data grafik...
                </div>
            </div>
        </div>

        {{-- Canvas Chart.js --}}
        <div class="relative w-full h-80" wire:ignore>
            <canvas id="pendapatanLineChart"></canvas>
        </div>
    </div>

    {{-- =====================================================================
         GRID 4 GRAFIK TAMBAHAN: RANKING BAR CHART & 3 PIE/DONUT CHARTS
    ====================================================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6"
         x-data="extraChartsManager()"
         x-init="initCharts(@js($allChartsData))"
         @extra-charts-updated.window="updateCharts($event.detail.charts)"
    >
        {{-- 1. Bar Chart: Ranking Realisasi Retribusi Antar Pasar --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-emerald-100 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400">
                        <i class="fa-solid fa-chart-simple"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Ranking Realisasi Retribusi per Pasar
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Perbandingan penerimaan retribusi antar pasar pada filter aktif
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative w-full h-72" wire:ignore>
                <canvas id="rankingPasarBarChart"></canvas>
            </div>
        </div>

        {{-- 2. Pie / Donut Chart: Komposisi Jenis Usaha Pedagang --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-amber-100 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400">
                        <i class="fa-solid fa-chart-pie"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Komposisi Jenis Usaha Pedagang
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Sebaran komoditas/usaha pedagang yang terdata
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative w-full h-72" wire:ignore>
                <canvas id="jenisUsahaPieChart"></canvas>
            </div>
        </div>

        {{-- 3. Donut Chart: Proporsi Jenis Sarana Berdagang --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-blue-100 text-blue-600 dark:bg-blue-950/40 dark:text-blue-400">
                        <i class="fa-solid fa-store"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Proporsi Jenis Sarana Berdagang
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Distribusi tempat usaha pedagang (Kios, Los, Lapak, dll)
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative w-full h-72" wire:ignore>
                <canvas id="jenisSaranaDonutChart"></canvas>
            </div>
        </div>

        {{-- 4. Pie Chart: Kondisi Fisik Sarana & Bangunan Pasar --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-purple-100 text-purple-600 dark:bg-purple-950/40 dark:text-purple-400">
                        <i class="fa-solid fa-building-circle-check"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Kondisi Fisik Sarana Bangunan
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Kelayakan unit sarana prasarana pasar
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative w-full h-72" wire:ignore>
                <canvas id="kondisiSaranaPieChart"></canvas>
            </div>
        </div>

        {{-- 5. Doughnut Chart: Status Pedagang (Aktif & Keluar 30 Hari) --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6 flex flex-col justify-between lg:col-span-2">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700 mb-4">
                <div class="flex items-center gap-2">
                    <span class="p-2 rounded-lg bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400">
                        <i class="fa-solid fa-user-check"></i>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Status Pedagang (Aktif & Keluar)
                        </h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Perbandingan pedagang aktif di pasar dengan pedagang keluar (retensi 30 hari sebelum terhapus permanen)
                        </p>
                    </div>
                </div>
            </div>
            <div class="relative w-full h-72" wire:ignore>
                <canvas id="statusPedagangPieChart"></canvas>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         TABEL REKAPITULASI PENDAPATAN PER PASAR (GLOBAL CACHED)
    ====================================================================== --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="fa-solid fa-ranking-star text-amber-500"></i>
                    Peringkat Akumulasi Retribusi Berdasarkan Pasar
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{--  --}}
                </p>
            </div>
            <a
                wire:navigate
                href="{{ route('dashboard.sarana-prasarana') }}"
                class="inline-flex items-center text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline"
            >
                Kelola Sarana Prasarana <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left text-gray-700 dark:text-gray-300">
                <thead class="bg-gray-50 dark:bg-gray-900 uppercase text-[10px] tracking-wider font-bold text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th class="px-3 py-3 w-12 text-center">Rank</th>
                        <th class="px-3 py-3">Nama Pasar</th>
                        <th class="px-3 py-3">Kecamatan</th>
                        <th class="px-3 py-3 text-center">Status Operasional</th>
                        <th class="px-3 py-3 text-center">Jumlah Bukti SSRD</th>
                        <th class="px-3 py-3 text-right">Total Penerimaan</th>
                        <th class="px-3 py-3 text-center w-28">Status Retribusi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($ringkasanPerPasar as $idx => $rPasar)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-900 transition">
                            <td class="px-3 py-3 text-center font-bold font-mono">
                                @if ($idx === 0)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-800 text-xs">🥇</span>
                                @elseif ($idx === 1)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-gray-200 text-gray-800 text-xs">🥈</span>
                                @elseif ($idx === 2)
                                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-800/20 text-amber-900 text-xs">🥉</span>
                                @else
                                    {{ $idx + 1 }}
                                @endif
                            </td>
                            <td class="px-3 py-3 font-bold text-gray-900 dark:text-white">
                                {{ $rPasar->nama_pasar }}
                            </td>
                            <td class="px-3 py-3 text-gray-500 dark:text-gray-400">
                                Kec. {{ $rPasar->kecamatan }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if (strtolower($rPasar->status_pasar) === 'mingguan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 mr-1.5"></span>
                                        Mingguan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Harian
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                                    {{ $rPasar->pendapatan_pasars_count ?? 0 }} SSRD
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right font-black text-emerald-600 dark:text-emerald-400 text-sm">
                                Rp {{ number_format($rPasar->pendapatan_pasars_sum_jumlah_retribusi ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if (($rPasar->pendapatan_pasars_sum_jumlah_retribusi ?? 0) > 0)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                        Nihil
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400">Belum ada data rekapitulasi pasar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div x-data="{ filtersOpen: false }" @keydown.escape.window="filtersOpen = false">
        <button
            type="button"
            x-show="!filtersOpen"
            @click="filtersOpen = true"
            aria-controls="dashboard-floating-filters"
            aria-expanded="false"
            aria-label="Buka filter dashboard"
            title="Filter dashboard"
            class="fixed right-4 bottom-4 sm:right-6 z-40 inline-flex items-center gap-2 rounded-full bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-emerald-800 focus:outline-none focus:ring-4 focus:ring-emerald-300 dark:bg-emerald-600 dark:hover:bg-emerald-500 dark:focus:ring-emerald-900"
        >
            <i class="fa-solid fa-sliders" aria-hidden="true"></i>
            <span>Filter</span>
        </button>

        <div
            x-show="filtersOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-4"
            class="fixed inset-0 z-50 bg-gray-950/30 sm:bg-transparent"
            @click="filtersOpen = false"
        >
            <section
                id="dashboard-floating-filters"
                role="dialog"
                aria-modal="true"
                aria-labelledby="dashboard-floating-filters-title"
                @click.stop
                class="absolute right-3 bottom-20 flex max-h-[calc(100vh-6rem)] w-[calc(100vw-1.5rem)] max-w-sm flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl sm:right-6 sm:bottom-20 sm:top-auto sm:max-h-[calc(100vh-3rem)] dark:border-gray-700 dark:bg-gray-800"
            >
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <div>
                        <h2 id="dashboard-floating-filters-title" class="flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white">
                            <i class="fa-solid fa-sliders text-emerald-600 dark:text-emerald-400" aria-hidden="true"></i>
                            Filter Dashboard
                        </h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Perubahan diterapkan otomatis.</p>
                    </div>
                    <button
                        type="button"
                        @click="filtersOpen = false"
                        aria-label="Tutup filter dashboard"
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="space-y-4 overflow-y-auto p-5">
                    <div
                        wire:loading.flex
                        wire:target="timeframe, pasarId, selectedTahun, selectedBulan, startDate, endDate, setTimeframe"
                        role="status"
                        aria-live="polite"
                        class="items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"
                    >
                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>Memperbarui data filter...</span>
                    </div>
                    <div>
                        <label for="floating-filter-timeframe" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tampilkan berdasarkan</label>
                        <select
                            id="floating-filter-timeframe"
                            wire:model.live="timeframe"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        >
                            <option value="tahun">Per Tahun</option>
                            <option value="bulan">Per Bulan</option>
                            <option value="hari">Per Hari</option>
                            <option value="periode">Rentang Tanggal</option>
                        </select>
                    </div>

                    <div>
                        <label for="floating-filter-pasar" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pasar</label>
                        <select
                            id="floating-filter-pasar"
                            wire:model.live="pasarId"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        >
                            <option value="">Semua Pasar</option>
                            @foreach ($pasars as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_pasar }} ({{ $p->kecamatan }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="$wire.timeframe !== 'periode' && $wire.timeframe !== 'tahun'" x-cloak>
                        <label for="floating-filter-tahun" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tahun</label>
                        <select
                            id="floating-filter-tahun"
                            wire:model.live="selectedTahun"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        >
                            @foreach ($tahunList as $th)
                                <option value="{{ $th }}">{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="$wire.timeframe === 'hari'" x-cloak>
                        <label for="floating-filter-bulan" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Bulan</label>
                        <select
                            id="floating-filter-bulan"
                            wire:model.live="selectedBulan"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        >
                            @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $num => $namaBln)
                                <option value="{{ $num }}">{{ $namaBln }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="$wire.timeframe === 'periode'" x-cloak class="space-y-3">
                        <div>
                            <label for="floating-filter-start-date" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Dari tanggal</label>
                            <input
                                id="floating-filter-start-date"
                                type="date"
                                wire:model.live="startDate"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                        </div>
                        <div>
                            <label for="floating-filter-end-date" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Sampai tanggal</label>
                            <input
                                id="floating-filter-end-date"
                                type="date"
                                wire:model.live="endDate"
                                class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            >
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

</div>

@push('scripts')
<script>
// Penyimpanan instance Chart.js di luar state reaktif Alpine agar tidak terbungkus Proxy
window.__dashboardCharts = window.__dashboardCharts || {
    pendapatanLine: null,
    rankingPasar: null,
    jenisUsaha: null,
    jenisSarana: null,
    kondisiSarana: null,
    statusPedagang: null,
};

function getChartTheme() {
    const isDark = document.documentElement.classList.contains('dark');
    return {
        isDark,
        gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)',
        textColor: isDark ? '#d1d5db' : '#4b5563',
        borderColor: isDark ? '#1f2937' : '#ffffff',
        pointBorderColor: isDark ? '#1f2937' : '#ffffff',
        lineColor: isDark ? '#10b981' : '#059669',
        lineGradientTop: isDark ? 'rgba(16, 185, 129, 0.30)' : 'rgba(5, 150, 105, 0.35)',
        tooltipBg: isDark ? '#0f172a' : '#111827',
        tooltipTitle: '#ffffff',
        tooltipBody: isDark ? '#e5e7eb' : '#f3f4f6',
        tooltipBorder: isDark ? '#334155' : 'transparent',
        tooltipBorderWidth: isDark ? 1 : 0,
    };
}

function applyThemeToExistingCharts() {
    const theme = getChartTheme();
    const charts = window.__dashboardCharts || {};

    if (charts.pendapatanLine) {
        const c = charts.pendapatanLine;
        const ds = c.data.datasets[0];
        if (ds) {
            if (c.config.type === 'line') {
                ds.borderColor = theme.lineColor;
            }
            ds.pointBorderColor = theme.pointBorderColor;
        }
        if (c.options.scales?.x) {
            c.options.scales.x.grid.color = theme.gridColor;
            c.options.scales.x.ticks.color = theme.textColor;
        }
        if (c.options.scales?.y) {
            c.options.scales.y.grid.color = theme.gridColor;
            c.options.scales.y.ticks.color = theme.textColor;
        }
        if (c.options.plugins?.tooltip) {
            c.options.plugins.tooltip.backgroundColor = theme.tooltipBg;
            c.options.plugins.tooltip.titleColor = theme.tooltipTitle;
            c.options.plugins.tooltip.borderColor = theme.tooltipBorder;
            c.options.plugins.tooltip.borderWidth = theme.tooltipBorderWidth;
        }
        c.update('none');
    }

    if (charts.rankingPasar) {
        const c = charts.rankingPasar;
        if (c.options.scales?.x) {
            c.options.scales.x.grid.color = theme.gridColor;
            c.options.scales.x.ticks.color = theme.textColor;
        }
        if (c.options.scales?.y) {
            c.options.scales.y.ticks.color = theme.textColor;
        }
        if (c.options.plugins?.tooltip) {
            c.options.plugins.tooltip.backgroundColor = theme.tooltipBg;
            c.options.plugins.tooltip.titleColor = theme.tooltipTitle;
            c.options.plugins.tooltip.borderColor = theme.tooltipBorder;
            c.options.plugins.tooltip.borderWidth = theme.tooltipBorderWidth;
        }
        c.update('none');
    }

    ['jenisUsaha', 'jenisSarana', 'kondisiSarana'].forEach((key) => {
        const c = charts[key];
        if (!c) return;
        if (c.data.datasets[0]) {
            c.data.datasets[0].borderColor = theme.borderColor;
        }
        if (c.options.plugins?.legend?.labels) {
            c.options.plugins.legend.labels.color = theme.textColor;
        }
        if (c.options.plugins?.tooltip) {
            c.options.plugins.tooltip.backgroundColor = theme.tooltipBg;
            c.options.plugins.tooltip.titleColor = theme.tooltipTitle;
            c.options.plugins.tooltip.bodyColor = theme.tooltipBody;
            c.options.plugins.tooltip.borderColor = theme.tooltipBorder;
            c.options.plugins.tooltip.borderWidth = theme.tooltipBorderWidth;
        }
        c.update('none');
    });

    if (charts.statusPedagang) {
        const c = charts.statusPedagang;
        if (c.options.scales?.x) {
            c.options.scales.x.ticks.color = theme.textColor;
        }
        if (c.options.scales?.y) {
            c.options.scales.y.grid.color = theme.gridColor;
            c.options.scales.y.ticks.color = theme.textColor;
        }
        if (c.options.plugins?.legend?.labels) {
            c.options.plugins.legend.labels.color = theme.textColor;
        }
        if (c.options.plugins?.tooltip) {
            c.options.plugins.tooltip.backgroundColor = theme.tooltipBg;
            c.options.plugins.tooltip.titleColor = theme.tooltipTitle;
            c.options.plugins.tooltip.borderColor = theme.tooltipBorder;
            c.options.plugins.tooltip.borderWidth = theme.tooltipBorderWidth;
        }
        c.update('none');
    }
}

if (!window.__dashboardThemeObserver) {
    window.__dashboardThemeObserver = new MutationObserver(() => {
        applyThemeToExistingCharts();
    });
    window.__dashboardThemeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
}

function normalizeChartData(raw) {
    if (!raw || typeof raw !== 'object') {
        return { labels: ['-'], data: [0], total: 0, max: 0, avg: 0 };
    }

    const labels = Array.isArray(raw.labels) && raw.labels.length ? Array.from(raw.labels) : ['-'];
    const data = Array.isArray(raw.data) && raw.data.length ? raw.data.map((v) => Number(v) || 0) : [0];

    return {
        labels,
        data,
        total: Number(raw.total) || 0,
        max: Number(raw.max) || 0,
        avg: Number(raw.avg) || 0,
    };
}

/**
 * Alpine component untuk mengontrol grafik pendapatan Chart.js
 */
function chartManager() {
    return {
        chartData: null,
        chartType: 'line',

        formatRupiah(val) {
            return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
        },

        setChartType(type) {
            if (type !== 'line' && type !== 'bar') return;
            if (this.chartType === type) return;

            this.chartType = type;
            this.initChart(this.chartData);
        },

        initChart(initialData) {
            if (initialData) {
                this.chartData = normalizeChartData(initialData);
            }

            if (window.__dashboardLineInitTimer) {
                clearTimeout(window.__dashboardLineInitTimer);
                window.__dashboardLineInitTimer = null;
            }

            const oldCanvas = document.getElementById('pendapatanLineChart');
            if (!oldCanvas) return;

            // Pastikan library Chart.js sudah termuat
            if (typeof Chart === 'undefined') {
                window.__dashboardLineInitTimer = setTimeout(() => this.initChart(initialData), 100);
                return;
            }

            // Bersihkan SEMUA instance Chart.js sebelumnya (registry + referensi global)
            const existing = Chart.getChart(oldCanvas);
            if (existing) {
                existing.destroy();
            }
            if (window.__dashboardCharts.pendapatanLine && window.__dashboardCharts.pendapatanLine !== existing) {
                window.__dashboardCharts.pendapatanLine.destroy();
            }
            window.__dashboardCharts.pendapatanLine = null;

            // Ganti elemen <canvas> agar tidak ada listener mousemove/click/resize lama yang tersisa (orphan)
            const container = oldCanvas.parentElement;
            let ctx = oldCanvas;
            if (container) {
                const freshCanvas = document.createElement('canvas');
                freshCanvas.id = 'pendapatanLineChart';
                container.replaceChildren(freshCanvas);
                ctx = freshCanvas;
            }

            const theme = getChartTheme();
            const gridColor = theme.gridColor;
            const textColor = theme.textColor;

            const current = normalizeChartData(this.chartData);
            const defaultLabels = current.labels.slice();
            const defaultData = current.data.slice();
            const highestValue = Math.max(...defaultData);
            const pointColors = defaultData.map((value) => value === highestValue ? '#f97316' : theme.lineColor);
            const barColors = defaultData.map((value) => value === highestValue ? '#f97316' : '#10b981');

            window.__dashboardCharts.pendapatanLine = new Chart(ctx, {
                type: this.chartType,
                data: {
                    labels: defaultLabels,
                    datasets: [{
                        label: 'Pendapatan Retribusi (Rp)',
                        data: defaultData,
                        borderColor: this.chartType === 'line' ? theme.lineColor : barColors,
                        backgroundColor: this.chartType === 'line'
                            ? (context) => {
                                const chart = context.chart;
                                const {ctx, chartArea} = chart;
                                if (!chartArea) return null;
                                const t = getChartTheme();
                                const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                                gradient.addColorStop(0, t.lineGradientTop);
                                gradient.addColorStop(1, 'rgba(5, 150, 105, 0.00)');
                                return gradient;
                            }
                            : barColors,
                        borderWidth: this.chartType === 'line' ? 2.5 : 0,
                        borderRadius: this.chartType === 'bar' ? 6 : 0,
                        fill: this.chartType === 'line',
                        tension: 0.20,
                        pointBackgroundColor: pointColors,
                        pointBorderColor: theme.pointBorderColor,
                        pointBorderWidth: 2,
                        pointRadius: this.chartType === 'line' ? 4 : 0,
                        pointHoverRadius: 6,
                        pointHitRadius: 15,
                        spanGaps: true,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 250,
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: false,
                        },
                        tooltip: {
                            enabled: true,
                            mode: 'index',
                            intersect: false,
                            backgroundColor: theme.tooltipBg,
                            titleColor: theme.tooltipTitle,
                            bodyColor: '#10b981',
                            borderColor: theme.tooltipBorder,
                            borderWidth: theme.tooltipBorderWidth,
                            padding: 10,
                            boxPadding: 4,
                            callbacks: {
                                label: function(context) {
                                    let val = context.raw || 0;
                                    return 'Retribusi: Rp ' + Number(val).toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: gridColor,
                            },
                            ticks: {
                                color: textColor,
                                font: { size: 10 }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: gridColor,
                            },
                            ticks: {
                                color: textColor,
                                font: { size: 10 },
                                callback: function(value) {
                                    if (value >= 1000000000) {
                                        return (value / 1000000000).toFixed(1) + ' M';
                                    }
                                    if (value >= 1000000) {
                                        return (value / 1000000).toFixed(1) + ' Jt';
                                    }
                                    if (value >= 1000) {
                                        return (value / 1000).toFixed(0) + ' Rb';
                                    }
                                    return value;
                                }
                            }
                        }
                    }
                }
            });
        },

        updateChart(newData) {
            if (!newData) return;
            const normalized = normalizeChartData(newData);
            this.chartData = normalized;

            // Re-render bersih dengan instance non-reaktif agar skala, tooltip, dan interaksi klik selalu akurat saat ganti filter
            this.initChart(normalized);
        }
    };
}

// Fallback listener agar chart di-init saat navigasi SPA Livewire berpindah ke dashboard
document.addEventListener('livewire:navigated', () => {
    const ctx = document.getElementById('pendapatanLineChart');
    if (ctx && typeof Chart !== 'undefined' && !Chart.getChart(ctx)) {
        if (typeof window.chartManager === 'function') {
            const el = ctx.closest('[x-data]');
            if (el && el._x_dataStack && el._x_dataStack[0]) {
                el._x_dataStack[0].initChart();
            }
        }
    }

    const barCtx = document.getElementById('rankingPasarBarChart');
    if (barCtx && typeof Chart !== 'undefined' && !Chart.getChart(barCtx)) {
        if (typeof window.extraChartsManager === 'function') {
            const elExtra = barCtx.closest('[x-data]');
            if (elExtra && elExtra._x_dataStack && elExtra._x_dataStack[0]) {
                elExtra._x_dataStack[0].initCharts();
            }
        }
    }
});

/**
 * Alpine component untuk mengontrol 4 grafik tambahan (Bar Chart & Pie/Donut Charts)
 * Mengadopsi persis pola chartManager yang sudah stabil
 */
function extraChartsManager() {
    return {
        chartsData: null,

        initCharts(initialData) {
            if (initialData) {
                this.chartsData = initialData;
            }

            if (typeof Chart === 'undefined') {
                setTimeout(() => this.initCharts(initialData), 100);
                return;
            }

            const theme = getChartTheme();
            const gridColor = theme.gridColor;
            const textColor = theme.textColor;
            const borderColor = theme.borderColor;

            // 1. Ranking Bar Chart
            const barCtx = document.getElementById('rankingPasarBarChart');
            if (barCtx) {
                const existing = Chart.getChart(barCtx);
                if (existing) existing.destroy();

                const barLabels = (this.chartsData?.rankingPasar?.labels?.length) ? Array.from(this.chartsData.rankingPasar.labels) : ['-'];
                const barData = (this.chartsData?.rankingPasar?.data?.length) ? this.chartsData.rankingPasar.data.map((v) => Number(v) || 0) : [0];

                window.__dashboardCharts.rankingPasar = new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: barLabels,
                        datasets: [{
                            label: 'Realisasi Retribusi (Rp)',
                            data: barData,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: 300,
                        },
                        hover: {
                            mode: 'nearest',
                            intersect: false,
                        },
                        interaction: {
                            mode: 'nearest',
                            axis: 'y',
                            intersect: false,
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                enabled: true,
                                mode: 'nearest',
                                axis: 'y',
                                intersect: false,
                                backgroundColor: theme.tooltipBg,
                                titleColor: theme.tooltipTitle,
                                bodyColor: '#10b981',
                                borderColor: theme.tooltipBorder,
                                borderWidth: theme.tooltipBorderWidth,
                                padding: 10,
                                boxPadding: 4,
                                callbacks: {
                                    label: function(context) {
                                        let val = context.raw || 0;
                                        return 'Retribusi: Rp ' + Number(val).toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: {
                                    color: textColor,
                                    font: { size: 10 },
                                    callback: function(value) {
                                        if (value >= 1000000000) return (value / 1000000000).toFixed(1) + ' M';
                                        if (value >= 1000000) return (value / 1000000).toFixed(1) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                }
                            },
                            y: {
                                grid: { display: false },
                                ticks: { color: textColor, font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            // 2. Jenis Usaha Pie Chart
            const pieCtx = document.getElementById('jenisUsahaPieChart');
            if (pieCtx) {
                const existing = Chart.getChart(pieCtx);
                if (existing) existing.destroy();

                const pieLabels = (this.chartsData?.jenisUsaha?.labels?.length) ? Array.from(this.chartsData.jenisUsaha.labels) : ['-'];
                const pieData = (this.chartsData?.jenisUsaha?.data?.length) ? this.chartsData.jenisUsaha.data.map((v) => Number(v) || 0) : [0];

                window.__dashboardCharts.jenisUsaha = new Chart(pieCtx, {
                    type: 'pie',
                    data: {
                        labels: pieLabels,
                        datasets: [{
                            data: pieData,
                            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899', '#64748b'],
                            borderColor: borderColor,
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: textColor, font: { size: 11 }, boxWidth: 12, padding: 12 }
                            },
                            tooltip: {
                                backgroundColor: theme.tooltipBg,
                                titleColor: theme.tooltipTitle,
                                bodyColor: theme.tooltipBody,
                                borderColor: theme.tooltipBorder,
                                borderWidth: theme.tooltipBorderWidth,
                                padding: 10,
                                boxPadding: 4,
                                callbacks: {
                                    label: function(context) {
                                        let val = context.raw || 0;
                                        return ` ${context.label}: ` + Number(val).toLocaleString('id-ID') + ' Pedagang';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 3. Jenis Sarana Donut Chart
            const donutCtx = document.getElementById('jenisSaranaDonutChart');
            if (donutCtx) {
                const existing = Chart.getChart(donutCtx);
                if (existing) existing.destroy();

                const donutLabels = (this.chartsData?.jenisSarana?.labels?.length) ? Array.from(this.chartsData.jenisSarana.labels) : ['-'];
                const donutData = (this.chartsData?.jenisSarana?.data?.length) ? this.chartsData.jenisSarana.data.map((v) => Number(v) || 0) : [0];

                window.__dashboardCharts.jenisSarana = new Chart(donutCtx, {
                    type: 'doughnut',
                    data: {
                        labels: donutLabels,
                        datasets: [{
                            data: donutData,
                            backgroundColor: ['#3b82f6', '#06b6d4', '#6366f1', '#f59e0b', '#ec4899', '#64748b'],
                            borderColor: borderColor,
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: textColor, font: { size: 11 }, boxWidth: 12, padding: 12 }
                            },
                            tooltip: {
                                backgroundColor: theme.tooltipBg,
                                titleColor: theme.tooltipTitle,
                                bodyColor: theme.tooltipBody,
                                borderColor: theme.tooltipBorder,
                                borderWidth: theme.tooltipBorderWidth,
                                padding: 10,
                                boxPadding: 4,
                                callbacks: {
                                    label: function(context) {
                                        let val = context.raw || 0;
                                        return ` ${context.label}: ` + Number(val).toLocaleString('id-ID') + ' Sarana';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 4. Kondisi Sarana Pie Chart
            const kondisiCtx = document.getElementById('kondisiSaranaPieChart');
            if (kondisiCtx) {
                const existing = Chart.getChart(kondisiCtx);
                if (existing) existing.destroy();

                const kLabels = (this.chartsData?.kondisiSarana?.labels?.length) ? Array.from(this.chartsData.kondisiSarana.labels) : ['-'];
                const kData = (this.chartsData?.kondisiSarana?.data?.length) ? this.chartsData.kondisiSarana.data.map((v) => Number(v) || 0) : [0];

                window.__dashboardCharts.kondisiSarana = new Chart(kondisiCtx, {
                    type: 'pie',
                    data: {
                        labels: kLabels,
                        datasets: [{
                            data: kData,
                            backgroundColor: ['#10b981', '#3b82f6', '#ef4444'],
                            borderColor: borderColor,
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: textColor, font: { size: 11 }, boxWidth: 12, padding: 12 }
                            },
                            tooltip: {
                                backgroundColor: theme.tooltipBg,
                                titleColor: theme.tooltipTitle,
                                bodyColor: theme.tooltipBody,
                                borderColor: theme.tooltipBorder,
                                borderWidth: theme.tooltipBorderWidth,
                                padding: 10,
                                boxPadding: 4,
                                callbacks: {
                                    label: function(context) {
                                        let val = context.raw || 0;
                                        return ` ${context.label}: ` + Number(val).toLocaleString('id-ID') + ' Unit';
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // 5. Status Pedagang Grouped Bar Chart (Aktif vs Keluar per Pasar)
            this.renderStatusPedagangChart(this.chartsData?.statusPedagang);
        },

        renderStatusPedagangChart(dataObj) {
            const statusCtx = document.getElementById('statusPedagangPieChart');
            if (!statusCtx) return;

            const existing = Chart.getChart(statusCtx);
            if (existing) existing.destroy();

            const theme = getChartTheme();
            const gridColor = theme.gridColor;
            const textColor = theme.textColor;

            const sLabels = (dataObj?.labels?.length) ? Array.from(dataObj.labels) : ['-'];
            const sAktif = (dataObj?.aktif?.length) ? dataObj.aktif.map((v) => Number(v) || 0) : [0];
            const sKeluar = (dataObj?.keluar?.length) ? dataObj.keluar.map((v) => Number(v) || 0) : [0];

            window.__dashboardCharts.statusPedagang = new Chart(statusCtx, {
                type: 'bar',
                data: {
                    labels: sLabels,
                    datasets: [
                        {
                            label: 'Pedagang Aktif',
                            data: sAktif,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                        },
                        {
                            label: 'Pedagang Keluar',
                            data: sKeluar,
                            backgroundColor: '#f43f5e',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: textColor, font: { size: 11 }, boxWidth: 12, padding: 12 }
                        },
                        tooltip: {
                            backgroundColor: theme.tooltipBg,
                            titleColor: theme.tooltipTitle,
                            borderColor: theme.tooltipBorder,
                            borderWidth: theme.tooltipBorderWidth,
                            padding: 10,
                            boxPadding: 4,
                            callbacks: {
                                label: (context) => ` ${context.dataset.label}: ${Number(context.raw || 0).toLocaleString('id-ID')} Pedagang`
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: textColor, font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: gridColor },
                            ticks: {
                                color: textColor,
                                font: { size: 10 },
                                precision: 0
                            }
                        }
                    }
                }
            });
        },

        updateCharts(newCharts) {
            if (!newCharts) return;
            this.chartsData = newCharts;

            const theme = getChartTheme();

            // Re-render Ranking Bar agar layout scale Y & tooltip hit-area selalu presisi 100%
            const barCtx = document.getElementById('rankingPasarBarChart');
            if (barCtx && newCharts.rankingPasar) {
                const existing = Chart.getChart(barCtx);
                if (existing) existing.destroy();

                const gridColor = theme.gridColor;
                const textColor = theme.textColor;

                const barLabels = (newCharts.rankingPasar.labels?.length) ? Array.from(newCharts.rankingPasar.labels) : ['-'];
                const barData = (newCharts.rankingPasar.data?.length) ? newCharts.rankingPasar.data.map((v) => Number(v) || 0) : [0];

                window.__dashboardCharts.rankingPasar = new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: barLabels,
                        datasets: [{
                            label: 'Realisasi Retribusi (Rp)',
                            data: barData,
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: {
                            duration: 250,
                        },
                        hover: {
                            mode: 'nearest',
                            intersect: false,
                        },
                        interaction: {
                            mode: 'nearest',
                            axis: 'y',
                            intersect: false,
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                enabled: true,
                                mode: 'nearest',
                                axis: 'y',
                                intersect: false,
                                backgroundColor: theme.tooltipBg,
                                titleColor: theme.tooltipTitle,
                                bodyColor: '#10b981',
                                borderColor: theme.tooltipBorder,
                                borderWidth: theme.tooltipBorderWidth,
                                padding: 10,
                                boxPadding: 4,
                                callbacks: {
                                    label: function(context) {
                                        let val = context.raw || 0;
                                        return 'Retribusi: Rp ' + Number(val).toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: {
                                    color: textColor,
                                    font: { size: 10 },
                                    callback: function(value) {
                                        if (value >= 1000000000) return (value / 1000000000).toFixed(1) + ' M';
                                        if (value >= 1000000) return (value / 1000000).toFixed(1) + ' Jt';
                                        if (value >= 1000) return (value / 1000).toFixed(0) + ' Rb';
                                        return value;
                                    }
                                }
                            },
                            y: {
                                grid: { display: false },
                                ticks: { color: textColor, font: { size: 11 } }
                            }
                        }
                    }
                });
            }

            // Update Jenis Usaha Pie
            const jenisUsahaChart = window.__dashboardCharts.jenisUsaha;
            if (jenisUsahaChart && newCharts.jenisUsaha) {
                const labels = (newCharts.jenisUsaha.labels && newCharts.jenisUsaha.labels.length) ? Array.from(newCharts.jenisUsaha.labels) : ['-'];
                const data = (newCharts.jenisUsaha.data && newCharts.jenisUsaha.data.length) ? newCharts.jenisUsaha.data.map((v) => Number(v) || 0) : [0];
                jenisUsahaChart.data.labels = labels;
                jenisUsahaChart.data.datasets[0].data = data;
                jenisUsahaChart.data.datasets[0].borderColor = theme.borderColor;
                jenisUsahaChart.options.plugins.legend.labels.color = theme.textColor;
                jenisUsahaChart.update();
            }

            // Update Jenis Sarana Donut
            const jenisSaranaChart = window.__dashboardCharts.jenisSarana;
            if (jenisSaranaChart && newCharts.jenisSarana) {
                const labels = (newCharts.jenisSarana.labels && newCharts.jenisSarana.labels.length) ? Array.from(newCharts.jenisSarana.labels) : ['-'];
                const data = (newCharts.jenisSarana.data && newCharts.jenisSarana.data.length) ? newCharts.jenisSarana.data.map((v) => Number(v) || 0) : [0];
                jenisSaranaChart.data.labels = labels;
                jenisSaranaChart.data.datasets[0].data = data;
                jenisSaranaChart.data.datasets[0].borderColor = theme.borderColor;
                jenisSaranaChart.options.plugins.legend.labels.color = theme.textColor;
                jenisSaranaChart.update();
            }

            // Update Kondisi Sarana Pie
            const kondisiSaranaChart = window.__dashboardCharts.kondisiSarana;
            if (kondisiSaranaChart && newCharts.kondisiSarana) {
                const labels = (newCharts.kondisiSarana.labels && newCharts.kondisiSarana.labels.length) ? Array.from(newCharts.kondisiSarana.labels) : ['-'];
                const data = (newCharts.kondisiSarana.data && newCharts.kondisiSarana.data.length) ? newCharts.kondisiSarana.data.map((v) => Number(v) || 0) : [0];
                kondisiSaranaChart.data.labels = labels;
                kondisiSaranaChart.data.datasets[0].data = data;
                kondisiSaranaChart.data.datasets[0].borderColor = theme.borderColor;
                kondisiSaranaChart.options.plugins.legend.labels.color = theme.textColor;
                kondisiSaranaChart.update();
            }

            // Update Status Pedagang Grouped Bar
            if (newCharts.statusPedagang) {
                this.renderStatusPedagangChart(newCharts.statusPedagang);
            }
        }
    };
}
</script>
@endpush
