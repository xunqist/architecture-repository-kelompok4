@php
    $u = auth()->user();
    $is = fn (string ...$pola) => request()->routeIs(...$pola);
@endphp
<aside class="sidebar" aria-label="Menu utama">
    <div class="profile">
        <div class="avatar">{{ $u->inisial() }}</div>
        <div class="nama">{{ $u->name }}</div>
        <div class="peran">{{ $u->peran->nama_peran }}</div>
        <a class="pill-profil" href="{{ route('profil.show') }}"><x-icon name="user" :size="14" /> Profil Saya</a>
    </div>

    <nav class="nav">
        <a href="{{ route('dashboard') }}" @class(['aktif' => $is('dashboard')])><x-icon name="home" /> Dashboard</a>
        <a href="{{ route('katalog.index') }}" @class(['aktif' => $is('katalog.*')])><x-icon name="book" /> Informasi Buku</a>

        @if ($u->isAdmin())
            @php $grupData = $is('users.*', 'anggota.*', 'buku.*', 'eksemplar.*', 'kategori.*'); @endphp
            <details @if ($grupData) open @endif>
                <summary @class(['ada-aktif' => $grupData])><x-icon name="folder" /> Data <x-icon name="chevron" class="chev" :size="16" /></summary>
                <div class="sub">
                    <a href="{{ route('users.index') }}" @class(['aktif' => $is('users.*')])>Data Admin</a>
                    <a href="{{ route('anggota.index') }}" @class(['aktif' => $is('anggota.*')])>Data Anggota</a>
                    <a href="{{ route('buku.index') }}" @class(['aktif' => $is('buku.*')])>Data Buku</a>
                    <a href="{{ route('eksemplar.index') }}" @class(['aktif' => $is('eksemplar.*')])>Data Eksemplar</a>
                    <a href="{{ route('kategori.index') }}" @class(['aktif' => $is('kategori.*')])>Data Kategori Buku</a>
                </div>
            </details>

            @php $grupTrx = $is('peminjaman.*', 'pengembalian.*', 'denda.*'); @endphp
            <details @if ($grupTrx) open @endif>
                <summary @class(['ada-aktif' => $grupTrx])><x-icon name="swap" /> Transaksi <x-icon name="chevron" class="chev" :size="16" /></summary>
                <div class="sub">
                    <a href="{{ route('peminjaman.index') }}" @class(['aktif' => $is('peminjaman.*')])>Peminjaman Buku</a>
                    <a href="{{ route('pengembalian.index') }}" @class(['aktif' => $is('pengembalian.*')])>Pengembalian Buku</a>
                    <a href="{{ route('denda.index') }}" @class(['aktif' => $is('denda.*')])>Denda</a>
                </div>
            </details>

            {{--
            @php $grupMaster = $is('penerbit.*', 'pengarang.*', 'jenis-koleksi.*', 'tahun-ajaran.*', 'kelas.*', 'aturan-sirkulasi.*'); @endphp
            <details @if ($grupMaster) open @endif>
                <summary @class(['ada-aktif' => $grupMaster])><x-icon name="layers" /> Master <x-icon name="chevron" class="chev" :size="16" /></summary>
                <div class="sub">
                    <a href="{{ route('penerbit.index') }}" @class(['aktif' => $is('penerbit.*')])>Penerbit</a>
                    <a href="{{ route('pengarang.index') }}" @class(['aktif' => $is('pengarang.*')])>Pengarang</a>
                    <a href="{{ route('jenis-koleksi.index') }}" @class(['aktif' => $is('jenis-koleksi.*')])>Jenis Koleksi</a>
                    <a href="{{ route('tahun-ajaran.index') }}" @class(['aktif' => $is('tahun-ajaran.*')])>Tahun Ajaran</a>
                    <a href="{{ route('kelas.index') }}" @class(['aktif' => $is('kelas.*')])>Kelas</a>
                    <a href="{{ route('aturan-sirkulasi.index') }}" @class(['aktif' => $is('aturan-sirkulasi.*')])>Aturan Sirkulasi</a>
                </div>
            </details>
            --}}
        @endif

        

        @if ($u->isSiswa())
            <a href="{{ route('riwayat.index') }}" @class(['aktif' => $is('riwayat.*')])><x-icon name="clock" /> Riwayat Saya</a>
        @endif

        @if ($u->adalah('ADMIN', 'KEPALA'))

            <a href="{{ route('aturan-sirkulasi.index') }}"
                @class(['aktif' => $is('aturan-sirkulasi.*')])>
                <x-icon name="settings" /> Aturan Sirkulasi
            </a>
            <a href="{{ route('laporan.index') }}" @class(['aktif' => $is('laporan.*')])><x-icon name="file" /> Laporan</a>
        {{--    <a href="{{ route('audit.index') }}" @class(['aktif' => $is('audit.*')])><x-icon name="list" /> Audit Log</a> --}}
        @endif

        <div class="pemisah"></div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-btn"><x-icon name="logout" /> Logout</button>
        </form>
    </nav>
</aside>
