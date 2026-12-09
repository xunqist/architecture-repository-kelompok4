<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\AturanSirkulasiController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DendaController;
use App\Http\Controllers\EksemplarController;
use App\Http\Controllers\JenisKoleksiController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengarangController;
use App\Http\Controllers\PengembalianController;
use App\Http\Controllers\PenerbitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FotoAnggotaController;

/* Tamu */
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->name('register.store');
});

/* Semua pengguna yang sudah login dan akunnya aktif */
Route::middleware(['auth', 'peran'])->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/informasi-buku', [KatalogController::class, 'index'])->name('katalog.index');
    Route::get('/informasi-buku/{buku}', [KatalogController::class, 'show'])->name('katalog.show');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profil.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

    Route::get('/anggota/{anggota}/foto', [FotoAnggotaController::class, 'show'])->name('anggota.foto');

    /* Siswa: riwayat milik sendiri */
    Route::middleware('peran:SISWA')->get('/riwayat-saya', [RiwayatController::class, 'index'])->name('riwayat.index');

    /* Admin dan Kepala Perpustakaan: laporan */
    Route::middleware('peran:ADMIN,KEPALA')->group(function () {
        Route::resource('aturan-sirkulasi', AturanSirkulasiController::class)->except('show');

        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');

        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/', [LaporanController::class, 'index'])->name('index');
            Route::get('/{jenis}', [LaporanController::class, 'show'])
                ->whereIn('jenis', array_keys(LaporanController::JENIS))
                ->name('show');
        });
});

    /* Admin: akses penuh */
    Route::middleware('peran:ADMIN')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::resource('anggota', AnggotaController::class)->parameters(['anggota' => 'anggota']);

        Route::resource('buku', BukuController::class)->parameters(['buku' => 'buku']);
        Route::resource('eksemplar', EksemplarController::class)->except('show')->parameters(['eksemplar' => 'eksemplar']);

        Route::resource('kategori', KategoriController::class)->except('show');
        Route::resource('penerbit', PenerbitController::class)->except('show');
        Route::resource('pengarang', PengarangController::class)->except('show');
        Route::resource('jenis-koleksi', JenisKoleksiController::class)->except('show');
        Route::resource('tahun-ajaran', TahunAjaranController::class)->except('show');
        Route::resource('kelas', KelasController::class)->except('show')->parameters(['kelas' => 'kelas']);
        

        Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
        Route::get('/peminjaman/tambah', [PeminjamanController::class, 'create'])->name('peminjaman.create');
        Route::post('/peminjaman', [PeminjamanController::class, 'store'])->name('peminjaman.store');
        Route::get('/peminjaman/{peminjaman}', [PeminjamanController::class, 'show'])->name('peminjaman.show');

        Route::get('/pengembalian', [PengembalianController::class, 'index'])->name('pengembalian.index');
        Route::post('/pengembalian', [PengembalianController::class, 'store'])->name('pengembalian.store');

        Route::get('/denda', [DendaController::class, 'index'])->name('denda.index');
        Route::get('/denda/{denda}/ubah', [DendaController::class, 'edit'])->name('denda.edit');
        Route::put('/denda/{denda}', [DendaController::class, 'update'])->name('denda.update');

    });
});
