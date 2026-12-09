<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\AuditLog;
use App\Models\Keanggotaan;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $anggota = Anggota::with(['user', 'keanggotaanAktif.kelas', 'keanggotaanAktif.tahunAjaran'])
            ->when($request->query('q'), fn ($q, $k) => $q->where(
                fn ($w) => $w->where('nama', 'like', "%{$k}%")->orWhere('nis', 'like', "%{$k}%")->orWhere('kode_anggota', 'like', "%{$k}%")
            ))
            ->when($request->query('kelas'), fn ($q, $id) => $q->whereHas('keanggotaan', fn ($w) => $w->where('id_kelas', $id)))
            ->orderBy('nama')
            ->paginate(15)->withQueryString();

        return view('anggota.index', [
            'anggota' => $anggota,
            'kelas' => $this->kelasAktif(),
        ]);
    }

    public function create()
    {
        return view('anggota.form', [
            'anggota' => new Anggota(['jenis_kelamin' => 'Laki-laki']),
            'keanggotaan' => new Keanggotaan(['status' => 'Aktif']),
            'kelasGrup' => $this->kelasGrup(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan(null, null));

        DB::transaction(function () use ($request, $data) {
            $kelas = Kelas::with('tahunAjaran')->findOrFail($data['id_kelas']);

            $anggota = Anggota::create([
                'kode_anggota' => $data['kode_anggota'] ?: Anggota::kodeBerikutnya(),
                'nis' => $data['nis'],
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'alamat' => $data['alamat'] ?? null,
                'foto_kartu' => $request->hasFile('foto_kartu') ? $request->file('foto_kartu')->store('foto-anggota', 'local') : null,
            ]);

            Keanggotaan::create([
                'id_anggota' => $anggota->id_anggota,
                'id_tahun_ajaran' => $kelas->id_tahun_ajaran,
                'id_kelas' => $kelas->id_kelas,
                'nomor_kartu' => $data['nomor_kartu'] ?: Keanggotaan::nomorKartuBerikutnya($kelas->tahunAjaran->kode_tahun_ajaran),
                'status' => $data['status'],
            ]);

            AuditLog::catat('tambah', 'anggota', $anggota->id_anggota, 'Menambah anggota '.$anggota->nama);
        });

        return redirect()->route('anggota.index')->with('sukses', 'Anggota berhasil ditambahkan.');
    }

    public function show(Anggota $anggota)
    {
        $anggota->load(['user', 'keanggotaan.kelas', 'keanggotaan.tahunAjaran']);

        return view('anggota.show', [
            'anggota' => $anggota,
            'keanggotaan' => $anggota->keanggotaanAktif()->with(['kelas', 'tahunAjaran'])->first()
                ?? $anggota->keanggotaan->sortByDesc('id_keanggotaan')->first(),
            'aktif' => $anggota->queryDetailPeminjaman()->aktif()->with(['eksemplar.buku', 'aturan'])->get(),
            'dendaBelum' => (int) $anggota->queryDenda()->where('status_bayar', 'Belum Dibayar')->sum('jumlah_denda'),
        ]);
    }

    public function edit(Anggota $anggota)
    {
        $keanggotaan = $anggota->keanggotaanAktif()->first()
            ?? $anggota->keanggotaan()->orderByDesc('id_keanggotaan')->first()
            ?? new Keanggotaan(['status' => 'Aktif']);

        return view('anggota.form', [
            'anggota' => $anggota,
            'keanggotaan' => $keanggotaan,
            'kelasGrup' => $this->kelasGrup(),
        ]);
    }

    public function update(Request $request, Anggota $anggota)
    {
        $kelasDipilih = Kelas::find($request->input('id_kelas'));
        $existing = $kelasDipilih
            ? Keanggotaan::where('id_anggota', $anggota->id_anggota)->where('id_tahun_ajaran', $kelasDipilih->id_tahun_ajaran)->first()
            : null;

        $data = $request->validate($this->aturan($anggota, $existing));

        DB::transaction(function () use ($request, $data, $anggota, $existing) {
            $kelas = Kelas::with('tahunAjaran')->findOrFail($data['id_kelas']);

            $ubah = [
                'nis' => $data['nis'],
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'alamat' => $data['alamat'] ?? null,
            ];
            if ($data['kode_anggota']) {
                $ubah['kode_anggota'] = $data['kode_anggota'];
            }
            if ($request->hasFile('foto_kartu')) {
                if ($anggota->foto_kartu) {
                    Storage::disk('local')->delete($anggota->foto_kartu);
                }
                $ubah['foto_kartu'] = $request->file('foto_kartu')->store('foto-anggota', 'local');
            }
            $anggota->update($ubah);

            Keanggotaan::updateOrCreate(
                ['id_anggota' => $anggota->id_anggota, 'id_tahun_ajaran' => $kelas->id_tahun_ajaran],
                [
                    'id_kelas' => $kelas->id_kelas,
                    'nomor_kartu' => $data['nomor_kartu'] ?: ($existing?->nomor_kartu ?? Keanggotaan::nomorKartuBerikutnya($kelas->tahunAjaran->kode_tahun_ajaran)),
                    'status' => $data['status'],
                ]
            );

            AuditLog::catat('ubah', 'anggota', $anggota->id_anggota, 'Mengubah anggota '.$anggota->nama);
        });

        return redirect()->route('anggota.index')->with('sukses', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota)
    {
        try {
            DB::transaction(function () use ($anggota) {
                $user = $anggota->user;
                $foto = $anggota->foto_kartu;
                $anggota->delete();
                $user?->delete();
                if ($foto) {
                    Storage::disk('local')->delete($foto);
                }
            });
        } catch (QueryException) {
            return back()->with('galat', 'Anggota ini punya riwayat peminjaman, jadi tidak bisa dihapus. Ubah status keanggotaannya menjadi Nonaktif.');
        }

        AuditLog::catat('hapus', 'anggota', $anggota->id_anggota, 'Menghapus anggota '.$anggota->nama);

        return redirect()->route('anggota.index')->with('sukses', 'Anggota berhasil dihapus.');
    }

    private function aturan(?Anggota $anggota, ?Keanggotaan $keanggotaan): array
    {
        return [
            'kode_anggota' => ['nullable', 'string', 'max:20', Rule::unique('anggota', 'kode_anggota')->ignore($anggota?->id_anggota, 'id_anggota')],
            'nis' => ['required', 'string', 'max:20', Rule::unique('anggota', 'nis')->ignore($anggota?->id_anggota, 'id_anggota')],
            'nama' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'alamat' => ['nullable', 'string', 'max:500'],
            'foto_kartu' => ['nullable', 'image', 'max:2048'],
            'id_kelas' => ['required', 'exists:kelas,id_kelas'],
            'nomor_kartu' => ['nullable', 'string', 'max:30', Rule::unique('keanggotaan', 'nomor_kartu')->ignore($keanggotaan?->id_keanggotaan, 'id_keanggotaan')],
            'status' => ['required', Rule::in(['Aktif', 'Nonaktif', 'Lulus'])],
        ];
    }

    /** Kelas pada tahun ajaran aktif (untuk filter). */
    private function kelasAktif()
    {
        $ta = TahunAjaran::aktif();

        return Kelas::when($ta, fn ($q) => $q->where('id_tahun_ajaran', $ta->id_tahun_ajaran))->orderBy('tingkat')->orderBy('jurusan')->orderBy('nomor_rombel')->get();
    }

    /** Kelas dikelompokkan per tahun ajaran; tahun aktif tampil paling atas. */
    private function kelasGrup()
    {
        return Kelas::with('tahunAjaran')->get()
            ->sortBy([['tahunAjaran.aktif', 'desc'], ['tahunAjaran.kode_tahun_ajaran', 'desc'], ['nama_kelas', 'asc']])
            ->groupBy(fn ($k) => $k->tahunAjaran->kode_tahun_ajaran.($k->tahunAjaran->aktif ? ' (aktif)' : ''));
    }
}
