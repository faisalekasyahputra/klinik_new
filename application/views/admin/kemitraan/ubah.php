<?php
/**
 * Sunting satu pendaftaran KKN/Magang oleh superadmin.
 *
 * Yang TIDAK bisa diubah di sini: pemilik akun (`user_id`), jenis, berkas, dan
 * status. Tiga yang pertama bukan koreksi data melainkan pemindahan identitas -
 * kalau salah orang yang mendaftar, yang benar adalah menolak lalu mendaftar
 * ulang. Status punya jalurnya sendiri di `proses()`, lengkap dengan catatan
 * peninjau dan jejak siapa-kapan.
 */
$isian = 'w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-black/20'
    . ' px-4 py-2.5 text-sm text-gray-900 dark:text-white outline-none';
$label = 'mb-1.5 block text-xs font-bold text-gray-900 dark:text-white';
?>
<?php $this->load->view('admin/kemitraan/_tabs', ['tab_aktif' => 'pendaftaran_' . $row->jenis]); ?>

<div class="mb-5 flex flex-wrap items-start justify-between gap-4">
    <div>
        <h3 class="text-xl font-black text-gray-900 dark:text-white mb-1">Ubah Pendaftaran</h3>
        <p class="text-sm text-gray-500 dark:text-brand-muted">
            <?= html_escape($row->nama_mahasiswa ?: '(akun tanpa nama)') ?>
            &middot; <?= html_escape($row->email_mahasiswa ?: '-') ?>
            &middot; <span class="font-bold"><?= $row->jenis === 'kkn' ? 'KKN' : html_escape(ucfirst($row->jenis)) ?></span>
            &middot; status <span class="font-bold"><?= html_escape($row->status) ?></span>
        </p>
    </div>
    <a href="<?= base_url('Admin_Kemitraan/' . $row->jenis) ?>" class="tombol-kedua"><span class="panah-sorot" aria-hidden="true"><i class="ph ph-caret-left"></i></span><span>Kembali</span></a>
</div>

<form method="POST" action="<?= base_url('Admin_Kemitraan/simpan_ubah/' . (int) $row->id) ?>"
      class="kartu-admin isi-kartu space-y-4">
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

    <?php
    // KKN mendaftarkan kampus, bukan satu mahasiswa - lihat alasan lengkap
    // di pages/kemitraan_portal/ubah.php (permintaan user 21 Agt 2026).
    // Baris KKN lama bisa saja masih menyimpan NIM/TTL/semester dari
    // sebelum perubahan ini - tersembunyi juga di sini supaya admin tidak
    // menyunting data yang sudah tidak seharusnya diminta.
    $wajib_data_pribadi = $row->jenis === 'magang';

    // Label ganda untuk `jurusan` - lihat komentar lengkap di
    // pages/kemitraan_portal/daftar.php.
    $judul_jurusan  = $row->jenis === 'kkn' ? 'Penanggung Jawab' : 'Jurusan / Program Studi';
    $judul_instansi = $row->jenis === 'kkn' ? 'Nama Universitas' : 'Universitas / Instansi Asal';
    $judul_hp       = $row->jenis === 'kkn' ? 'No HP' : 'Nomor HP/WhatsApp';
    ?>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <?php if ($wajib_data_pribadi): ?>
        <div>
            <label for="u-nim" class="<?= $label ?>">NIM</label>
            <input id="u-nim" name="nim" value="<?= html_escape($row->nim) ?>" required maxlength="30" class="<?= $isian ?>">
        </div>
        <?php endif; ?>
        <div>
            <label for="u-jurusan" class="<?= $label ?>"><?= html_escape($judul_jurusan) ?></label>
            <input id="u-jurusan" name="jurusan" value="<?= html_escape($row->jurusan) ?>" required maxlength="150" class="<?= $isian ?>">
        </div>
        <?php if ($wajib_data_pribadi): ?>
        <div>
            <label for="u-tempat" class="<?= $label ?>">Tempat Lahir</label>
            <input id="u-tempat" name="tempat_lahir" value="<?= html_escape($row->tempat_lahir) ?>" required maxlength="100" class="<?= $isian ?>">
        </div>
        <div>
            <label for="u-tanggal" class="<?= $label ?>">Tanggal Lahir</label>
            <input id="u-tanggal" name="tanggal_lahir" type="date" value="<?= html_escape($row->tanggal_lahir) ?>" required class="<?= $isian ?>">
        </div>
        <div>
            <label for="u-semester" class="<?= $label ?>">Semester</label>
            <input id="u-semester" name="semester" type="number" min="1" max="14" value="<?= (int) $row->semester ?>" required class="<?= $isian ?>">
        </div>
        <?php endif; ?>
        <div>
            <label for="u-instansi" class="<?= $label ?>"><?= html_escape($judul_instansi) ?></label>
            <input id="u-instansi" name="instansi_asal" value="<?= html_escape($row->instansi_asal) ?>" required maxlength="150" class="<?= $isian ?>">
        </div>
        <div>
            <label for="u-hp" class="<?= $label ?>"><?= html_escape($judul_hp) ?></label>
            <input id="u-hp" name="no_hp" type="tel" value="<?= html_escape($row->no_hp) ?>" required maxlength="15" class="<?= $isian ?>">
        </div>
        <?php
        // Tema Kegiatan tidak disunting di sini untuk KKN (permintaan user 21 Agt 2026), tapi
        // PERIODE tetap tampil untuk KKN: tanpa isian ini setiap simpan menghapus periode KKN, lalu
        // laporan akhir dan sertifikat terkunci selamanya (temuan KKN UMNU Kebumen, 1 Des 2026).
        ?>
        <?php if ($row->jenis === 'magang'): ?>
        <div>
            <label for="u-divisi" class="<?= $label ?>">Bidang yang Dituju</label>
                <!-- Mengirim KODE bidang, bukan namanya: nama bisa berubah, kode
                     adalah kunci yang tersimpan dan dipakai routing tinjauan. -->
                <select id="u-divisi" name="divisi_atau_tema" required class="<?= $isian ?>">
                    <?php foreach ($bidang as $b): ?>
                        <option value="<?= html_escape($b->kode) ?>" <?= $b->kode === $row->bidang_kode ? 'selected' : '' ?>>
                            <?= html_escape($b->nama) ?><?= (int) $b->aktif ? '' : ' (tidak menerima)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
        </div>
        <?php endif; ?>
        <div>
            <label for="u-mulai" class="<?= $label ?>">Periode Mulai</label>
            <input id="u-mulai" name="periode_mulai" type="date" value="<?= html_escape($row->periode_mulai) ?>" required class="<?= $isian ?>">
        </div>
        <div>
            <label for="u-selesai" class="<?= $label ?>">Periode Selesai</label>
            <input id="u-selesai" name="periode_selesai" type="date" value="<?= html_escape($row->periode_selesai) ?>" required class="<?= $isian ?>">
        </div>
        <?php if ( ! empty($row->alasan_susulan)): ?>
        <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300" data-kkn-susulan>
            <b>Input susulan.</b> Periode sudah lewat saat diajukan. Alasan dari universitas: <?= html_escape($row->alasan_susulan) ?>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($row->jenis === 'magang'): ?>
        <p class="text-xs text-gray-500 dark:text-brand-muted">
            Kuota TIDAK ditegakkan di layar ini - Anda boleh menempatkan mahasiswa pada bulan yang
            sudah penuh, dan papan slot akan menampilkan kelebihannya apa adanya.
        </p>
    <?php endif; ?>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-gray-200 dark:border-white/5 pt-4">
        <!-- Hapus sengaja diletakkan paling kiri dan berwarna netral, bukan
             tombol merah besar di sebelah Simpan: ini satu-satunya aksi di modul
             ini yang tidak bisa dibatalkan. "Ditolak" cukup untuk hampir semua
             kasus dan meninggalkan jejak yang bisa dibaca. -->
        <button type="submit" form="hapus-pendaftaran" class="tombol-kedua tombol-aksi-bahaya mr-auto"><i class="ph ph-trash"></i><span>Hapus pendaftaran ini</span></button>
        <a href="<?= base_url('Admin_Kemitraan/' . $row->jenis) ?>" class="tombol-kedua"><span>Batal</span></a>
        <button type="submit" class="tombol-utama"><i class="ph ph-floppy-disk"></i><span>Simpan perubahan</span></button>
    </div>
</form>

<?php if ($row->status === 'Diterima'): ?>
    <!-- Surat balasan: DIUNGGAH, bukan dibuat sistem. Dokumen resmi yang dikarang
         perangkat lunak - lengkap dengan kop dan tanda tangan yang tidak pernah
         dibubuhkan siapa pun - adalah dokumen palsu, apa pun niatnya. -->
    <form method="POST" action="<?= base_url('Admin_Kemitraan/unggah_balasan/' . (int) $row->id) ?>"
          enctype="multipart/form-data"
          class="kartu-admin isi-kartu mt-5">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
        <h3 class="mb-1 text-sm font-black text-gray-900 dark:text-white">Surat Balasan</h3>
        <p class="mb-4 text-xs text-gray-500 dark:text-brand-muted">
            Unggah PDF surat balasan yang <strong>sudah ditandatangani</strong>. Mahasiswa mengunduhnya
            dari halaman pendaftarannya. Sistem tidak membuat surat ini.
        </p>

        <?php if ( ! empty($row->file_surat_balasan)): ?>
            <p class="mb-3 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                <i class="ph ph-check-circle"></i>
                Sudah ada -
                <a href="<?= base_url('Admin_Kemitraan/lihat_dokumen/' . (int) $row->id . '/balasan') ?>" data-file-view data-file-title="Surat balasan" target="_blank" rel="noopener" class="underline">lihat berkasnya</a>.
                Mengunggah lagi akan menggantikannya.
            </p>
        <?php endif; ?>

        <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-[260px] flex-1"><?php $this->load->view('admin/components/input_berkas', ['ib_name' => 'file_surat_balasan', 'ib_accept' => '.pdf', 'ib_required' => TRUE, 'ib_attr' => '']); ?></div>
            <button type="submit" class="tombol-utama"><i class="ph ph-upload-simple"></i><span><?= empty($row->file_surat_balasan) ? 'Unggah' : 'Ganti surat' ?></span></button>
        </div>
    </form>
<?php elseif ($row->jenis === 'magang'): ?>
    <p class="mt-5 text-xs text-gray-500 dark:text-brand-muted">
        Surat balasan bisa diunggah setelah pendaftaran ini berstatus <strong>Diterima</strong>.
        Status sekarang: <?= html_escape($row->status) ?>.
    </p>
<?php endif; ?>

<form id="hapus-pendaftaran" method="POST" action="<?= base_url('Admin_Kemitraan/hapus/' . (int) $row->id) ?>" class="hidden"
      data-konfirmasi="Pendaftaran ini beserta berkasnya akan dihapus. Tindakan ini tidak bisa dibatalkan." data-konfirmasi-judul="Hapus pendaftaran?" data-konfirmasi-label="Hapus" data-konfirmasi-bahaya>
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
</form>
