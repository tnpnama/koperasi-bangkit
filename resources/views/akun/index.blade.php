@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna')
@section('subtitle', 'Hak akses dan kepengurusan: SuperAdmin, Admin, dan Anggota')

@section('content')
<style>
    .pill-abu { background: #e5e5ea; color: #666; }
    .btn-mini { padding: 2px 10px; font-size: 13px; }
    .badge-admin { background: var(--ungu); color: #fff; }
</style>

@php
    $saya = auth()->user();
    $pengurus = config('koperasi.jabatan_pengurus');
    $tunggal = config('koperasi.jabatan_tunggal');
    $adaFilter = request('cari') || request('role') || request('status') || request('email') || request('urut');
@endphp

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif
@if ($errors->any()) <div class="alert alert-danger py-2">{{ $errors->first() }}</div> @endif

@if ($tanpaEmail > 0)
    <div class="alert alert-warning py-2">
        <i class="bi bi-envelope-exclamation"></i>
        <strong>{{ $tanpaEmail }} akun aktif belum punya email</strong>, jadi masuk tanpa kode verifikasi.
        <a href="{{ route('admin.akun.index', ['email' => 'kosong']) }}">Tampilkan akunnya</a>.
        Email anggota diisi lewat Edit Data. Email SuperAdmin diisi lewat pengajuan perubahan data di Profil, atau saat Serah Terima.
    </div>
@endif

{{-- ===== 3 kartu jumlah ===== --}}
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--ungu-tua)">
            <i class="bi bi-shield-lock-fill ikon"></i>
            <div class="label">SuperAdmin</div>
            <div class="angka">{{ $jumlah['superadmin'] }}</div>
            <div class="ket">Akun utama (tidak bisa dinonaktifkan)</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--ungu)">
            <i class="bi bi-person-gear ikon"></i>
            <div class="label">Admin</div>
            <div class="angka">{{ $jumlah['admin'] }}</div>
            <div class="ket">Pengurus aktif</div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="kartu-stat" style="--c: var(--nila)">
            <i class="bi bi-people-fill ikon"></i>
            <div class="label">Anggota</div>
            <div class="angka">{{ $jumlah['anggota'] }}</div>
            <div class="ket">Aktif, termasuk yang berstatus Admin</div>
        </div>
    </div>
</div>

{{-- ===== Pencarian, filter, urutan ===== --}}
<form method="GET" class="row g-2 mb-3">
    @if (request('email')) <input type="hidden" name="email" value="{{ request('email') }}"> @endif
    @if (request('urut'))
        <input type="hidden" name="urut" value="{{ request('urut') }}">
        <input type="hidden" name="arah" value="{{ request('arah') }}">
    @endif
    <div class="col-12 col-md">
        <input type="text" name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Cari nama / username...">
    </div>
    <div class="col-6 col-md-auto">
        <select name="role" class="form-select" aria-label="Filter peran">
            <option value="">Semua Role</option>
            <option value="superadmin" @selected(request('role') === 'superadmin')>SuperAdmin</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="anggota" @selected(request('role') === 'anggota')>Anggota biasa</option>
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <select name="status" class="form-select" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
        </select>
    </div>
    <div class="col-12 col-md-auto d-flex gap-2">
        <button type="submit" class="btn btn-outline-dark"><i class="bi bi-search"></i> Terapkan</button>
        @if ($adaFilter)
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
                <tr>
                    <th>No</th>
                    <x-kolom-urut kolom="nama" :urut="$urut" :arah="$arah">Nama</x-kolom-urut>
                    <x-kolom-urut kolom="username" :urut="$urut" :arah="$arah">Username</x-kolom-urut>
                    <x-kolom-urut kolom="email" :urut="$urut" :arah="$arah">Email</x-kolom-urut>
                    <x-kolom-urut kolom="role" :urut="$urut" :arah="$arah">Role</x-kolom-urut>
                    <x-kolom-urut kolom="status" :urut="$urut" :arah="$arah">Status</x-kolom-urut>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($akun as $i => $a)
                    @php $sendiri = (int) $a->id === (int) $saya->id; @endphp
                    <tr>
                        <td>{{ $akun->firstItem() + $i }}</td>
                        <td>
                            {{ $a->nama_lengkap }}
                            @if ($sendiri) <span class="text-muted small">(Anda)</span> @endif
                            <div class="text-muted small">
                                {{ $a->jabatanTampil() }}
                                @if ($a->is_admin && $a->jabatan === 'Anggota')
                                    <span class="text-danger">· belum punya jabatan pengurus</span>
                                @endif
                            </div>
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
                                @if ($sendiri)
                                    <span class="text-muted small"><i class="bi bi-lock-fill"></i> Akun Anda, diubah lewat Profil</span>
                                @else
                                    <button type="button" class="btn btn-outline-dark btn-mini"
                                            data-bs-toggle="modal" data-bs-target="#modalSerah"
                                            data-url="{{ route('admin.akun.serah-terima', $a) }}"
                                            data-nama="{{ $a->nama_lengkap }}"
                                            data-username="{{ $a->username }}">Serah Terima</button>
                                    <form method="POST" action="{{ route('admin.akun.reset', $a) }}" class="d-inline"
                                          onsubmit="return confirm('Reset password akun ini menjadi sama dengan No. HP? Pemegang akun wajib menggantinya saat masuk.')">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-warning btn-mini">Reset Password</button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('admin.anggota.show', $a) }}" class="btn btn-outline-dark btn-mini">Detail</a>

                                @if ($a->status !== 'aktif')
                                    <span class="text-muted small">Akun nonaktif</span>
                                @elseif ($a->is_admin)
                                    <div class="dropdown d-inline">
                                        <button type="button" class="btn btn-outline-dark btn-mini dropdown-toggle aksi-menu"
                                                data-bs-toggle="dropdown" aria-expanded="false">Aksi</button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalAdmin"
                                                        data-mode="ubah" data-id="{{ $a->id }}"
                                                        data-url="{{ route('admin.akun.jabatan', $a) }}"
                                                        data-nama="{{ $a->nama_lengkap }}"
                                                        data-jabatan="{{ $a->jabatan }}"><i class="bi bi-award me-2"></i>Ubah Jabatan</button>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('admin.akun.reset', $a) }}"
                                                      onsubmit="return confirm('Reset password akun ini menjadi sama dengan No. HP? Wajib diganti saat masuk.')">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item"><i class="bi bi-key me-2"></i>Reset Password</button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modalAdmin"
                                                        data-mode="copot" data-id="{{ $a->id }}"
                                                        data-url="{{ route('admin.akun.copot', $a) }}"
                                                        data-nama="{{ $a->nama_lengkap }}"><i class="bi bi-person-dash me-2"></i>Copot Admin</button>
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                    <button type="button" class="btn btn-outline-success btn-mini"
                                            data-bs-toggle="modal" data-bs-target="#modalAdmin"
                                            data-mode="jadikan" data-id="{{ $a->id }}"
                                            data-url="{{ route('admin.akun.jadikan', $a) }}"
                                            data-nama="{{ $a->nama_lengkap }}"
                                            data-jabatan="">Jadikan Admin</button>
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

{{-- ===== Jendela: jadikan Admin, ubah jabatan, copot Admin ===== --}}
<div class="modal fade" id="modalAdmin" tabindex="-1" aria-labelledby="judulAdmin" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formAdmin" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="judulAdmin"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Akun <strong id="namaAdmin"></strong> <span id="teksAdmin"></span></p>

                <div class="mb-3" id="blokJabatan">
                    <label class="form-label fw-bold small" for="pilihJabatan">Jabatan pengurus</label>
                    <select name="jabatan" id="pilihJabatan" class="form-select">
                        <option value="">Pilih jabatan...</option>
                        @foreach ($pengurus as $j)
                            <option value="{{ $j }}">{{ $j }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Ketua, Sekretaris, Bendahara 1, dan Bendahara 2 hanya boleh dipegang satu Admin.</div>
                </div>

                <label class="form-label fw-bold small" for="catatanAdmin">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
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

{{-- ===== Jendela: Serah Terima SuperAdmin ===== --}}
<div class="modal fade" id="modalSerah" tabindex="-1" aria-labelledby="judulSerah" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formSerah" class="modal-content" autocomplete="off">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="judulSerah">Serah Terima Akun SuperAdmin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2 small">
                    Akun <strong id="namaSerah"></strong> (username <strong id="userSerah"></strong>) akan diserahkan ke pemegang baru.
                    Data lama tersimpan di riwayat. Pemegang lama langsung keluar dari semua perangkat, dan password kembali ke No. HP pemegang baru
                    (wajib diganti saat masuk).
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small" for="s_nama">Nama pemegang baru</label>
                    <input type="text" id="s_nama" name="nama_lengkap" class="form-control" maxlength="255" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold small" for="s_nip">NIP <span class="text-muted fw-normal">(boleh kosong)</span></label>
                        <input type="text" id="s_nip" name="nip" class="form-control" maxlength="30">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold small" for="s_hp">No. HP (WA)</label>
                        <input type="text" id="s_hp" name="no_hp" class="form-control" inputmode="numeric" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small" for="s_email">Email @if (config('koperasi.email_wajib')) <span class="text-danger">*</span> @endif</label>
                    <input type="email" id="s_email" name="email" class="form-control" maxlength="255" @required(config('koperasi.email_wajib')) placeholder="nama@gmail.com">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold small" for="s_catatan">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                    <input type="text" id="s_catatan" name="catatan" class="form-control" maxlength="255" placeholder="Contoh: pergantian pengurus periode 2027">
                </div>
                <hr>
                <div class="mb-1">
                    <label class="form-label fw-bold small" for="s_pw">Password Anda (konfirmasi)</label>
                    <input type="password" id="s_pw" name="password_konfirmasi" class="form-control" required autocomplete="current-password">
                    <div class="form-text">Masukkan password akun yang sedang Anda pakai, sebagai tanda Anda yang melakukan serah terima.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="tb tb-ungu">Serahkan Akun</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Menu "Aksi" memakai posisi tetap supaya tidak terpotong oleh tabel
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.aksi-menu').forEach(function (el) {
            new bootstrap.Dropdown(el, { popperConfig: { strategy: 'fixed' } });
        });
    });

    // Jabatan tunggal yang sudah dipegang Admin aktif: [jabatan => id pemegang]
    var jabatanTerpakai = @json($jabatanTerpakai);
    var namaPemegang = @json($namaPemegang);

    var teksMode = {
        jadikan: { judul: 'Jadikan Admin', teks: 'akan mendapat akses halaman Admin dengan jabatan di bawah, dan tetap bisa memakai menu Anggota.', tombol: 'Jadikan Admin' },
        ubah:    { judul: 'Ubah Jabatan', teks: 'akan berganti jabatan pengurus.', tombol: 'Simpan Jabatan' },
        copot:   { judul: 'Copot Status Admin', teks: 'akan kembali menjadi anggota biasa dan jabatan pengurusnya dilepas.', tombol: 'Copot Admin' }
    };

    document.getElementById('modalAdmin').addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        var mode = t.dataset.mode;
        var pilih = document.getElementById('pilihJabatan');

        document.getElementById('formAdmin').action = t.dataset.url;
        document.getElementById('judulAdmin').textContent = teksMode[mode].judul;
        document.getElementById('namaAdmin').textContent = t.dataset.nama;
        document.getElementById('teksAdmin').textContent = teksMode[mode].teks;
        document.getElementById('tombolAdmin').textContent = teksMode[mode].tombol;
        document.getElementById('catatanAdmin').value = '';

        // Pilihan jabatan hanya untuk jadikan Admin dan ubah jabatan
        var butuhJabatan = mode !== 'copot';
        document.getElementById('blokJabatan').style.display = butuhJabatan ? '' : 'none';
        pilih.disabled = ! butuhJabatan;
        pilih.required = butuhJabatan;

        // Jabatan tunggal yang sudah dipegang Admin lain tidak bisa dipilih
        Array.prototype.forEach.call(pilih.options, function (opt) {
            if (! opt.value) { return; }
            var pemegang = jabatanTerpakai[opt.value];
            var dipakaiLain = pemegang && String(pemegang) !== String(t.dataset.id);
            opt.disabled = !! dipakaiLain;
            opt.textContent = opt.value + (dipakaiLain ? ' (dipegang ' + namaPemegang[opt.value] + ')' : '');
        });
        pilih.value = t.dataset.jabatan || '';
    });

    document.getElementById('modalSerah').addEventListener('show.bs.modal', function (e) {
        var t = e.relatedTarget;
        document.getElementById('formSerah').action = t.dataset.url;
        document.getElementById('namaSerah').textContent = t.dataset.nama;
        document.getElementById('userSerah').textContent = t.dataset.username;
        document.getElementById('formSerah').reset();
    });
</script>
@endsection
