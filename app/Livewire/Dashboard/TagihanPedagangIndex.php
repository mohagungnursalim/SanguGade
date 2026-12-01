<?php

namespace App\Livewire\Dashboard;

use App\Helpers\PasarsCacheHelper;
use App\Helpers\TagihanCacheHelper;
use App\Models\Pedagang;
use App\Models\TagihanPedagang;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class TagihanPedagangIndex extends Component
{
    // Filter & Pagination
    public int $filterTahun;
    public int $filterBulan;
    public ?int $selectedPasarId = null;
    public string $filterStatus = ''; // '', 'lunas', 'sebagian', 'belum_bayar'
    public string $search = '';
    public string $perPage = '10'; // '10', '20', '50', '100', 'all'

    // Form Pembayaran / Edit Tagihan
    public ?int $tagihanId = null;
    public string $namaPedagang = '';
    public $nominal_tagihan = 0;
    public $nominal_dibayar = 0;
    public string $tanggal_bayar = '';
    public string $metode_pembayaran = 'Tunai';
    public string $nomor_kuitansi = '';
    public string $keterangan = '';

    // Delete target
    public ?int $deleteId = null;

    public function mount(): void
    {
        $this->filterTahun = (int) date('Y');
        $this->filterBulan = (int) date('n');
        $this->tanggal_bayar = date('Y-m-d');

        $user = auth()->user();
        if ($user && !$user->hasRole('admin') && $user->pasar_id) {
            $this->selectedPasarId = $user->pasar_id;
        }
    }

    public function updatedSearch(): void
    {
        $this->perPage = '10';
    }

    public function updatedFilterStatus(): void
    {
        $this->perPage = '10';
    }

    public function updatedSelectedPasarId(): void
    {
        $this->perPage = '10';
    }

    public function loadMore(): void
    {
        if ($this->perPage === 'all') {
            return;
        }
        $this->perPage = (string) ((int) $this->perPage + 10);
    }

    /**
     * Generate tagihan bulanan untuk seluruh pedagang aktif pada periode & pasar terpilih.
     */
    public function generateTagihanBulanan(): void
    {
        $user = auth()->user();
        abort_if(!$user->can('create'), 403, 'Tidak memiliki izin membuat tagihan.');

        $targetPasarId = (!$user->hasRole('admin') && $user->pasar_id)
            ? $user->pasar_id
            : $this->selectedPasarId;

        $pedagangsQuery = Pedagang::query();
        if ($targetPasarId) {
            $pedagangsQuery->where('pasar_id', $targetPasarId);
        }

        $pedagangs = $pedagangsQuery->get(['id', 'pasar_id', 'tarif_bulanan']);

        if ($pedagangs->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Tidak ada data pedagang aktif untuk digenerate.');
            return;
        }

        $existingPedagangIds = TagihanPedagang::where('tahun', $this->filterTahun)
            ->where('bulan', $this->filterBulan)
            ->when($targetPasarId, fn ($q) => $q->where('pasar_id', $targetPasarId))
            ->pluck('pedagang_id')
            ->flip();

        $now = now();
        $rowsToInsert = [];

        foreach ($pedagangs as $p) {
            if ($existingPedagangIds->has($p->id)) {
                continue;
            }

            $rowsToInsert[] = [
                'pedagang_id'     => $p->id,
                'pasar_id'        => $p->pasar_id,
                'tahun'           => $this->filterTahun,
                'bulan'           => $this->filterBulan,
                'nominal_tagihan' => (float) ($p->tarif_bulanan ?? 0),
                'nominal_dibayar' => 0,
                'status'          => 'belum_bayar',
                'dicatat_oleh'    => $user->id,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        if (empty($rowsToInsert)) {
            $this->dispatch('notify', type: 'success', message: 'Semua pedagang sudah memiliki tagihan pada periode ini.');
            return;
        }

        DB::transaction(function () use ($rowsToInsert) {
            foreach (array_chunk($rowsToInsert, 250) as $chunk) {
                TagihanPedagang::insertOrIgnore($chunk);
            }
        });

        TagihanCacheHelper::refreshAll();
        $count = count($rowsToInsert);
        $this->dispatch('notify', type: 'success', message: "Berhasil membuat {$count} tagihan retribusi baru!");
    }

    /**
     * Simpan pembayaran atau update nominal tagihan.
     */
    public function savePembayaran(): void
    {
        $user = auth()->user();
        abort_if(!$user->can('update'), 403, 'Tidak memiliki izin memperbarui pembayaran.');

        $this->validate([
            'tagihanId'         => 'required|exists:tagihan_pedagangs,id',
            'nominal_tagihan'   => 'required|numeric|min:0',
            'nominal_dibayar'   => 'required|numeric|min:0',
            'tanggal_bayar'     => 'nullable|date',
            'metode_pembayaran' => 'nullable|string|max:50',
            'nomor_kuitansi'    => 'nullable|string|max:60',
            'keterangan'        => 'nullable|string|max:1000',
        ]);

        $tagihan = TagihanPedagang::findOrFail($this->tagihanId);
        if (!$user->hasRole('admin') && $user->pasar_id) {
            abort_if($user->pasar_id !== $tagihan->pasar_id, 403, 'Hanya dapat mengelola tagihan di pasar Anda.');
        }

        $tagihanNominal = (float) $this->nominal_tagihan;
        $dibayarNominal = (float) $this->nominal_dibayar;

        $status = 'belum_bayar';
        if ($dibayarNominal >= $tagihanNominal && $tagihanNominal > 0) {
            $status = 'lunas';
        } elseif ($dibayarNominal > 0) {
            $status = 'sebagian';
        }

        $kuitansi = trim($this->nomor_kuitansi);
        if ($dibayarNominal > 0 && $kuitansi === '') {
            $kuitansi = sprintf('KWT/%04d%02d/%04d', $tagihan->tahun, $tagihan->bulan, $tagihan->id);
        }

        $tagihan->update([
            'nominal_tagihan'   => $tagihanNominal,
            'nominal_dibayar'   => $dibayarNominal,
            'status'            => $status,
            'tanggal_bayar'     => $dibayarNominal > 0 ? ($this->tanggal_bayar ?: date('Y-m-d')) : null,
            'metode_pembayaran' => $dibayarNominal > 0 ? ($this->metode_pembayaran ?: 'Tunai') : null,
            'nomor_kuitansi'    => $dibayarNominal > 0 ? $kuitansi : null,
            'keterangan'        => $this->keterangan ?: null,
            'dicatat_oleh'      => $user->id,
        ]);

        TagihanCacheHelper::refreshAll();
        $this->dispatch('pembayaran-saved');
        $this->dispatch('notify', type: 'success', message: 'Status pembayaran retribusi berhasil diperbarui!');
    }

    /**
     * Aksi cepat 1-klik untuk melunasi tagihan pedagang.
     */
    public function tandaiLunas(int $id): void
    {
        $user = auth()->user();
        abort_if(!$user->can('update'), 403, 'Tidak memiliki izin memperbarui pembayaran.');

        $tagihan = TagihanPedagang::findOrFail($id);
        if (!$user->hasRole('admin') && $user->pasar_id) {
            abort_if($user->pasar_id !== $tagihan->pasar_id, 403, 'Hanya dapat mengelola tagihan di pasar Anda.');
        }

        $tagihan->update([
            'nominal_dibayar'   => $tagihan->nominal_tagihan,
            'status'            => 'lunas',
            'tanggal_bayar'     => date('Y-m-d'),
            'metode_pembayaran' => $tagihan->metode_pembayaran ?: 'Tunai',
            'nomor_kuitansi'    => $tagihan->nomor_kuitansi ?: sprintf('KWT/%04d%02d/%04d', $tagihan->tahun, $tagihan->bulan, $tagihan->id),
            'dicatat_oleh'      => $user->id,
        ]);

        TagihanCacheHelper::refreshAll();
        $this->dispatch('notify', type: 'success', message: 'Tagihan ditandai LUNAS!');
    }

    public function deleteTagihan(): void
    {
        $user = auth()->user();
        abort_if(!$user->can('delete'), 403, 'Tidak memiliki izin menghapus tagihan.');

        if ($this->deleteId) {
            $tagihan = TagihanPedagang::findOrFail($this->deleteId);
            if (!$user->hasRole('admin') && $user->pasar_id) {
                abort_if($user->pasar_id !== $tagihan->pasar_id, 403, 'Hanya dapat menghapus tagihan di pasar Anda.');
            }
            $tagihan->delete();
            TagihanCacheHelper::refreshAll();

            $this->dispatch('tagihan-deleted');
            $this->dispatch('notify', type: 'success', message: 'Data tagihan berhasil dihapus!');
        }

        $this->deleteId = null;
    }

    public function render()
    {
        $user = auth()->user();
        $targetPasarId = (!$user->hasRole('admin') && $user->pasar_id)
            ? $user->pasar_id
            : $this->selectedPasarId;

        $summary = TagihanCacheHelper::getPeriodeSummary($this->filterTahun, $this->filterBulan, $targetPasarId);

        $query = TagihanPedagang::with(['pedagang:id,nama,nik,nama_tempat,jenis_sarana,jenis_usaha', 'pasar:id,nama_pasar'])
            ->where('tahun', $this->filterTahun)
            ->where('bulan', $this->filterBulan)
            ->when($targetPasarId, fn ($q) => $q->where('pasar_id', $targetPasarId))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->search, function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('nomor_kuitansi', 'like', $term)
                        ->orWhereHas('pedagang', function ($p) use ($term) {
                            $p->where('nama', 'like', $term)
                                ->orWhere('nik', 'like', $term)
                                ->orWhere('nama_tempat', 'like', $term);
                        });
                });
            })
            ->orderByRaw("CASE status WHEN 'belum_bayar' THEN 1 WHEN 'sebagian' THEN 2 ELSE 3 END")
            ->latest('id');

        $totalFiltered = (clone $query)->count();

        if ($this->perPage === 'all') {
            $tagihans = $query->get();
            $hasMorePages = false;
        } else {
            $limit = max(10, (int) $this->perPage);
            $tagihans = $query->take($limit)->get();
            $hasMorePages = $totalFiltered > $limit;
        }

        $tahunList = range((int) date('Y') + 1, max(2024, (int) date('Y') - 3));

        return view('livewire.dashboard.tagihan-pedagang-index', [
            'tagihans'      => $tagihans,
            'totalFiltered' => $totalFiltered,
            'hasMorePages'  => $hasMorePages,
            'summary'       => $summary,
            'pasars'        => PasarsCacheHelper::getAllPasar(),
            'tahunList'     => $tahunList,
        ])->layout('layouts.dashboard.main');
    }
}

