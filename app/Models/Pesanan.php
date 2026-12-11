<?php

namespace App\Models;

use App\Services\StokService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $guarded = [];

    protected $attributes = ['status' => 'penawaran', 'diskon' => 0, 'ppn_persen' => 0, 'uang_muka' => 0, 'dibayar' => 0];

    /** Urutan alur pesanan. 'dibatalkan' di luar alur. */
    public const STATUS = [
        'penawaran' => 'Penawaran',
        'dikonfirmasi' => 'Dikonfirmasi',
        'potong' => 'Potong kain',
        'bordir' => 'Bordir',
        'jahit' => 'Jahit',
        'selesai' => 'Selesai',
        'dikirim' => 'Dikirim/diambil',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const WARNA_STATUS = [
        'penawaran' => 'gray',
        'dikonfirmasi' => 'info',
        'potong' => 'warning',
        'bordir' => 'warning',
        'jahit' => 'warning',
        'selesai' => 'success',
        'dikirim' => 'success',
        'dibatalkan' => 'danger',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_kirim' => 'date',
            'diskon' => 'decimal:2',
            'ppn_persen' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'total_hpp' => 'decimal:2',
            'uang_muka' => 'decimal:2',
            'dibayar' => 'decimal:2',
            'stok_dipotong' => 'boolean',
            'upah_aktual' => 'decimal:2',
            'biaya_lain_aktual' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pesanan $p) {
            if (! $p->nomor) {
                $tahun = ($p->tanggal ?? now())->format('Y');
                $p->nomor = static::nomorBerikutnya('nomor', "PSN-{$tahun}-");
            }
            $p->user_id ??= auth()->id();
        });

        static::created(fn (Pesanan $p) => $p->catatStatus($p->status, 'Pesanan dibuat'));

        static::updated(function (Pesanan $p) {
            if ($p->wasChanged('status')) {
                $p->catatStatus($p->status);
                $p->sesuaikanStok();
            }
        });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PesananItem::class);
    }

    public function statusLog(): HasMany
    {
        return $this->hasMany(PesananStatusLog::class)->latest('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class);
    }

    /** Pindah status (dari tombol), catat riwayat, dan sesuaikan stok bahan. */
    public function ubahStatus(string $baru, ?string $catatan = null): void
    {
        $this->updateQuietly(['status' => $baru]);
        $this->catatStatus($baru, $catatan);
        $this->sesuaikanStok();
    }

    /** Bahan terpakai saat produksi dimulai (potong), dan kembali bila pesanan dibatalkan. */
    public function sesuaikanStok(): void
    {
        $stok = app(StokService::class);
        if (in_array($this->status, StokService::STATUS_PRODUKSI, true)) {
            $stok->potongUntukPesanan($this);
        } elseif ($this->status === 'dibatalkan') {
            $stok->kembalikanUntukPesanan($this);
        }
    }

    /**
     * Perbandingan biaya dan laba: perkiraan (dari HPP saat pesanan dibuat) dan aktual.
     * Bahan aktual = nilai bahan yang benar-benar keluar untuk pesanan ini; upah aktual diisi manual
     * (bila kosong dianggap sama dengan perkiraan); overhead memakai alokasi yang sama.
     */
    public function analisisBiaya(): array
    {
        $this->loadMissing('items');
        $pendapatan = max(0, (float) $this->subtotal - (float) $this->diskon);
        $kira = ['bahan' => 0.0, 'upah' => 0.0, 'overhead' => 0.0];
        foreach ($this->items as $i) {
            $rinci = (float) $i->bahan_per_unit + (float) $i->upah_per_unit + (float) $i->overhead_per_unit;
            if ($rinci <= 0) {
                $kira['bahan'] += (float) $i->hpp_per_unit * $i->jumlah;   // item lama tanpa rincian
            } else {
                $kira['bahan'] += (float) $i->bahan_per_unit * $i->jumlah;
                $kira['upah'] += (float) $i->upah_per_unit * $i->jumlah;
                $kira['overhead'] += (float) $i->overhead_per_unit * $i->jumlah;
            }
        }
        $kira['total'] = array_sum($kira);

        $bahanAktual = $this->stok_dipotong || $this->mutasiStok()->exists()
            ? -(float) $this->mutasiStok()->get()->sum(fn ($m) => $m->nilai)
            : null;
        $akt = [
            'bahan' => $bahanAktual ?? $kira['bahan'],
            'upah' => $this->upah_aktual !== null ? (float) $this->upah_aktual : $kira['upah'],
            'lain' => (float) $this->biaya_lain_aktual,
            'overhead' => $kira['overhead'],
        ];
        $akt['total'] = array_sum($akt);

        return [
            'pendapatan' => $pendapatan,
            'perkiraan' => $kira,
            'aktual' => $akt,
            'laba_perkiraan' => $pendapatan - $kira['total'],
            'laba_aktual' => $pendapatan - $akt['total'],
            'selisih' => ($pendapatan - $akt['total']) - ($pendapatan - $kira['total']),
            'bahan_tercatat' => $bahanAktual !== null,
            'upah_tercatat' => $this->upah_aktual !== null,
        ];
    }

    public function catatStatus(string $status, ?string $catatan = null): void
    {
        $this->statusLog()->create(['status' => $status, 'catatan' => $catatan, 'user_id' => auth()->id()]);
    }

    /** Hitung ulang subtotal, total, dan total HPP dari item. */
    public function hitungUlang(): void
    {
        $this->load('items');
        $subtotal = (float) $this->items->sum('subtotal');
        $setelahDiskon = max(0, $subtotal - (float) $this->diskon);
        $this->forceFill([
            'subtotal' => $subtotal,
            'total_hpp' => $this->items->sum(fn ($i) => (float) $i->hpp_per_unit * $i->jumlah),
            'total' => round($setelahDiskon * (1 + (float) $this->ppn_persen / 100)),
        ])->saveQuietly();
    }

    public function getSisaBayarAttribute(): float
    {
        return max(0, (float) $this->total - (float) $this->dibayar);
    }

    public function getLabaPerkiraanAttribute(): float
    {
        return max(0, (float) $this->subtotal - (float) $this->diskon) - (float) $this->total_hpp;
    }

    public function getStatusBayarAttribute(): string
    {
        if ((float) $this->total <= 0 || (float) $this->dibayar <= 0) {
            return 'Belum bayar';
        }

        return (float) $this->dibayar >= (float) $this->total ? 'Lunas' : 'Sebagian';
    }

    /** Status berikutnya dalam alur produksi, atau null bila sudah di ujung. */
    public function statusBerikutnya(): ?string
    {
        $alur = array_keys(array_diff_key(self::STATUS, ['dibatalkan' => true]));
        $i = array_search($this->status, $alur, true);

        return $i === false || $i === count($alur) - 1 ? null : $alur[$i + 1];
    }

    private static function nomorBerikutnya(string $kolom, string $awalan): string
    {
        $terakhir = static::where($kolom, 'like', $awalan.'%')->orderByDesc($kolom)->value($kolom);

        return $awalan.str_pad((string) ((int) substr((string) $terakhir, strlen($awalan)) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function buatNomorInvoice(): string
    {
        if (! $this->nomor_invoice) {
            $tahun = now()->format('Y');
            $this->forceFill(['nomor_invoice' => static::nomorBerikutnya('nomor_invoice', "INV-{$tahun}-")])->saveQuietly();
        }

        return $this->nomor_invoice;
    }
}
