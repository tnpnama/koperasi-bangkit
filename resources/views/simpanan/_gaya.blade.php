{{-- Gaya bersama halaman Transaksi Simpanan (Setor, Tarik, Data, Detail). Sama dengan gaya Input Simpanan Bulanan. --}}
<style>
    .area-penuh { display: flex; flex-direction: column; gap: 10px; }
    .area-penuh .kartu-stat { padding: 10px 16px; }
    .area-penuh .kartu-stat .angka { font-size: 1.5rem; }
    .area-penuh .kartu-stat .label { font-size: 14px; }
    .area-penuh .kartu-stat .ikon { font-size: 1.6rem; top: 10px; }
    .panel-tabel { display: flex; flex-direction: column; flex: 1; min-height: 0; }
    .gulung-tabel { flex: 1; min-height: 0; overflow: auto; }
    .gulung-tabel thead th { position: sticky; top: 0; z-index: 2; box-shadow: 0 1px 0 var(--garis); white-space: nowrap; background: #fff; }
    .gulung-tabel td { padding-top: 6px; padding-bottom: 6px; }
    .tab-simpanan .nav-link { color: #555; font-weight: 600; font-size: 14px; padding: .4rem .7rem; }
    .tab-simpanan .nav-link.active { color: var(--ungu); border-bottom-color: #fff; }
    .baris-tinggi .kolom-form { overflow-y: auto; }
    .baris-tinggi .panel-dash { height: 100% !important; }

    /* Kartu saldo per jenis (bisa dipilih di Tarik) */
    .pilih-jenis > input { position: absolute; opacity: 0; pointer-events: none; }
    .kartu-jenis { display: block; height: 100%; background: #fff; border: 1px solid var(--garis); border-left: 4px solid var(--c, var(--ungu)); border-radius: 10px; padding: 8px 10px; cursor: pointer; }
    .kartu-jenis .nm { font-size: 12px; color: #666; }
    .kartu-jenis .nilai { font-weight: 700; font-size: 14px; white-space: nowrap; }
    .kartu-jenis.info { cursor: default; }
    .pilih-jenis > input:checked + .kartu-jenis { outline: 2px solid var(--ungu); background: #f6f4ff; }
    .pilih-jenis > input:focus-visible + .kartu-jenis { outline: 2px solid var(--ungu); outline-offset: 2px; }
    .pilih-jenis > input:disabled + .kartu-jenis { opacity: .45; cursor: not-allowed; }
    .pilih-jenis { position: relative; }

    th.bisa-urut { cursor: pointer; user-select: none; }
    th.bisa-urut i { font-size: 11px; margin-left: 4px; opacity: .35; }
    th.bisa-urut.aktif i { opacity: 1; color: var(--ungu); }

    @media (min-width: 992px) {
        .area-penuh { height: calc(100vh - 158px); min-height: 520px; }
        .baris-tinggi { height: calc(100vh - 158px); min-height: 560px; --bs-gutter-y: 0; }
    }
    @media (max-width: 991.98px) {
        .gulung-tabel { max-height: 65vh; }
    }
</style>