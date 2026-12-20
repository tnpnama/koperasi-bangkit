@extends('layouts.app')

@section('title', 'Profil')
@section('subtitle', 'Identitas, keamanan, dan riwayat akun Anda')

@section('content')
@php
    $jabatan = $u->jabatanTampil();
    $hakAkses = $u->isSuperadmin() ? 'SuperAdmin (akun utama sistem)' : ($u->is_admin ? 'Admin (pengurus)' : 'Anggota');
    $aktif = $u->status === 'aktif';

    $baris = [
        ['Nama Lengkap', $u->nama_lengkap],
        ['Username', $u->username],
        ['NIP', $u->nip ?: '-'],
        ['No. HP (WA)', $u->no_hp],
        ['Email', $u->email ?: 'Belum diisi'],
        ['Jabatan', $jabatan],
        ['Hak Akses', $hakAkses],
        ['Status Akun', $aktif ? 'Aktif' : 'Tidak aktif'],
    ];
@endphp
<style>
    .profil-nama { font-weight: 800; font-size: 1.5rem; line-height: 1.2; }
    .profil-kecil { font-size: 13px; color: #666; }
    .kartu-identitas { border-left: 8px solid var(--ungu); }
    .tabel-profil th { width: 34%; color: #666; font-weight: 500; }
    .tabel-profil td { font-weight: 600; word-break: break-word; }
    .tabel-profil tr:first-child th, .tabel-profil tr:first-child td { border-top: 1px solid var(--garis); }
    .catatan-profil { font-size: 13px; color: #666; padding: 12px 16px 16px; }
</style>

@if (session('sukses')) <div class="alert alert-success py-2">{{ session('sukses') }}</div> @endif
@if (session('error')) <div class="alert alert-danger py-2">{{ session('error') }}</div> @endif

@if ($u->harus_ganti_password)
    <div class="alert alert-warning">
        <i class="bi bi-shield-exclamation"></i>
        <strong>Ganti password dulu.</strong> Anda masih memakai password awal (sama dengan No. HP).
        Demi keamanan, buat password baru di bagian "Ganti Password" di bawah. Menu lain terbuka setelah password diganti.
    </div>
@endif

{{-- ===== Identitas ===== --}}
<div class="panel-aksi kartu-identitas mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <x-avatar :user="$u" :ukuran="84" />

        <div class="flex-grow-1" style="min-width: 220px">
            @if ($u->isSuperadmin())
                <div class="profil-kecil">Pemegang akun saat ini · sejak {{ \Carbon\Carbon::parse($pemegangSejak)->format('d/m/Y') }}</div>
            @endif
            <div class="profil-nama">{{ $u->nama_lengkap }}</div>
            <div class="text-muted">{{ $jabatan }}</div>

            <div class="mt-2 d-flex gap-2 flex-wrap">
                <span class="pill pill-biru">{{ $u->labelPeran() }}</span>
                <span class="pill {{ $aktif ? 'pill-lunas' : 'pill-abu' }}">{{ $aktif ? 'Aktif' : 'Tidak aktif' }}</span>
                @if ($u->punyaEmail())
                    <span class="pill pill-lunas"><i class="bi bi-shield-check"></i> Verifikasi login aktif</span>
                @else
                    <span class="pill pill-belum"><i class="bi bi-shield-exclamation"></i> Verifikasi login belum aktif</span>
                @endif
            </div>
        </div>

        <div class="profil-kecil text-md-end">
            Terdaftar sejak<br>
            <strong class="text-dark">{{ $u->created_at ? $u->created_at->format('d/m/Y') : '-' }}</strong>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    {{-- ===== Data pribadi (hanya dilihat) ===== --}}
    <div class="col-lg-7">
        <div class="panel-dash">
            <div class="judul"><span>Data Pribadi</span></div>
            <table class="table tabel-dash tabel-profil mb-0">
                @foreach ($baris as [$label, $isi])
                    <tr><th>{{ $label }}</th><td>{{ $isi }}</td></tr>
                @endforeach
            </table>
            <div class="catatan-profil">
                <i class="bi bi-info-circle"></i> Data ini tidak diubah langsung supaya tidak ada salah input.
                Kalau ada yang keliru, ajukan perubahan di bagian <a href="#pengajuan">Pengajuan Perubahan Data</a>;
                data berubah setelah disetujui {{ \App\Support\PerubahanData::penyetuju($u) }}.
            </div>
        </div>
    </div>

    {{-- ===== Ganti password ===== --}}
    <div class="col-lg-5">
        <div class="panel-aksi h-100">
            <div class="judul">Ganti Password</div>

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    <strong>Password belum diganti.</strong>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('profil.password') }}" autocomplete="off">
                @csrf
                @method('PUT')

                @foreach ([['password_lama', 'Password lama'], ['password_baru', 'Password baru (minimal 8 karakter)'], ['password_baru_confirmation', 'Ulangi password baru']] as [$nama, $label])
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="{{ $nama }}">{{ $label }}</label>
                        <div class="input-group">
                            <input type="password" id="{{ $nama }}" name="{{ $nama }}" class="form-control" required>
                            <button type="button" class="btn btn-outline-secondary" data-lihat="{{ $nama }}" title="Lihat / sembunyikan" aria-label="Lihat atau sembunyikan {{ strtolower($label) }}">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="tb tb-ungu"><i class="bi bi-key"></i> Simpan Password Baru</button>
            </form>

            <div class="form-text mt-3">
                Password tidak boleh sama dengan No. HP atau username. Password Anda tidak bisa dilihat siapa pun.
                Kalau lupa, minta {{ $u->isSuperadmin() ? 'SuperAdmin lain' : ($u->is_admin ? 'SuperAdmin' : 'pengurus') }}
                mereset password Anda. Password kembali ke No. HP dan wajib diganti saat masuk.
            </div>
        </div>
    </div>
</div>

{{-- ===== Pengajuan perubahan data ===== --}}
@php
    $galatPengajuan = $errors->getBag('pengajuan');
    $labelData = \App\Support\PerubahanData::LABEL;
@endphp
<div class="panel-aksi mb-3" id="pengajuan">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <div class="judul mb-0">Pengajuan Perubahan Data</div>
        @if (! $pengajuanAktif && $bisaAjukan)
            <button type="button" class="tb tb-biru" data-bs-toggle="collapse" data-bs-target="#formPengajuan"
                    aria-expanded="{{ $galatPengajuan->any() ? 'true' : 'false' }}" aria-controls="formPengajuan">
                <i class="bi bi-pencil-square"></i> Ajukan Perubahan Data
            </button>
        @endif
    </div>

    @if ($pengajuanAktif)
        {{-- Pengajuan yang sedang menunggu --}}
        <div class="alert alert-warning py-2 mb-3">
            <i class="bi bi-hourglass-split"></i>
            Pengajuan Anda sejak {{ $pengajuanAktif->created_at->format('d/m/Y H:i') }} sedang menunggu keputusan
            {{ \App\Support\PerubahanData::penyetuju($u) }}.
        </div>
        <div class="table-responsive">
            <table class="table tabel-dash mb-2">
                <thead><tr><th>Data</th><th>Sekarang</th><th>Diajukan menjadi</th></tr></thead>
                <tbody>
                    @foreach ($pengajuanAktif->data_baru as $kolom => $nilaiBaru)
                        <tr>
                            <td>{{ $labelData[$kolom] ?? $kolom }}</td>
                            <td>{{ filled($pengajuanAktif->data_lama[$kolom] ?? null) ? $pengajuanAktif->data_lama[$kolom] : '-' }}</td>
                            <td class="fw-semibold">{{ filled($nilaiBaru) ? $nilaiBaru : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($pengajuanAktif->alasan)
            <p class="profil-kecil mb-2">Alasan: {{ $pengajuanAktif->alasan }}</p>
        @endif
        <form method="POST" action="{{ route('profil.pengajuan.batal', $pengajuanAktif) }}"
              onsubmit="return confirm('Batalkan pengajuan ini?')">
            @csrf
            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan pengajuan</button>
        </form>
    @elseif (! $bisaAjukan)
        <p class="mb-0 text-muted"><i class="bi bi-info-circle"></i>
            Pengajuan belum bisa dibuat karena belum ada SuperAdmin aktif lain yang bisa menyetujuinya.
        </p>
    @else
        <p class="profil-kecil mb-2">
            Isi hanya data yang ingin diubah. Pengajuan disetujui {{ \App\Support\PerubahanData::penyetuju($u) }}.
        </p>

        <div class="collapse {{ $galatPengajuan->any() ? 'show' : '' }}" id="formPengajuan">
            @if ($galatPengajuan->any())
                <div class="alert alert-danger py-2">
                    <strong>Pengajuan belum terkirim.</strong>
                    <ul class="mb-0">
                        @foreach ($galatPengajuan->all() as $pesan) <li>{{ $pesan }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('profil.pengajuan.simpan') }}" autocomplete="off" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="p_nama_lengkap">Nama Lengkap</label>
                    <input type="text" id="p_nama_lengkap" name="nama_lengkap" class="form-control" maxlength="255" required
                           value="{{ old('nama_lengkap', $u->nama_lengkap) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="p_nip">NIP</label>
                    <input type="text" id="p_nip" name="nip" class="form-control" maxlength="30"
                           value="{{ old('nip', $u->nip) }}" placeholder="Kosongkan kalau tidak ada">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="p_no_hp">No. HP (WA)</label>
                    <input type="text" id="p_no_hp" name="no_hp" class="form-control" inputmode="numeric" required
                           value="{{ old('no_hp', $u->no_hp) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="p_email">Email</label>
                    <input type="email" id="p_email" name="email" class="form-control" maxlength="255"
                           value="{{ old('email', $u->email) }}" placeholder="nama@gmail.com">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="p_alasan">Alasan perubahan <span class="text-muted fw-normal">(boleh dikosongkan)</span></label>
                    <input type="text" id="p_alasan" name="alasan" class="form-control" maxlength="255"
                           value="{{ old('alasan') }}" placeholder="Contoh: nomor HP lama sudah tidak aktif">
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="tb tb-ungu"><i class="bi bi-send"></i> Kirim Pengajuan</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#formPengajuan">Tutup</button>
                </div>
            </form>
        </div>
    @endif

    @if ($pengajuanRiwayat->isNotEmpty())
        <div class="mt-3 pt-3 border-top">
            <div class="fw-semibold mb-2" style="font-size:14px">Pengajuan terakhir</div>
            @foreach ($pengajuanRiwayat as $r)
                <div class="mb-2" style="font-size:14px">
                    <span class="pill {{ $r->kelasPill() }}">{{ $r->labelStatus() }}</span>
                    <span class="profil-kecil ms-1">{{ ($r->diputuskan_pada ?? $r->updated_at)->format('d/m/Y H:i') }}</span>
                    <div>{{ \App\Support\PerubahanData::ringkas($r->data_lama, $r->data_baru) }}</div>
                    @if ($r->status === 'ditolak' && $r->alasan_tolak)
                        <div class="profil-kecil">Alasan penolakan: {{ $r->alasan_tolak }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>

{{-- ===== Verifikasi login dan perangkat tepercaya ===== --}}
<div class="panel-dash mb-3" style="height:auto">
    <div class="judul">
        <span>Verifikasi Login dan Perangkat Tepercaya</span>
        @if ($perangkat->isNotEmpty())
            <form method="POST" action="{{ route('profil.perangkat.cabut-semua') }}"
                  onsubmit="return confirm('Cabut semua perangkat tepercaya? Masuk berikutnya akan meminta kode verifikasi.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">Cabut semua</button>
            </form>
        @endif
    </div>

    <div class="px-3 pb-3">
        @if ($u->punyaEmail())
            <p class="mb-0"><i class="bi bi-shield-check text-success"></i>
                Saat masuk dari perangkat baru, kode 6 angka dikirim ke <strong>{{ \App\Support\Verifikasi::samarkan($u->email) }}</strong>.
            </p>
        @else
            <p class="mb-0"><i class="bi bi-shield-exclamation text-warning"></i>
                Email belum diisi, jadi akun ini masuk tanpa kode verifikasi.
                @if ($u->isAdmin())
                    Akun pengurus sebaiknya punya email. Sampaikan ke pengurus untuk mengisinya.
                @else
                    Sampaikan ke pengurus kalau ingin mengaktifkannya.
                @endif
            </p>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr><th>Perangkat</th><th>Dipercaya sejak</th><th>Berlaku sampai</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($perangkat as $p)
                    <tr>
                        <td>
                            {{ $p->nama }}
                            @if ($p->ini) <span class="pill pill-lunas ms-1">Perangkat ini</span> @endif
                        </td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($p->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($p->kedaluwarsa_pada)->format('d/m/Y') }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('profil.perangkat.cabut', $p->id) }}"
                                  onsubmit="return confirm('Cabut perangkat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm py-0">Cabut</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">
                        Belum ada perangkat tepercaya. Perangkat tersimpan saat Anda memilih mengingat perangkat di langkah kode verifikasi.
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ===== Riwayat akun saya ===== --}}
<div class="panel-dash" style="height:auto">
    <div class="judul"><span>Riwayat Akun Saya</span></div>
    <div class="table-responsive">
        <table class="table tabel-dash">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th class="d-none d-md-table-cell">Nama Saat Itu</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                    <th>Dilakukan Oleh</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayat as $r)
                    <tr>
                        <td class="text-nowrap">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                        <td class="d-none d-md-table-cell">{{ $r->nama_saat_itu }}</td>
                        <td>{{ $r->aksi }}</td>
                        <td>{{ $r->keterangan ?: '-' }}</td>
                        <td>{{ $r->dilakukan_oleh_id === $u->id ? 'Anda' : $r->dilakukan_oleh_nama }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($riwayat->hasPages())
        <div class="px-3 pb-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

<script>
    // Tombol mata: lihat atau sembunyikan isi kotak password
    document.querySelectorAll('[data-lihat]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var kotak = document.getElementById(tombol.dataset.lihat);
            var tampak = kotak.type === 'text';
            kotak.type = tampak ? 'password' : 'text';
            tombol.querySelector('i').className = tampak ? 'bi bi-eye' : 'bi bi-eye-slash';
        });
    });
</script>
@endsection
