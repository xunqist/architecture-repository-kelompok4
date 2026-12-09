<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Anggota extends BaseModel
{
    protected $table = 'anggota';
    protected $primaryKey = 'id_anggota';
    protected $fillable = ['id_user', 'kode_anggota', 'nis', 'nama', 'jenis_kelamin', 'alamat', 'foto_kartu'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id');
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(Keanggotaan::class, 'id_anggota', 'id_anggota');
    }

    /** Keanggotaan pada tahun ajaran aktif. */
    public function keanggotaanAktif(): HasOne
    {
        return $this->hasOne(Keanggotaan::class, 'id_anggota', 'id_anggota')
            ->whereHas('tahunAjaran', fn ($q) => $q->where('aktif', true));
    }

    /** Semua baris detail peminjaman milik anggota ini (lintas tahun ajaran). */
    public function queryDetailPeminjaman(): \Illuminate\Database\Eloquent\Builder
    {
        return DetailPeminjaman::query()->whereHas(
            'peminjaman.keanggotaan',
            fn ($q) => $q->where('id_anggota', $this->id_anggota)
        );
    }

    /** Semua denda milik anggota ini. */
    public function queryDenda(): \Illuminate\Database\Eloquent\Builder
    {
        return Denda::query()->whereHas(
            'pengembalian.detail.peminjaman.keanggotaan',
            fn ($q) => $q->where('id_anggota', $this->id_anggota)
        );
    }

    public function fotoUrl(): ?string
    {
        return $this->foto_kartu ? route('anggota.foto', $this) : null;
    }

    public function inisial(): string
    {
        return mb_strtoupper(mb_substr($this->nama, 0, 1));
    }

    public static function kodeBerikutnya(): string
    {
        $angka = (int) static::max('id_anggota') + 1;
        do {
            $kode = sprintf('AGT-%04d', $angka++);
        } while (static::where('kode_anggota', $kode)->exists());

        return $kode;
    }
}
