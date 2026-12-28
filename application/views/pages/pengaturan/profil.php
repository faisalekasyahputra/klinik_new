<?php
// Rantai fallback sampai email - username DAN name bisa dua-duanya NULL untuk
// akun daftar cepat lama, dan email selalu ada. Sebelumnya fallback berhenti di
// $user->nama, jadi kalau itu juga NULL, JS membandingkan input (selalu string)
// dengan literal null dan tombol Hapus mustahil aktif (roadmap T5 R2-sebagian).
$current_username = htmlspecialchars($user->nama_pengguna ?? $user->nama ?? $user->email);

// Kelas dialek admin, diangkat jadi variabel seperti perumahan_wizard.php.
// Sebelumnya string panjang yang sama ditulis ulang 15 kali di berkas ini; satu
// perubahan kerapatan berarti 15 suntingan, dan satu terlewat berarti satu
// kolom yang tingginya beda sendiri.
$kotak  = 'rounded-2xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-brand-card';
$judul  = 'flex items-center gap-2 text-base font-bold text-gray-900 dark:text-white';
$label  = 'mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500 dark:text-brand-muted';
$isian  = 'w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800'
    . ' transition-colors placeholder-gray-400 focus:border-brand-primary focus:outline-none'
    . ' focus:ring-1 focus:ring-brand-primary dark:border-white/10 dark:bg-black/20 dark:text-white'
    . ' dark:placeholder-brand-muted/60';
$isian_mati = 'w-full cursor-not-allowed rounded-lg border border-gray-200 bg-gray-100 px-3 py-2'
    . ' text-sm text-gray-500 dark:border-white/10 dark:bg-black/20 dark:text-brand-muted';
$tombol = 'inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold'
    . ' text-white transition-colors hover:bg-blue-700 dark:bg-brand-primary'
    . ' dark:text-brand-dark dark:hover:bg-brand-hover';
$petunjuk = 'mt-1 text-xs text-gray-500 dark:text-brand-muted';
?>
<div class="relative z-10 space-y-3">

    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-primary/10 text-lg text-brand-primary">
                <i class="ph ph-user-circle"></i>
            </div>
            <div>
                <h1 class="text-xl font-black tracking-tight text-gray-900 dark:text-white md:text-2xl">Profil Saya</h1>
                <p class="text-xs text-gray-500 dark:text-brand-muted">Kelola data pribadi dan preferensi akun Anda.</p>
            </div>
        </div>
        <a href="<?= base_url('Auth/logout') ?>" class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-bold text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
            <i class="ph ph-sign-out"></i> <span>Keluar</span>
        </a>
    </div>

    <?php
        // Flash success/error sudah dirender shell admin/index.php sebelum $content
        // disuntikkan - blok di sini dulu merender ulang pesan yang sama (bug B5,
        // sama seperti pages/pengaturan/index.php).
    ?>

    <?php
    // Riwayat keluhan "hanya tampak separo" di halaman ini ada DUA, dan yang
    // pertama sempat saya kira sudah menutup yang kedua:
    //
    //   1. Seluruh halaman dikunci `max-w-2xl` - isinya berhenti di tengah
    //      layar. Sudah dicabut.
    //   2. Diganti grid tiga kolom: formulir dua kolom, Zona Berbahaya satu.
    //      Masih terlihat separo, karena kotak merah itu pendek - sisa kolom
    //      kanannya kosong, dan `align-items: stretch` bawaan grid malah
    //      meregangkannya jadi ~240px blok merah melompong.
    //
    // Akarnya bukan tinggi kotak, tapi membagi lebar untuk isi yang tidak
    // sebanding. Sekarang tanpa kolom sama sekali: formulir memakai lebar
    // penuh dengan medannya yang melebar (empat kolom di layar lebar), dan
    // Zona Berbahaya jadi bilah di bawah - tempat yang lebih jujur untuk
    // tindakan yang jarang dipakai dan tidak bisa dibatalkan, alih-alih blok
    // merah sebesar formulir di sudut kanan atas.
    ?>
    <div class="space-y-3">

        <!-- Informasi Profil -->
        <div class="<?= $kotak ?>">
            <h2 class="<?= $judul ?>">
                <i class="ph ph-identification-card text-brand-primary"></i> Informasi Profil
            </h2>

            <form action="<?= base_url('akun/update') ?>" method="POST" class="mt-3 space-y-3">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

                <?php /* Tata letak 21 Okt 2026: dua kolom sejajar (Email | Username, Nama | WhatsApp, lalu NIK),
                         bukan empat kolom yang membuat NIK menyendiri di baris berikutnya. */ ?>
                <div class="grid items-start gap-x-4 gap-y-3 sm:grid-cols-2">
                    <div>
                        <label class="<?= $label ?>">Email <span class="font-normal normal-case">(tidak dapat diubah)</span></label>
                        <input type="email" value="<?= htmlspecialchars($user->email) ?>" disabled class="<?= $isian_mati ?>">
                    </div>

                    <div>
                        <label class="<?= $label ?>">Username <span class="text-red-500">*</span></label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user->nama_pengguna ?? '') ?>" required maxlength="30" pattern="[^@\s]+" title="Huruf kecil, angka, titik, garis bawah, atau tanda hubung; tanpa spasi dan tanpa @"
                               oninput="this.value = this.value.replace(/\s/g, '').toLowerCase()"
                               class="<?= $isian ?>">
                        <p class="<?= $petunjuk ?>">Tampil di forum diskusi. Huruf kecil, angka, titik, garis bawah, atau tanda hubung; tanpa spasi dan tanpa @, maks. 30 karakter.</p>
                    </div>

                    <div>
                        <label class="<?= $label ?>">Nama Lengkap <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="<?= htmlspecialchars($user->nama) ?>" required class="<?= $isian ?>">
                    </div>

                    <div>
                        <label class="<?= $label ?>">No. WhatsApp</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user->no_hp ?? '') ?>" class="<?= $isian ?>">
                    </div>

                    <?php
                    /* Identitas mahasiswa (migrasi 080). Disimpan di profil supaya
                       formulir daftar magang terisi otomatis; tiap pendaftaran tetap
                       menyimpan salinannya sendiri. Semester tidak di sini karena
                       berubah tiap enam bulan. Hanya untuk role mahasiswa. */
                    ?>
                    <?php if (($user->peran ?? '') === 'mahasiswa'): ?>
                    <div>
                        <label class="<?= $label ?>">NIM</label>
                        <input type="text" name="nim" maxlength="30" value="<?= htmlspecialchars($user->nim ?? '') ?>" class="<?= $isian ?>">
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="<?= $label ?>">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" maxlength="100" value="<?= htmlspecialchars($user->tempat_lahir ?? '') ?>" class="<?= $isian ?>">
                        </div>
                        <div>
                            <label class="<?= $label ?>">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" value="<?= htmlspecialchars($user->tanggal_lahir ?? '') ?>" class="<?= $isian ?>">
                        </div>
                    </div>
                    <div>
                        <label class="<?= $label ?>">Jurusan / Program Studi</label>
                        <input type="text" name="jurusan" maxlength="150" value="<?= htmlspecialchars($user->jurusan ?? '') ?>" class="<?= $isian ?>">
                    </div>
                    <div>
                        <label class="<?= $label ?>">Universitas / Instansi Asal</label>
                        <input type="text" name="instansi_asal" maxlength="150" value="<?= htmlspecialchars($user->instansi_asal ?? '') ?>" class="<?= $isian ?>">
                        <p class="<?= $petunjuk ?>">Dipakai untuk mengisi otomatis formulir daftar magang.</p>
                    </div>
                    <?php endif; ?>

                    <?php
                    /* Butir 21 putaran 2. Dua keadaan, dan bedanya disengaja:

                       BELUM ADA  : isian terbuka, boleh diisi sekali.
                       SUDAH ADA  : ditampilkan tersamar dan DIKUNCI. NIK adalah
                                    kunci identitas warga (butir 8); yang bisa
                                    diganti sendiri kapan saja berarti satu orang
                                    bisa berpindah memakai NIK orang lain, bahkan
                                    sesudah pengajuannya dinilai.

                       Yang terkunci sengaja TIDAK dikirim ulang oleh formulir
                       (tanpa `name`), jadi tidak ada yang bisa menimpanya lewat
                       kiriman palsu sekalipun.

                       Blok ini HANYA untuk role warga (keluhan user 21 Agt
                       2026, screenshot akun universitas/mahasiswa) - NIK
                       adalah kunci pencocokan SIMPERUM/RTLH punya warga,
                       tidak berlaku untuk pengembang/mahasiswa/admin.
                       Sengaja disembunyikan (bukan cuma dikosongkan): field
                       tanpa `name` tetap tidak terkirim, jadi menyembunyikan
                       ini tidak mengubah perilaku update_profile() sama
                       sekali - lihat pemeriksaan `$nik_kirim !== ''` di sana. */
                    ?>
                    <?php if (($user->peran ?? '') === 'warga'): ?>
                    <div>
                        <label class="<?= $label ?>">NIK</label>
                        <?php if (!empty($nik_terkunci)): ?>
                            <input type="text" value="<?= htmlspecialchars($nik_tersamar ?? 'tersimpan') ?>"
                                   class="<?= $isian ?>" readonly aria-readonly="true">
                            <?php /* Permintaan reset NIK ke Super Admin (6 Okt 2026). Jendelanya di-teleport ke body:
                                     NIK ada di dalam formulir profil, dan formulir tidak boleh bersarang. */ ?>
                            <?php if ( ! empty($reset_nik_menunggu)): ?>
                                <p class="mt-1 rounded-lg border border-cyan-200 bg-cyan-50 px-3 py-2 text-xs text-cyan-700 dark:border-cyan-500/20 dark:bg-cyan-500/10 dark:text-cyan-400" data-reset-nik-menunggu>
                                    <b>Permintaan reset NIK sedang ditinjau petugas</b> (diajukan <?= html_escape(tgl_id($reset_nik_menunggu['created_at'], TRUE, TRUE)) ?>). Setelah disetujui, isian NIK di sini terbuka kembali.
                                </p>
                            <?php else: ?>
                                <?php if ( ! empty($reset_nik_ditolak)): ?>
                                <p class="mt-1 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300" data-reset-nik-ditolak>
                                    <b>Permintaan reset NIK sebelumnya belum dapat disetujui.</b>
                                    <?php if ($reset_nik_ditolak['catatan'] !== ''): ?>Catatan petugas: <?= html_escape($reset_nik_ditolak['catatan']) ?><?php endif; ?>
                                </p>
                                <?php endif; ?>
                                <div class="mt-1 flex flex-wrap items-center justify-between gap-2" x-data="{ buka: false }" @keydown.escape.window="buka = false">
                                    <p class="text-xs text-gray-500 dark:text-brand-muted">Sudah terkunci pada akun ini. Bila keliru, minta petugas membukanya.</p>
                                    <button type="button" class="tombol-kedua" @click="buka = true" data-ajukan-reset-nik>
                                        <i class="ph ph-arrow-counter-clockwise" aria-hidden="true"></i><span>Ajukan reset NIK</span>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" data-modal-reset-nik>
                                            <div @click.outside="buka = false" class="kartu-admin w-full max-w-md shadow-2xl">
                                                <form action="<?= base_url('akun/ajukan-reset-nik') ?>" method="post" class="isi-kartu space-y-4">
                                                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
                                                    <h2 class="text-base font-black text-gray-900 dark:text-white">Ajukan reset NIK</h2>
                                                    <p class="text-xs text-gray-500 dark:text-brand-muted">Petugas Dinas Perakim akan meninjau permintaan ini. Bila disetujui, isian NIK di Profil Saya terbuka dan Anda bisa memasukkan NIK yang benar. Pendataan yang masih diproses akan dibatalkan; bila pendataan Anda sudah disetujui, perubahan NIK dilakukan lewat Dinas.</p>
                                                    <label class="block text-xs text-gray-500 dark:text-brand-muted">Alasan
                                                        <textarea name="alasan" rows="3" minlength="10" maxlength="500" required placeholder="mis. Salah ketik satu angka saat mengisi NIK"
                                                                  class="mt-1 w-full rounded-lg border border-gray-200 bg-transparent px-3 py-2 text-sm text-gray-800 dark:border-white/10 dark:text-white"></textarea>
                                                    </label>
                                                    <div class="flex justify-end gap-2">
                                                        <button type="button" class="tombol-kedua" @click="buka = false">Batal</button>
                                                        <button type="submit" class="tombol-utama"><i class="ph ph-paper-plane-tilt" aria-hidden="true"></i><span>Kirim permintaan</span></button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <input type="text" name="nik" inputmode="numeric" maxlength="16"
                                   pattern="[0-9]{16}" placeholder="16 digit sesuai KTP" class="<?= $isian ?>"
                                   <?php /* Dari tautan email reset NIK (?isi=nik): langsung disorot dan siap diketik. */
                                   if ($this->input->get('isi') === 'nik'): ?>autofocus data-sorot-nik<?php endif; ?>>
                            <p class="mt-1 text-xs text-gray-500 dark:text-brand-muted">
                                Diisi sekali dan tidak dapat diubah sendiri setelah tersimpan. Pastikan benar.
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ( ! empty($user->kata_sandi)): ?>
                <div class="border-t border-gray-100 pt-3 dark:border-white/5" x-data="{ lihatSekarang: false }">
                    <p class="text-sm font-bold text-gray-800 dark:text-white">Konfirmasi Password</p>
                    <?php if ( ! empty($pesan_ganti_sandi)): ?>
                    <p class="mt-1 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"><?= html_escape($pesan_ganti_sandi) ?></p>
                    <?php endif; ?>
                    <p class="<?= $petunjuk ?>">Wajib diisi untuk menyimpan perubahan apa pun di halaman ini - termasuk sekadar nama atau nomor HP (temuan pentest 28 Des 2026: sesi yang dibajak sebelumnya bisa mengubah profil tanpa tahu password).</p>
                    <div class="mt-2 max-w-sm">
                        <label for="sandi-sekarang" class="<?= $label ?>">Password saat ini</label>
                        <div class="relative">
                            <input :type="lihatSekarang ? 'text' : 'password'" id="sandi-sekarang" name="current_password" autocomplete="current-password" required class="<?= $isian ?> pr-10">
                            <button type="button" @click="lihatSekarang = !lihatSekarang" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" :aria-label="lihatSekarang ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                                <i class="ph" :class="lihatSekarang ? 'ph-eye-slash' : 'ph-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="border-t border-gray-100 pt-3 dark:border-white/5">
                    <p class="text-sm font-bold text-gray-800 dark:text-white">Verifikasi Dua Langkah (MFA)</p>
                    <?php if (in_array($user->peran ?? '', ['admin', 'admin_kabkota', 'admin_bidang'], TRUE)): ?>
                    <p class="<?= $petunjuk ?>">Wajib aktif untuk akun dengan peran ini. Kode verifikasi dikirim ke email Anda setiap kali masuk.</p>
                    <?php else: ?>
                    <p class="<?= $petunjuk ?>">Saat aktif, kode 6 angka dikirim ke email Anda setiap kali masuk - lapisan keamanan tambahan selain password (temuan Tim Persandian dan Keamanan Siber, 28 Des 2026).</p>
                    <label class="mt-2 flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
                        <input type="checkbox" name="mfa_aktif" value="1" <?= ! empty($user->mfa_aktif) ? 'checked' : '' ?> class="h-4 w-4 rounded border-gray-300">
                        Aktifkan verifikasi dua langkah lewat email
                    </label>
                    <?php endif; ?>
                </div>

                <div class="border-t border-gray-100 pt-3 dark:border-white/5" x-data="{ lihatBaru: false, lihatUlang: false }">
                    <p class="text-sm font-bold text-gray-800 dark:text-white">Ganti Password</p>
                    <p class="<?= $petunjuk ?>">Kosongkan kedua isian di bawah kalau tidak ingin mengubah password. Minimal 8 karakter, ada huruf besar, angka, dan simbol.</p>
                    <div class="mt-2 grid items-start gap-x-4 gap-y-3 sm:grid-cols-2">
                        <div>
                            <label for="sandi-baru" class="<?= $label ?>">Password baru</label>
                            <div class="relative">
                                <input :type="lihatBaru ? 'text' : 'password'" id="sandi-baru" name="password" autocomplete="new-password" class="<?= $isian ?> pr-10">
                                <button type="button" @click="lihatBaru = !lihatBaru" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" :aria-label="lihatBaru ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                                    <i class="ph" :class="lihatBaru ? 'ph-eye-slash' : 'ph-eye'"></i>
                                </button>
                            </div>
                        </div>
                        <div>
                            <label for="sandi-ulang" class="<?= $label ?>">Ulangi password baru</label>
                            <div class="relative">
                                <input :type="lihatUlang ? 'text' : 'password'" id="sandi-ulang" name="password_confirm" autocomplete="new-password" class="<?= $isian ?> pr-10">
                                <button type="button" @click="lihatUlang = !lihatUlang" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" :aria-label="lihatUlang ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                                    <i class="ph" :class="lihatUlang ? 'ph-eye-slash' : 'ph-eye'"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="<?= $tombol ?>">
                    <i class="ph ph-floppy-disk"></i> Simpan Perubahan
                </button>
            </form>
        </div>

        <!-- Salinan data pribadi -->
        <div class="<?= $kotak ?>">
            <h2 class="<?= $judul ?>"><i class="ph ph-download-simple text-brand-primary"></i> Unduh Data Saya</h2>
            <p class="<?= $petunjuk ?>">Unduh data akun dan catatan layanan yang terhubung ke akun Anda dalam format JSON. Berkas unggahan tidak termasuk. Simpan hasil unduhan di tempat yang aman.</p>
            <form action="<?= base_url('akun/export') ?>" method="POST" class="mt-3 flex flex-wrap items-end gap-3">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                <div class="min-w-[220px] flex-1">
                    <label for="export-password" class="<?= $label ?>">Password saat ini</label>
                    <input id="export-password" name="current_password" type="password" autocomplete="current-password" required class="<?= $isian ?>">
                </div>
                <button type="submit" class="<?= $tombol ?>"><i class="ph ph-download-simple"></i> Unduh Data</button>
            </form>
        </div>
        <!-- Zona Berbahaya -->
        <div class="flex flex-col gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 lg:flex-row lg:items-center lg:justify-between dark:border-red-500/20 dark:bg-red-500/5">
            <div class="min-w-0">
            <h2 class="flex items-center gap-2 text-base font-bold text-red-600 dark:text-red-400">
                <i class="ph ph-warning"></i> Zona Berbahaya
            </h2>
            <!--
              S4 - teks ini DILURUSKAN 29 Jul 2026 agar cocok dengan yang
              benar-benar terjadi. Sebelumnya tombolnya berbunyi "Hapus Akun
              Secara Permanen" dan keterangannya hanya menyebut profil serta
              forum, sehingga pengguna wajar menyimpulkan seluruh datanya
              lenyap. Kenyataannya `User_model::delete_user_account()` hanya
              menghapus akun, menganonimkan forum, dan menyapu dokumen SRP2;
              data pendataan Warga (profil, penilaian, snapshot SIMPERUM, dan
              foto bukti) TETAP ADA karena FK pemiliknya `SET NULL`.
              Pembersihannya sendiri menunggu kebijakan retensi (keputusan #9);
              sampai itu turun, yang bisa segera diperbaiki adalah janjinya -
              bukan diam-diam membiarkannya salah.
            -->
            <p class="mt-2 text-xs text-gray-600 dark:text-brand-muted">Menghapus akun akan menghapus <b>akun dan akses masuk Anda</b>, serta dokumen SRP2 yang pernah Anda unggah. Diskusi dan komentar tidak dihapus, melainkan dianonimkan menjadi "Akun Dihapus" agar alur diskusi tidak rusak. Tindakan ini tidak bisa dibatalkan.</p>

            <p class="mt-1 text-xs text-gray-600 dark:text-brand-muted">Data layanan yang pernah Anda kirimkan - data pendataan perumahan, hasil penilaian, dan foto bukti - <b>tidak ikut terhapus saat ini</b> dan mengikuti kebijakan retensi data yang berlaku. Anda dapat mengajukan peninjauan penghapusannya kepada admin.</p>
            <form action="<?= base_url('akun/request-data-deletion') ?>" method="POST" class="mt-3">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-red-300 px-3 py-2 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-500/40 dark:text-red-300 dark:hover:bg-red-500/10"><i class="ph ph-file-text"></i> Ajukan Penghapusan Data Layanan</button>
            </form>

            </div>

            <button type="button" onclick="openDeleteModal()" class="shrink-0 inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-100 px-4 py-2 text-sm font-bold text-red-600 transition-colors hover:bg-red-200 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20">
                <i class="ph ph-trash"></i> Hapus Akun Saya
            </button>
        </div>

        <?php if (isset($pengajuan_sp2)): $this->load->helper('srp2'); ?>
        <!-- SP2 Status & Data Pengembang. Selebar penuh: sub-grid isinya sampai
             tiga kolom, dan memaksanya masuk sepertiga lebar membuatnya
             bertumpuk jadi satu kolom sempit. -->
        <div class="<?= $kotak ?>">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="<?= $judul ?>">
                    <i class="ph ph-certificate text-brand-primary"></i> Sertifikasi Pengembang (SRP2)
                </h2>
                <?php
                // Draft + ada catatan = pengajuan DIBUKA KEMBALI admin lewat
                // "Minta Perbaikan", bukan draft yang belum pernah dikirim -
                // pembedaan yang sama persis dengan /akun (Pengaturan::index()).
                // Sebelumnya halaman ini menampilkan "Lengkapi Dokumen" polos
                // untuk keduanya, dan NOL keterangan, padahal flash ke admin
                // berbunyi "Pengembang melihat catatan Anda di dashboardnya".
                $st = $pengajuan_sp2->status_verifikasi;
                $ada_catatan = !empty($pengajuan_sp2->catatan_admin);
                $perlu_perbaikan = ($st == 'Draft' && $ada_catatan);

                // Status tak dikenal ditampilkan APA ADANYA. Cabang else dulu
                // mencapnya "Ditolak" - mencap sesuatu sebagai penolakan yang
                // bukan penolakan itu kebohongan di layar, sekategori dengan
                // pesan sukses karangan (§0d).
                $badge = [
                    'Pending'  => ['Dalam Peninjauan',  'amber', 'ph-clock'],
                    'Draft'    => ['Lengkapi Dokumen',  'cyan',  'ph-pencil-simple'],
                    'Diterima' => ['Diterima',          'green', 'ph-check-circle'],
                    'Ditolak'  => ['Ditolak',           'red',   'ph-x-circle'],
                ][$st] ?? [$st, 'gray', 'ph-question'];
                if ($perlu_perbaikan) { $badge = ['Perlu Diperbaiki', 'amber', 'ph-pencil-simple']; }

                $warna = [
                    'amber' => 'bg-amber-50 dark:bg-amber-500/10 border-amber-200 dark:border-amber-500/30 text-amber-700 dark:text-amber-400',
                    'cyan'  => 'bg-cyan-50 dark:bg-cyan-500/10 border-cyan-200 dark:border-cyan-500/20 text-cyan-700 dark:text-cyan-400',
                    'green' => 'bg-green-50 dark:bg-green-500/10 border-green-200 dark:border-green-500/30 text-green-700 dark:text-green-400',
                    'red'   => 'bg-red-50 dark:bg-red-500/10 border-red-200 dark:border-red-500/30 text-red-600 dark:text-red-400',
                    'gray'  => 'bg-gray-100 dark:bg-white/5 border-gray-200 dark:border-white/10 text-gray-600 dark:text-brand-muted',
                ][$badge[1]];
                ?>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold uppercase tracking-wider <?= $warna ?>">
                    <i class="ph <?= $badge[2] ?> text-xs"></i> <?= htmlspecialchars($badge[0]) ?>
                </span>
            </div>

            <?php // Catatan admin ditampilkan untuk KEDUA keputusan yang mengembalikan
                  // pekerjaan ke pemohon - Ditolak maupun Minta Perbaikan. Dulu hanya
                  // Ditolak, sehingga keputusan ketiga tidak punya keterangan sama sekali. ?>
            <?php if($ada_catatan && in_array($st, ['Ditolak', 'Draft'], TRUE)): ?>
            <?php $ck = $perlu_perbaikan
                ? ['bg-amber-50 dark:bg-amber-500/5 border-amber-200 dark:border-amber-500/20', 'text-amber-700 dark:text-amber-400', 'Perbaikan Diminta Admin']
                : ['bg-red-50 dark:bg-red-500/5 border-red-200 dark:border-red-500/20', 'text-red-600 dark:text-red-400', 'Catatan Koreksi Admin']; ?>
            <div class="<?= $ck[0] ?> mt-4 rounded-xl border p-4 text-xs text-gray-600 dark:text-brand-muted sm:text-sm">
                <strong class="<?= $ck[1] ?> mb-1 block"><i class="ph ph-warning mr-1"></i> <?= $ck[2] ?>:</strong>
                <?= htmlspecialchars($pengajuan_sp2->catatan_admin) ?>
            </div>
            <?php endif; ?>

            <div class="mt-4 flex flex-wrap items-start gap-3 border-b border-gray-100 pb-4 dark:border-white/10">
                <?php
                // Tautan profil publik memakai pengembang_id (PK direktori),
                // BUKAN id pengajuan. Dulu memakai $pengajuan_sp2->id - dua tabel,
                // dua urutan ID: registrasi id=7 membuka profil perusahaan LAIN,
                // lengkap dengan badge "Bersertifikat".
                //
                // Dan tombolnya TIDAK dirender kalau kolomnya NULL. Dulu dirender
                // untuk semua status Diterima, jadi tidak ada jalan BENAR sama
                // sekali dari dashboard ke profil publik.
                ?>
                <?php if($pengajuan_sp2->status_verifikasi == 'Diterima' && !empty($pengajuan_sp2->pengembang_id)): ?>
                    <a href="<?= base_url('Pengembang/profil/' . (int) $pengajuan_sp2->pengembang_id) ?>" target="_blank" class="inline-flex items-center gap-2 rounded-lg border border-brand-primary/30 bg-brand-primary/10 px-4 py-2 text-sm font-bold text-brand-hover transition-colors hover:bg-brand-primary/20 dark:text-brand-primary">
                        <i class="ph ph-eye"></i> Lihat Profil Publik
                    </a>
                    <div>
                        <button type="button" disabled title="Sertifikat digital belum tersedia untuk diunduh" class="inline-flex cursor-not-allowed items-center gap-2 rounded-lg border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-bold text-gray-400 dark:border-white/10 dark:bg-white/5 dark:text-brand-muted/60">
                            <i class="ph ph-download"></i> Download Sertifikat
                        </button>
                        <p class="<?= $petunjuk ?>">Sertifikat digital belum tersedia untuk diunduh - proses penerbitan sedang disiapkan Admin Disperakim Jateng.</p>
                    </div>
                <?php elseif($pengajuan_sp2->status_verifikasi == 'Diterima'): ?>
                    <?php // Diterima TAPI belum tertaut ke direktori publik. Sesudah
                          // backfill (migrasi 20260701000016) ini seharusnya tidak
                          // terjadi lagi - tapi kalau terjadi, katakan apa adanya,
                          // jangan tampilkan pesan "menunggu Diterima" kepada orang
                          // yang pengajuannya SUDAH diterima. ?>
                    <p class="text-xs text-amber-700 dark:text-amber-400">Pengajuan Anda sudah diterima, tetapi belum terbit di direktori pengembang publik. Silakan hubungi Admin Disperakim Jateng untuk penerbitannya.</p>
                <?php else: ?>
                    <p class="text-xs text-gray-500 dark:text-brand-muted">Download sertifikat akan tersedia setelah pengajuan Anda dinyatakan <strong class="text-green-600 dark:text-green-400">Diterima</strong>.</p>
                <?php endif; ?>
            </div>

            <?php if ( ! empty($direktori)): ?>
            <?php // Akun pemegang entri direktori mengubah datanya di SATU tempat: Profil Perusahaan. ?>
            <p class="mt-4 text-sm text-gray-600 dark:text-brand-muted" data-ke-profil-perusahaan>Data perusahaan Anda dikelola lewat <a href="<?= base_url('akun/perusahaan') ?>" class="font-bold text-blue-600 underline dark:text-brand-primary">Profil Perusahaan</a>: foto, alamat, kontak, NIB, dan nomor keanggotaan.</p>
            <?php else: ?>
            <h3 class="mt-4 text-sm font-bold text-gray-700 dark:text-gray-300">Edit Data Perusahaan</h3>
            <form action="<?= base_url('akun/update_pengembang') ?>" method="POST" class="mt-3 space-y-4">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

                <?php if ( ! empty($user->kata_sandi)): ?>
                <div x-data="{ lihatSandiDev: false }">
                    <label for="sandi-sekarang-dev" class="<?= $label ?>">Password saat ini</label>
                    <div class="relative max-w-sm">
                        <input :type="lihatSandiDev ? 'text' : 'password'" id="sandi-sekarang-dev" name="current_password" autocomplete="current-password" required class="<?= $isian ?> pr-10">
                        <button type="button" @click="lihatSandiDev = !lihatSandiDev" class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200" :aria-label="lihatSandiDev ? 'Sembunyikan sandi' : 'Tampilkan sandi'">
                            <i class="ph" :class="lihatSandiDev ? 'ph-eye-slash' : 'ph-eye'"></i>
                        </button>
                    </div>
                    <p class="<?= $petunjuk ?>">Wajib diisi untuk menyimpan perubahan data perusahaan (temuan pentest 28 Des 2026).</p>
                </div>
                <?php endif; ?>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="<?= $label ?>"><?= srp2_label_medan()['nama_perusahaan'] ?></label>
                        <input type="text" name="nama_perusahaan" value="<?= htmlspecialchars($pengajuan_sp2->nama_perusahaan) ?>" required class="<?= $isian ?> uppercase">
                    </div>
                    <div>
                        <label class="<?= $label ?>"><?= srp2_label_medan()['alamat_kantor'] ?></label>
                        <textarea name="alamat_kantor" rows="1" required class="<?= $isian ?> resize-none"><?= htmlspecialchars($pengajuan_sp2->alamat_kantor) ?></textarea>
                    </div>
                    <div>
                        <label class="<?= $label ?>"><?= srp2_label_medan()['asosiasi'] ?></label>
                        <?php
                        /* Daftarnya DIPINDAH ke srp2_daftar_asosiasi() 14 Agt 2026 -
                           dulu ditulis ulang di sini, dan formulir admin memakai
                           ketik-bebas, jadi satu field yang sama punya dua bentuk.
                           Sekarang satu sumber untuk kedua sisi.

                           Pilihan kosong DITAMBAHKAN sekaligus: select ini `required`
                           tapi tidak punya opsi kosong, sehingga baris yang asosiasinya
                           masih NULL menampilkan "REI" (opsi pertama) seolah-olah itu
                           pilihan pemiliknya - sekali Simpan ditekan, "rei" tersimpan
                           tanpa siapa pun pernah memilihnya. Itu langsung mengotori
                           kolom Asosiasi di direktori publik yang baru. */
                        $this->load->helper('srp2');
                        $asosiasi_kini = trim((string) ($pengajuan_sp2->asosiasi ?? ''));
                        ?>
                        <select name="asosiasi" required class="<?= $isian ?>">
                            <option value="" <?= $asosiasi_kini === '' ? 'selected' : '' ?>>- pilih asosiasi -</option>
                            <?php foreach (srp2_daftar_asosiasi() as $val => $lbl): ?>
                                <option value="<?= $val ?>" <?= $asosiasi_kini === $val ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $label ?>"><?= srp2_label_medan()['no_keanggotaan'] ?></label>
                        <input type="text" name="no_keanggotaan" value="<?= htmlspecialchars($pengajuan_sp2->no_keanggotaan) ?>" required class="<?= $isian ?>">
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-3 dark:border-white/5">
                    <p class="text-sm font-bold text-gray-800 dark:text-white">Kontak Publik</p>
                    <p class="<?= $petunjuk ?>">Ditampilkan di halaman profil pengembang.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="<?= $label ?>"><?= srp2_label_medan()['instagram'] ?></label>
                            <input type="text" name="instagram" value="<?= htmlspecialchars($pengajuan_sp2->instagram ?? '') ?>" placeholder="https://instagram.com/..." class="<?= $isian ?>">
                        </div>
                        <div>
                            <label class="<?= $label ?>"><?= srp2_label_medan()['website'] ?></label>
                            <input type="text" name="website" value="<?= htmlspecialchars($pengajuan_sp2->website ?? '') ?>" placeholder="https://..." class="<?= $isian ?>">
                        </div>
                        <div>
                            <label class="<?= $label ?>"><?= srp2_label_medan()['sosmed_lainnya'] ?></label>
                            <input type="text" name="sosmed_lainnya" value="<?= htmlspecialchars($pengajuan_sp2->sosmed_lainnya ?? '') ?>" placeholder="https://..." class="<?= $isian ?>">
                        </div>
                    </div>
                </div>

                <button type="submit" class="<?= $tombol ?>">
                    <i class="ph ph-floppy-disk"></i> Simpan Data Pengembang
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if (($user->peran ?? '') === 'pengembang' && !isset($pengajuan_sp2)): ?>
        <div class="<?= $kotak ?>">
            <h2 class="<?= $judul ?>">Lengkapi Pengajuan SRP2</h2>
            <p class="mt-2 text-sm text-gray-500 dark:text-brand-muted">Akun pengembang sudah aktif. Lengkapi profil pengajuan sebelum mengunggah dokumen persyaratan.</p>
            <a href="<?= base_url('Pengembang/formulir') ?>" class="<?= $tombol ?> mt-4"><span class="panah-sorot panah-sorot-ikut" aria-hidden="true"><i class="ph ph-caret-right"></i></span> Lengkapi Profil SRP2</a>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-sm flex items-center justify-center px-4">
    <div class="bg-white dark:bg-brand-card rounded-2xl border border-red-200 dark:border-red-500/30 p-6 max-w-md w-full shadow-2xl relative">
        <button type="button" onclick="closeDeleteModal()" class="absolute top-4 right-4 text-gray-400 dark:text-brand-muted hover:text-gray-700 dark:hover:text-white transition-colors">
            <i class="ph ph-x text-xl"></i>
        </button>

        <div class="w-12 h-12 bg-red-100 dark:bg-red-500/10 rounded-full flex items-center justify-center text-red-500 dark:text-red-400 mb-4 mx-auto">
            <i class="ph ph-warning text-2xl"></i>
        </div>

        <h3 class="text-lg font-bold text-center text-gray-900 dark:text-white mb-2">Konfirmasi Hapus Akun</h3>
        <p class="text-sm text-gray-500 dark:text-brand-muted text-center mb-5">
            Tindakan ini sangat berbahaya dan tidak dapat dibatalkan. Ketik <strong class="text-red-600 dark:text-red-400 select-all"><?= $current_username ?></strong> di bawah ini untuk mengonfirmasi.
        </p>

        <form action="<?= base_url('akun/delete') ?>" method="POST" id="deleteForm">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

            <div class="mb-3">
                <input type="text" id="confirmDeleteInput" autocomplete="off" onkeyup="checkDeleteConfirm()" placeholder="Ketik nama akun Anda"
                       class="<?= $isian ?> text-center focus:border-red-500 focus:ring-red-500">
            </div>

            <!-- Ketik-nama cuma friksi UI (dan bisa ditembus siapa pun yang
                 sekadar memakai sesi ini) - bukti kepemilikan yang sebenarnya
                 adalah password, diverifikasi SERVER di Pengaturan::delete_account()
                 (roadmap T5 S13). -->
            <div class="mb-5">
                <input type="password" name="current_password" autocomplete="current-password" placeholder="Password Anda saat ini" required
                       class="<?= $isian ?> focus:border-red-500 focus:ring-red-500">
            </div>

            <button type="submit" id="btnConfirmDelete" disabled
                    class="w-full bg-gray-100 dark:bg-white/5 text-gray-400 dark:text-brand-muted/60 font-bold py-2.5 rounded-lg cursor-not-allowed transition-colors">
                Hapus Akun Saya
            </button>
        </form>
    </div>
</div>

<script>
(() => {
const targetUsername = <?= json_encode($user->nama_pengguna ?? $user->nama ?? $user->email) ?>;

window.openDeleteModal = function () {
    document.getElementById('deleteModal').classList.remove('hidden');
    document.getElementById('confirmDeleteInput').value = '';
    document.getElementById('confirmDeleteInput').focus();
    checkDeleteConfirm();
}

window.closeDeleteModal = function () {
    document.getElementById('deleteModal').classList.add('hidden');
}

window.checkDeleteConfirm = function () {
    const input = document.getElementById('confirmDeleteInput').value;
    const btn = document.getElementById('btnConfirmDelete');

    if (input === targetUsername) {
        btn.disabled = false;
        btn.classList.remove('bg-gray-100', 'dark:bg-white/5', 'text-gray-400', 'dark:text-brand-muted/60', 'cursor-not-allowed');
        btn.classList.add('bg-red-600', 'hover:bg-red-700', 'text-white', 'cursor-pointer');
    } else {
        btn.disabled = true;
        btn.classList.add('bg-gray-100', 'dark:bg-white/5', 'text-gray-400', 'dark:text-brand-muted/60', 'cursor-not-allowed');
        btn.classList.remove('bg-red-600', 'hover:bg-red-700', 'text-white', 'cursor-pointer');
    }
}
})();
</script>
