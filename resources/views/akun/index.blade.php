@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna')
@section('subtitle', 'Manajemen akun SuperAdmin, Admin, dan Anggota')

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
    .btn-mini { padding: 2px 10px; font-size: 13px; }
    .badge-admin { background: var(--ungu); color: #fff; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger py-2">{{ $errors->first() }}</div> @endif

@if ($tanpaEmail > 0)
    <div class="alert alert-warning py-2">
        <i class="bi bi-envelope-exclamation"></i>
        <strong>{{ $tanpaEmail }} akun aktif belum punya email</strong>, jadi masuk tanpa kode verifikasi.
        <a href="{{ route('admin.akun.index', ['email' => 'kosong']) }}">Tampilkan akunnya</a>.
        Email diisi lewat Edit Data anggota, atau tombol Atur Email untuk SuperAdmin.
    </div>
@endif

{{-- ===== 3 kartu jumlah ===== --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--ungu-tua)">
            <i class="bi bi-shield-lock-fill ikon"></i>
            <div class="label">SuperAdmin</div>
            <div class="angka">{{ $jumlah['superadmin'] }}</div>
            <div class="ket">Akun utama (dilindungi)</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-person-gear ikon"></i>
            <div class="label">Admin</div>
            <div class="angka">{{ $jumlah['admin'] }}</div>
            <div class="ket">Pengurus yang dipercaya</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-people-fill ikon"></i>
            <div class="label">Anggota</div>
            <div class="angka">{{ $jumlah['anggota'] }}</div>
            <div class="ket">Termasuk yang berstatus Admin</div>
        </div>
    </div>
</div>

{{-- ===== Pencarian dan filter ===== --}}
<form method="GET" class="row g-2 mb-3">
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama / username...">
    </div>
    <div class="col-6 col-md-auto">
        <select name="role" class="form-select">
            <option value="">Semua Role</option>
            <option value="superadmin" @selected(request('role') === 'superadmin')>SuperAdmin</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="anggota" @selected(request('role') === 'anggota')>Anggota biasa</option>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <select name="status" class="form-select">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Tidak Aktif</option>
        </select>
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark"><i class="bi bi-search"></i> Terapkan</button>
        @if (request('cari') || request('role') || request('status') || request('email'))
            <a href="{{ route('admin.akun.index') }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>

{{-- ===== Tabel akun ===== --}}
<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Daftar Akun</span></div>

    <div class="table-responsive">
        <table class="table tabel-dash table-hover">
            <thead>
                <tr><th>No</th><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($akun as $i => $a)
                    <tr>
                        <td>{{ $akun->firstItem() + $i }}</td>
                        <td>
                            {{ $a->nama_lengkap }}
                            <div class="text-muted small">{{ $a->jabatan }}</div>
                        </td>
                        <td>{{ $a->username }}</td>
                        <td class="small">{!! $a->email ? e($a->email) : '<span class="text-muted">belum diisi</span>' !!}</td>
                        <td>
                            @if ($a->role === 'superadmin')
                                <span class="badge text-bg-dark">SuperAdmin</span>
                            @elseif ($a->is_admin)
                                <span class="badge badge-admin">Admin</span>
                            @else
                                <span class="badge text-bg-light border">Anggota</span>
                            @endif
                        </td>
                        <td>
                            <span class="pill {{ $a->status === 'aktif' ? 'pill-lunas' : 'pill-abu' }}">
                                {{ $a->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                            </span>
                        </td>
                        <td class="text-nowrap">
                            @if ($a->role === 'superadmin')
                                <span class="text-muted small"><i class="bi bi-lock-fill"></i> Akun dilindungi</span>
                                <button type="button" class="btn btn-outline-dark btn-mini ms-1"
                                        data-bs-toggle="modal" data-bs-target="#modalEmail"
                                        data-url="{{ route('admin.akun.email', $a) }}"
                                        data-nama="{{ $a->nama_lengkap }}"
                                        data-email="{{ $a->email }}">Atur Email</button>
                            @else
                                <a href="{{ route('admin.anggota.show', $a) }}" class="btn btn-outline-dark btn-mini">Detail</a>

                                @if ($a->status === 'aktif')
                                    @if ($a->is_admin)
                                        <button type="button" class="btn btn-outline-danger btn-mini"
                                                data-bs-toggle="modal" data-bs-target="#modalAdmin"
                                                data-url="{{ route('admin.akun.copot', $a) }}"
                                                data-nama="{{ $a->nama_lengkap }}"
                                                data-judul="Copot Status Admin"
                                                data-teks="akan kembali menjadi anggota biasa dan tidak bisa lagi membuka halaman Admin."
                                                data-tombol="Copot Admin">Copot Admin</button>
                                    @else
                                        <button type="button" class="btn btn-outline-success btn-mini"
                                                data-bs-toggle="modal" data-bs-target="#modalAdmin"
                                                data-url="{{ route('admin.akun.jadikan', $a) }}"
                                                data-nama="{{ $a->nama_lengkap }}"
                                                data-judul="Jadikan Admin"
                                                data-teks="akan mendapat akses halaman Admin, dan tetap bisa memakai menu Anggota."
                                                data-tombol="Jadikan Admin">Jadikan Admin</button>
                                    @endif
                                @else
                                    <span class="text-muted small">Akun nonaktif</span>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada akun yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center p-3 gap-2">
        <small class="text-muted">
            Menampilkan {{ $akun->firstItem() ?? 0 }}–{{ $akun->lastItem() ?? 0 }} dari {{ $akun->total() }} akun
        </small>
        {{ $akun->links('pagination::bootstrap-5') }}
    </div>
</div>

{{-- ===== Jendela konfirmasi ===== --}}
<div class="modal fade" id="modalAdmin" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formAdmin" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="judulAdmin"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Akun <strong id="namaAdmin"></strong> <span id="teksAdmin"></span></p>
                <label class="form-label fw-bold small">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea name="catatan" id="catatanAdmin" class="form-control" rows="3" maxlength="255"
                          placeholder="Contoh: pengurus periode 2026–2028"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-ungu" id="tombolAdmin">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Jendela atur email SuperAdmin ===== --}}
<div class="modal fade" id="modalEmail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formEmail" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Atur Email SuperAdmin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Kode verifikasi login untuk <strong id="namaEmail"></strong> akan dikirim ke email ini.</p>
                <label class="form-label fw-bold small">Email</label>
                <input type="email" name="email" id="isianEmail" class="form-control" placeholder="nama@gmail.com" required>
                <div class="form-text">Pastikan email ini benar-benar bisa dibuka oleh orangnya. Setelah email diisi, SuperAdmin ini wajib memasukkan kode setiap kali masuk dari perangkat baru.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-ungu">Simpan Email</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('modalEmail').addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        document.getElementById('formEmail').action = t.dataset.url;
        document.getElementById('namaEmail').textContent = t.dataset.nama;
        document.getElementById('isianEmail').value = t.dataset.email || '';
    });

    document.getElementById('modalAdmin').addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        document.getElementById('formAdmin').action = t.dataset.url;
        document.getElementById('judulAdmin').textContent = t.dataset.judul;
        document.getElementById('namaAdmin').textContent = t.dataset.nama;
        document.getElementById('teksAdmin').textContent = t.dataset.teks;
        document.getElementById('tombolAdmin').textContent = t.dataset.tombol;
        document.getElementById('catatanAdmin').value = '';
    });
</script>
@endsection