<div class="py-4 sm:py-6 px-1 sm:px-2 relative font-outfit">
    <!-- Header -->
    <div class="text-center mb-10" data-aos="fade-down">
        <h3 class="text-3xl sm:text-4xl font-extrabold text-[color:var(--portal-text)] tracking-tight mb-2">Nggoleki <span class="text-[color:var(--portal-brand)]">Omah</span></h3>
        <p class="text-[color:var(--portal-text-muted)] text-xs">Data real-time dari Sikumbang - Tapera</p>
    </div>

        <div class="border p-6 sm:p-8 rounded-3xl mb-10 shadow-sm bg-[color:var(--portal-bg-card)] border-[color:var(--portal-border)]" data-aos="fade-up" data-aos-delay="100">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end">
                <div class="lg:col-span-3">
                    <label class="block text-[10px] font-bold text-[color:var(--portal-text-muted)] uppercase tracking-widest mb-2"><i class="fa-solid fa-location-dot mr-1.5 text-[color:var(--portal-brand)]"></i> Wilayah</label>
                    <select id="kodeWilayah" onchange="cari_wil()" class="w-full rounded-xl px-4 py-3 text-sm outline-none transition-all bg-[color:var(--portal-btn-bg)] border border-[color:var(--portal-border)] text-[color:var(--portal-text)] focus:border-[color:var(--portal-brand)]">
                        <option value="33">Seluruh Jawa Tengah</option>
                        <?php foreach ($kabupaten_kota_jateng as $kode => $nama): ?>
                        <option value="<?= $kode ?>"><?= $nama ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-[10px] font-bold text-[color:var(--portal-text-muted)] uppercase tracking-widest mb-2"><i class="fa-solid fa-list mr-1.5 text-[color:var(--portal-brand)]"></i> Kategori</label>
                    <select id="searchBy" onchange="cari_wil()" class="w-full rounded-xl px-4 py-3 text-sm outline-none transition-all bg-[color:var(--portal-btn-bg)] border border-[color:var(--portal-border)] text-[color:var(--portal-text)] focus:border-[color:var(--portal-brand)]">
                        <option value="nama-perumahan">Nama Perumahan</option>
                        <option value="nama-pengembang">Nama Pengembang</option>
                        <option value="asosiasi">Asosiasi</option>
                    </select>
                </div>
                <div class="lg:col-span-6">
                    <label class="block text-[10px] font-bold text-[color:var(--portal-text-muted)] uppercase tracking-widest mb-2"><i class="fa-solid fa-magnifying-glass mr-1.5 text-[color:var(--portal-brand)]"></i> Kata Kunci</label>
                    <div class="relative flex items-center">
                        <input id="keyword" onkeyup="cari_wil_ketik()" type="text" placeholder="Masukkan kata kunci..." class="w-full rounded-xl px-4 py-3 pr-12 text-sm outline-none transition-all bg-[color:var(--portal-btn-bg)] border border-[color:var(--portal-border)] text-[color:var(--portal-text)] focus:border-[color:var(--portal-brand)] placeholder-[color:var(--portal-text-muted)]">
                        <button onclick="cari_wil()" class="absolute right-1.5 flex items-center justify-center transition-all w-9 h-9 rounded-lg bg-[color:var(--portal-brand)] text-[color:var(--portal-bg)] hover:opacity-80">
                            <i class="fa-solid fa-magnifying-glass text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-center mt-6 pt-6" style="border-top: 1px solid var(--portal-border);">
                <div class="lg:col-span-3">
                    <label class="block text-[10px] font-bold text-[color:var(--portal-text-muted)] uppercase tracking-widest mb-2"><i class="fa-solid fa-sort mr-1.5 text-[color:var(--portal-brand)]"></i> Urutkan</label>
                    <select id="sort" onchange="cari_wil()" class="w-full rounded-xl px-4 py-2.5 text-sm outline-none transition-all bg-[color:var(--portal-btn-bg)] border border-[color:var(--portal-border)] text-[color:var(--portal-text)] focus:border-[color:var(--portal-brand)]">
                        <option value="terbaru">Terbaru</option>
                        <option value="subsidi-termurah">Harga Terendah</option>
                        <option value="subsidi-tertinggi">Harga Tertinggi</option>
                    </select>
                </div>
                <?php
                /**
                 * DUA TOMBOL, bukan satu toggle (revisi dinas 3 Agt 2026).
                 *
                 * Toggle lamanya bukan cuma kurang jelas - ia BERBOHONG. Ia
                 * mengirim `komersil` saat dimatikan, sementara filter di
                 * `Index::cari_wil()` hanya mengenal `semua` sebagai "jangan
                 * saring", jadi mematikannya menghasilkan daftar yang persis
                 * sama. Orang mengira sudah melihat rumah non-subsidi padahal
                 * tidak pernah. Filternya ikut diperbaiki di commit yang sama
                 * (`Index::saring_status_rumah()`).
                 *
                 * Dua pilihan eksplisit juga menghapus pertanyaan yang tidak
                 * pernah terjawab toggle: "kalau dimatikan, saya melihat SEMUA
                 * rumah atau NON-subsidi saja?"
                 */
                ?>
                <div class="lg:col-span-9 flex lg:justify-end items-center mt-2 lg:mt-0">
                    <div role="radiogroup" aria-label="Jenis rumah"
                         class="inline-flex rounded-xl border border-[color:var(--portal-border)] bg-[color:var(--portal-btn-bg)] p-1">
                        <button type="button" id="btn-subsidi" data-status="subsidi" onclick="pilihStatus('subsidi')"
                                role="radio" aria-checked="true"
                                class="rounded-lg px-4 py-2 text-sm font-bold transition-all bg-[color:var(--portal-brand)] text-[#0a1a1f]">
                            Subsidi
                        </button>
                        <button type="button" id="btn-komersil" data-status="komersil" onclick="pilihStatus('komersil')"
                                role="radio" aria-checked="false"
                                class="rounded-lg px-4 py-2 text-sm font-bold transition-all text-[color:var(--portal-text-muted)]">
                            Non Subsidi
                        </button>
                        <?php
                        /* Butir 2 putaran 2. Mesin penyaringnya SUDAH mengenal
                           `semua` sejak toggle lama diganti dua tombol - yang
                           hilang cuma tombolnya, sehingga tidak ada cara melihat
                           kedua jenis sekaligus. */
                        ?>
                        <button type="button" id="btn-semua" data-status="semua" onclick="pilihStatus('semua')"
                                role="radio" aria-checked="false"
                                class="rounded-lg px-4 py-2 text-sm font-bold transition-all text-[color:var(--portal-text-muted)]">
                            Semua
                        </button>
                    </div>
                </div>
            </div>

            <?php
            /* Butir A2 revisi dinas: dua tombol itu sudah benar, tinggal diberi
               keterangan singkat apa bedanya.

               DEFINISI UMUM, BUKAN KUTIPAN REGULASI - dan itu keputusan user
               10 Agt 2026 sesudah dinas belum sempat mengirim rumusannya.
               Sengaja TANPA ANGKA: batas penghasilan, harga, dan besaran uang
               muka berubah tiap tahun dan berbeda per wilayah. Menuliskannya di
               sini berarti memajang angka yang diam-diam basi, dan warga
               mempercayainya. Kalau dinas kelak mengirim rumusan resmi, ganti
               kalimat di `keteranganStatus` (satu tempat, di bawah). */
            ?>
            <p id="ket-status" aria-live="polite"
               class="mt-3 text-xs leading-relaxed text-[color:var(--portal-text-muted)]">
                Rumah dengan bantuan pembiayaan pemerintah untuk masyarakat berpenghasilan rendah -
                uang muka dan angsuran lebih ringan, dengan syarat batas penghasilan, belum memiliki rumah,
                dan rumahnya wajib dihuni sendiri.
            </p>

            <?php
            /* Pintasan KPR bank - permintaan user 14 Agt 2026.
             *
             * URL diganti ke halaman KPR spesifik tiap bank (permintaan user
             * 21 Agt 2026) - sebelumnya beranda resmi generik, sampai
             * tautan tepatnya diberikan. Ganti nilai `url` di array bawah
             * ini saja, tidak ada tempat lain.
             *
             * ⚠️ Mandiri mengarah ke domain bni.co.id - persis seperti yang
             * diberikan user. Kemungkinan salah tempel (URL BNI dan Mandiri
             * identik), belum dikonfirmasi - lihat pesan ke user.
             *
             * Logo diunduh ke assets/img/ (izin user), BUKAN hotlink ke
             * Wikimedia seperti pages/kpr/simulasi.php - supaya tidak
             * bergantung server luar dan IP pengunjung tidak bocor ke sana.
             * Berkasnya sudah diperiksa bebas <script>/handler.
             *
             * Bank Jateng: berkas logonya diberikan langsung oleh user
             * (21 Agt 2026), disimpan ke assets/img/bank-jateng.png -
             * sebelumnya tanpa logo (tombol teks) karena tidak tersedia di
             * Wikimedia dan mengarang logonya tidak boleh.
             */
            $bank_kpr = [
                ['nama' => 'BTN',         'logo' => 'btn.svg',          'url' => 'https://www.btnproperti.co.id/tools/simulasi-kpr'],
                ['nama' => 'BRI',         'logo' => 'bank-bri.svg',     'url' => 'https://bri.co.id/web/guest/id/bri-kpr'],
                ['nama' => 'BCA',         'logo' => 'bank-bca.svg',     'url' => 'https://rumahsaya.bca.co.id/'],
                ['nama' => 'BNI',         'logo' => 'bank-bni.svg',     'url' => 'https://www.bni.co.id/id-id/individu/pinjaman/bni-griya/bni-griya-kpr-cermat'],
                ['nama' => 'Mandiri',     'logo' => 'bank-mandiri.svg', 'url' => 'https://www.bni.co.id/id-id/individu/pinjaman/bni-griya/bni-griya-kpr-cermat'],
                ['nama' => 'Bank Jateng', 'logo' => 'bank-jateng.png',  'url' => 'https://bankjateng.co.id/personal/produk-layanan/pinjaman/kpr'],
            ];
            ?>
            <div class="mt-6 pt-5" style="border-top: 1px solid var(--portal-border);">
                <p class="text-[10px] font-bold text-[color:var(--portal-text-muted)] uppercase tracking-widest mb-3">
                    <i class="fa-solid fa-building-columns mr-1.5 text-[color:var(--portal-brand)]"></i> Ajukan KPR
                </p>
                <ul class="flex flex-wrap items-center gap-2.5">
                    <?php foreach ($bank_kpr as $bank): ?>
                    <li>
                        <?php /* rel="noopener" wajib bersama target="_blank" - tanpa itu
                                 halaman tujuan bisa menyetir tab ini lewat window.opener. */ ?>
                        <a href="<?= html_escape($bank['url']) ?>" target="_blank" rel="noopener noreferrer"
                           title="Informasi KPR <?= html_escape($bank['nama']) ?> (situs resmi, membuka tab baru)"
                           class="group inline-flex h-11 items-center justify-center rounded-xl border px-4 transition-all hover:-translate-y-0.5"
                           style="background:var(--portal-btn-bg);border-color:var(--portal-border)">
                            <?php if ($bank['logo']): ?>
                                <img src="<?= base_url('assets/img/' . $bank['logo']) ?>"
                                     alt="KPR <?= html_escape($bank['nama']) ?>" loading="lazy"
                                     class="h-5 w-auto max-w-[84px] object-contain opacity-80 transition-opacity group-hover:opacity-100">
                            <?php else: ?>
                                <span class="text-xs font-black text-[color:var(--portal-text)]"><?= html_escape($bank['nama']) ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <p class="mt-2.5 text-[11px] leading-relaxed text-[color:var(--portal-text-muted)]">
                    Menuju situs resmi masing-masing bank. Klinik PKP tidak memproses pengajuan KPR dan
                    tidak berafiliasi dengan bank mana pun - syarat, bunga, dan keputusan sepenuhnya kebijakan bank.
                </p>
            </div>
        </div>

        <?php
        /* #kontrol-halaman pakai kelas sendiri di sini (bukan gabungan
           `hidden`+`flex` Tailwind) - dua utility display Tailwind berebut
           specificity yang urutannya tidak bisa diandalkan, dan jQuery
           show()/hide() juga tidak tahu ini harus balik ke `flex`, bukan
           `block`. 14 Agt 2026: kembali page-based (lihat muatHalaman() di
           bawah) - #temp_rumah sekarang cuma berisi kartu HALAMAN INI SAJA
           langsung dari server, tidak ada lagi wrapper .halaman-data /
           display:none yang perlu disembunyikan client-side. */
        ?>
        <style>
            #kontrol-halaman { display: none; }
            #kontrol-halaman.kontrol-tampil { display: flex; }
        </style>

        <?php
        /* Jangan pasang AOS pada wadah hasil AJAX ini. Layout utama menggulir
           lewat container internal, bukan window, sehingga AOS tidak selalu
           menandai elemen sebagai `aos-animate`. Hasil `/cari_wil` sebenarnya
           sudah masuk ke DOM, tetapi seluruh grid tetap opacity:0 - terutama
           pada browser/profil yang baru pertama membuka halaman. */
        ?>
        <?php $this->load->view('components/cards/rumah_gaya'); // untuk kartu dari cadangan browser ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 sm:gap-5" id="temp_rumah">
            <div class="skeleton h-72"></div>
            <div class="skeleton h-72"></div>
            <div class="skeleton h-72"></div>
            <div class="skeleton h-72"></div>
            <div class="skeleton h-72 hidden xl:block"></div>
        </div>

        <div id="kontrol-halaman" class="w-full items-center justify-center gap-3 sm:gap-4 mt-12" data-aos="zoom-in" data-aos-delay="300">
            <?php
            /* Dua percobaan sebelumnya (opacity-100, lalu border/teks teal
               di rest) belum cukup buat user - permintaannya eksplisit:
               versi AKTIF Sebelumnya harus SAMA PERSIS dengan style
               Berikutnya, bukan cuma "senada". Jadi resep kelasnya sekarang
               DISALIN APA ADANYA dari Berikutnya (bg-[--portal-brand] solid
               + text-[--portal-bg], disabled:opacity-40 buat versi mati) -
               satu-satunya beda tinggal urutan ikon (panah kiri di depan
               teks di sini, panah kanan di belakang teks di Berikutnya) dan
               target onclick-nya. Kalau kelak stylenya diubah lagi, ubah
               DUA tombol ini bersamaan supaya tidak kembali tidak sinkron. */
            ?>
            <button id="btn-prev-page" onclick="gantiHalaman(-1)" disabled
                    class="inline-flex items-center gap-2 px-5 sm:px-8 py-3.5 rounded-full text-xs font-bold tracking-wide transition-all bg-[color:var(--portal-brand)] text-[color:var(--portal-bg)] hover:opacity-80 disabled:opacity-40 disabled:pointer-events-none">
                <i class="fa-solid fa-chevron-left text-sm"></i>
                <span class="hidden sm:inline">Sebelumnya</span>
            </button>
            <span id="label-halaman" class="text-xs font-bold uppercase tracking-widest text-[color:var(--portal-text-muted)] min-w-[120px] text-center">Halaman 1</span>
            <button id="btn-next-page" onclick="gantiHalaman(1)"
                    class="inline-flex items-center gap-2 px-5 sm:px-8 py-3.5 rounded-full text-xs font-bold tracking-wide transition-all bg-[color:var(--portal-brand)] text-[color:var(--portal-bg)] hover:opacity-80 disabled:opacity-40 disabled:pointer-events-none">
                <span class="hidden sm:inline">Berikutnya</span>
                <i class="fa-solid fa-chevron-right text-sm"></i>
            </button>
        </div>


</div>

<script>
/**
 * Pilihan jenis rumah disimpan di satu variabel, bukan dibaca ulang dari DOM.
 * `load_more()` dulu membaca checkbox yang sama - kalau kelak tombolnya
 * berpindah/berganti nama, satu tempat saja yang perlu diperbaiki.
 */
window.statusRumahAktif = 'subsidi';
window.halamanSekarang = 1;

var SKELETON_HALAMAN = `
    <div class="skeleton h-72"></div>
    <div class="skeleton h-72"></div>
    <div class="skeleton h-72"></div>
    <div class="skeleton h-72"></div>
    <div class="skeleton h-72 hidden xl:block"></div>
`;

/* Keterangan A2. Satu tempat saja - kalau dinas mengirim rumusan resminya,
   yang diganti cukup dua kalimat di sini (dan kalimat awal di HTML atas,
   yang sengaja dirender server supaya sudah benar sebelum JS jalan). */
var keteranganStatus = {
    subsidi: 'Rumah dengan bantuan pembiayaan pemerintah untuk masyarakat berpenghasilan rendah - uang muka dan angsuran lebih ringan, dengan syarat batas penghasilan, belum memiliki rumah, dan rumahnya wajib dihuni sendiri.',
    komersil: 'Rumah yang dijual dengan harga pasar tanpa bantuan pemerintah - tidak ada batas penghasilan maupun syarat kepemilikan, pilihan tipe dan lokasi lebih luas, dan angsurannya mengikuti bunga komersial.',
    semua: 'Menampilkan rumah subsidi dan non subsidi sekaligus, tanpa disaring.'
};

function pilihStatus(status) {
    if (window.statusRumahAktif === status) { return; }
    window.statusRumahAktif = status;

    var ket = document.getElementById('ket-status');
    if (ket && keteranganStatus[status]) { ket.textContent = keteranganStatus[status]; }

    ['subsidi', 'komersil', 'semua'].forEach(function (s) {
        var btn = document.getElementById('btn-' + s);
        if (!btn) { return; }
        var aktif = (s === status);
        btn.setAttribute('aria-checked', aktif ? 'true' : 'false');
        btn.classList.toggle('bg-[color:var(--portal-brand)]', aktif);
        btn.classList.toggle('text-[#0a1a1f]', aktif);
        btn.classList.toggle('text-[color:var(--portal-text-muted)]', !aktif);
    });

    cari_wil();
}

/* Ukuran halaman - SATU-SATUNYA tempat JS baca angka ini adalah dari server
   (Index::HALAMAN_UKURAN lewat $halaman_ukuran), bukan diketik ulang di sini -
   supaya tidak bisa diam-diam tidak sinkron dengan apa yang server benarkan
   ke `array_slice` di Index::lokasi_tersaring(). */
var HALAMAN_UKURAN = <?= (int) $halaman_ukuran ?>;

/**
 * CADANGAN LEWAT BROWSER (1 Des 2026). WAF SIKUMBANG menolak IP server
 * production (HTTP 200 berisi HTML "Request Rejected"), padahal pengunjung tidak
 * diblokir dan API-nya sendiri mengizinkan dipanggil dari situs lain
 * (Access-Control-Allow-Origin: *, foto Cross-Origin-Resource-Policy: cross-origin).
 * Begitu server membalas penanda gagal-jaringan, halaman yang sama diambil
 * langsung oleh browser pengunjung. Jalur server tetap dicoba lebih dulu, jadi
 * begitu blokirnya dibuka, cache server otomatis kembali dipakai.
 *
 * Saringan dan pemotongannya MENIRU Index::lokasi_tersaring() dan
 * saring_status_rumah(); ubah keduanya bersamaan. Markup kartunya meniru
 * components/cards/rumah.php. Semua teks dari SIKUMBANG di-escape (esc()).
 */
var SIK_ASAL = 'https://sikumbang.tapera.go.id';
var SIK_BONGKAH = <?= (int) $sik_bongkah ?>;
var SIK_MAKS_BONGKAH = <?= (int) $sik_maks_bongkah ?>;
var FOTO_CADANGAN = '<?= base_url('assets/img/default-placeholder.svg') ?>';
var bongkahLangsung = {}; // url -> Promise baris; ponytail: hidup selama halaman terbuka, tanpa batas ukuran

function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function ambilBongkahLangsung(p, i) {
    var url = SIK_ASAL + '/ajax/lokasi/search?' + new URLSearchParams({
        kodeWilayah: p.kodeWilayah, keyword: p.keyword, searchBy: p.searchBy,
        sort: p.sort, limit: SIK_BONGKAH, page: i
    }).toString();
    if (!bongkahLangsung[url]) {
        bongkahLangsung[url] = fetch(url, { credentials: 'omit' })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
            .then(function (j) { if (!j || !Array.isArray(j.data)) { throw new Error('bukan daftar'); } return j.data; });
        bongkahLangsung[url].catch(function () { delete bongkahLangsung[url]; }); // gagal tidak disimpan
    }
    return bongkahLangsung[url];
}

function punyaSubsidi(row) {
    return Array.isArray(row.tipeRumah) && row.tipeRumah.some(function (t) {
        return t && typeof t.status === 'string' && t.status.toLowerCase() === 'subsidi';
    });
}

async function lokasiTersaringLangsung(p) {
    var butuh = p.page * p.limit, cocok = [];
    for (var i = 1; i <= SIK_MAKS_BONGKAH; i++) {
        var baris = await ambilBongkahLangsung(p, i);
        if (!baris.length) { break; }
        cocok = cocok.concat(p.status === 'semua' ? baris : baris.filter(function (r) {
            return p.status === 'komersil' ? !punyaSubsidi(r) : punyaSubsidi(r);
        }));
        if (baris.length < SIK_BONGKAH || cocok.length >= butuh) { break; }
    }
    return cocok.slice((p.page - 1) * p.limit, p.page * p.limit);
}

// Bentuk yang sama dengan sikumbang_foto_path(): hanya berkas gambar di bawah /public/ milik SIKUMBANG.
function fotoLangsung(row) {
    var u = Array.isArray(row.foto) ? String(row.foto[0] || '') : '';
    return /^https:\/\/sikumbang\.tapera\.go\.id\/public(?:\/[A-Za-z0-9][A-Za-z0-9_-]*){1,8}\.(?:jpe?g|png|webp|gif)$/i.test(u) ? u : FOTO_CADANGAN;
}

function kartuLangsung(row) {
    var tipe = Array.isArray(row.tipeRumah) && row.tipeRumah[0] ? row.tipeRumah[0] : {};
    var w = row.wilayah || {}, peng = row.pengembang || {};
    var nama = esc(row.namaPerumahan), foto = esc(fotoLangsung(row));
    var gagalFoto = ' onerror="this.onerror=null;this.src=\'' + esc(FOTO_CADANGAN) + '\'"';
    var status = typeof tipe.status === 'string' ? (tipe.status.toLowerCase() === 'komersil' ? 'Non Subsidi' : tipe.status) : '';
    var spek = tipe.luasBangunan != null ?
        '<div class="flex items-center justify-between gap-2 mb-4 bg-[color:var(--portal-bg)]/50 border rounded-xl px-3 py-2" style="border-color: var(--portal-border);">'
        + '<div class="flex items-center gap-1.5 text-[color:var(--portal-text-muted)] text-[10px] font-semibold"><i class="fa-solid fa-ruler-combined text-[color:var(--portal-brand)]"></i>' + esc(tipe.luasBangunan) + '/' + esc(tipe.luasTanah) + '</div>'
        + '<div class="flex items-center gap-1.5 text-[color:var(--portal-text-muted)] text-[10px] font-semibold"><i class="fa-solid fa-bed text-[color:var(--portal-brand)]"></i>' + esc(tipe.kamarTidur) + '</div>'
        + '<div class="flex items-center gap-1.5 text-[color:var(--portal-text-muted)] text-[10px] font-semibold"><i class="fa-solid fa-bath text-[color:var(--portal-brand)]"></i>' + esc(tipe.kamarMandi) + '</div>'
        + '</div>' : '';
    var harga = tipe.harga != null ?
        '<span class="text-[color:var(--portal-brand)] text-base font-extrabold block tracking-tight">Rp ' + esc(Number(tipe.harga).toLocaleString('id-ID', { maximumFractionDigits: 0 })) + '</span>' : '';
    // detail_perum kita ikut terblokir, jadi tautan cadangan ke halaman resmi SIKUMBANG.
    var detail = SIK_ASAL + '/lokasi-perumahan/' + encodeURIComponent(String(row.idLokasi || ''));

    return '<div class="group bg-[color:var(--portal-bg-card)] border border-[color:var(--portal-border)] hover:border-[color:var(--portal-brand)] p-4 flex flex-col justify-between transition-all duration-300 h-full shadow-lg relative perum-card-hover" style="border-radius: 20px;">'
        + '<div class="relative w-full h-44 mb-4"><div class="absolute inset-0 w-full h-44 hover-scale-img-box bg-[color:var(--portal-bg)] border overflow-hidden" style="border-radius: 16px; border-color: var(--portal-border);">'
        + (status ? '<span class="hover-scale-badge absolute top-2.5 left-2.5 z-20 bg-[color:var(--portal-brand)] text-[color:var(--portal-bg)] text-[9px] font-bold px-2 py-1 rounded-md shadow-sm tracking-widest uppercase">' + esc(status) + '</span>' : '')
        + '<img src="' + foto + '" class="w-full h-full object-cover transition-transform duration-500" alt="' + nama + '" loading="lazy"' + gagalFoto + '>'
        + '<div class="absolute inset-0 bg-gradient-to-t from-[color:var(--portal-bg)]/70 via-transparent to-transparent opacity-60 pointer-events-none"></div>'
        + '<div class="hover-scale-overlay absolute inset-0 z-30 p-1 flex items-center justify-center pointer-events-none"><img src="' + foto + '" class="w-full h-full object-contain" alt="' + nama + '" loading="lazy"' + gagalFoto + '></div>'
        + '</div></div>'
        + '<div class="flex-grow flex flex-col">'
        + '<h4 class="text-[color:var(--portal-text)] font-bold text-lg mb-1.5 group-hover:text-[color:var(--portal-brand)] transition-colors line-clamp-1">' + nama + '</h4>'
        + '<p class="text-[color:var(--portal-text-muted)] text-[10px] uppercase tracking-wide mb-1 flex items-center gap-1.5"><i class="fa-solid fa-location-dot text-[color:var(--portal-brand)] w-3 text-center"></i><span class="truncate">' + esc(w.kabupaten) + ', ' + esc(w.provinsi) + '</span></p>'
        + '<p class="text-[color:var(--portal-text-muted)] text-[10px] uppercase tracking-wide mb-3 flex items-center gap-1.5"><i class="fa-solid fa-building text-[color:var(--portal-brand)] w-3 text-center"></i><span class="truncate">' + esc(peng.nama) + '</span></p>'
        + spek + '</div>'
        + '<div class="flex justify-between items-center mt-auto pt-1"><div><span class="text-[color:var(--portal-text-muted)] text-[8px] uppercase tracking-widest block mb-0.5">Mulai dari</span>' + harga + '</div>'
        + '<a href="' + esc(detail) + '" target="_blank" rel="noopener" title="Buka di SIKUMBANG" class="bg-[#1a3d45] hover:bg-[color:var(--portal-brand)] text-[color:var(--portal-brand)] hover:text-[color:var(--portal-bg)] w-9 h-9 rounded-lg flex items-center justify-center transition-all flex-shrink-0 group/btn z-10 relative"><i class="fa-solid fa-arrow-right text-xs group-hover/btn:-rotate-45 transition-transform duration-300"></i></a>'
        + '</div></div>';
}

var KOSONG_HTML = '<div class="col-span-1 md:col-span-3"><div class="bg-[color:var(--portal-bg-card)] border border-[#1a3d45] p-8 text-center" style="border-radius: 20px;">'
    + '<i class="fa-solid fa-house-circle-exclamation text-4xl text-[color:var(--portal-brand)] mb-4 opacity-50"></i>'
    + '<h4 class="text-[color:var(--portal-text)] text-lg font-bold mb-2">Data Tidak Ditemukan</h4>'
    + '<p class="text-[color:var(--portal-text-muted)] text-sm">Silakan masukkan kata kunci atau pilih wilayah lain untuk mencari data perumahan.</p></div></div>';

/**
 * SATU HALAMAN per permintaan (kembali ke pola ini 14 Agt 2026 - lihat
 * komentar Index::cari_wil() untuk alasannya: "fetch semua sekaligus" yang
 * sempat dipakai 13 Agt terbukti lambat di lingkungan dengan Apache/koneksi
 * lambat mengirim payload besar - satu pencarian bisa mengirim 2+ MB HTML
 * dan terlihat macet beberapa detik sebelum kartu muncul).
 *
 * `window.halamanSekarang` hanya diperbarui saat FETCH BERHASIL, sehingga
 * kegagalan otomatis jadi "coba lagi" - klik Berikutnya sesudah gagal
 * meminta ULANG halaman yang sama, bukan melompatinya.
 */
var giliranMuat = 0; // balasan permintaan yang sudah disusul pilihan baru dibuang

function tampilkanHalaman(html, jumlah, halaman, gulirKeAtas) {
    window.halamanSekarang = halaman;
    jQuery('#temp_rumah').html(html);
    jQuery('#kontrol-halaman').toggleClass('kontrol-tampil', halaman > 1 || jumlah >= HALAMAN_UKURAN);
    jQuery('#label-halaman').text('Halaman ' + halaman);
    jQuery('#btn-prev-page').prop('disabled', halaman <= 1);
    // Kurang dari HALAMAN_UKURAN berarti sumbernya sudah habis di
    // halaman ini - konsisten dengan cara Index::lokasi_tersaring()
    // menandai "habis" di server.
    jQuery('#btn-next-page').prop('disabled', jumlah < HALAMAN_UKURAN);

    if (gulirKeAtas) {
        document.getElementById('temp_rumah').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function tampilkanGagal(html, halaman) {
    jQuery('#temp_rumah').html(html);
    jQuery('#btn-prev-page').prop('disabled', halaman <= 1);
    jQuery('#btn-next-page').prop('disabled', false);
}

function muatLangsung(p, giliran, gulirKeAtas, htmlGagal) {
    lokasiTersaringLangsung(p).then(function (baris) {
        if (giliran !== giliranMuat) { return; }
        tampilkanHalaman(baris.length ? baris.map(kartuLangsung).join('') : KOSONG_HTML, baris.length, p.page, gulirKeAtas);
    }).catch(function () {
        if (giliran === giliranMuat) { tampilkanGagal(htmlGagal, p.page); }
    });
}

function muatHalaman(halaman, gulirKeAtas) {
    var p = {
        keyword: document.getElementById('keyword').value,
        kodeWilayah: document.getElementById('kodeWilayah').value,
        sort: document.getElementById('sort').value,
        searchBy: document.getElementById('searchBy').value,
        status: window.statusRumahAktif || 'subsidi',
        page: halaman,
        limit: HALAMAN_UKURAN
    };
    var giliran = ++giliranMuat;

    jQuery('#btn-prev-page, #btn-next-page').prop('disabled', true);
    jQuery('#temp_rumah').html(SKELETON_HALAMAN);

    $.ajax({
        url: '<?= base_url('cari_wil') ?>?kodeWilayah='+encodeURIComponent(p.kodeWilayah)+'&keyword='+encodeURIComponent(p.keyword)+'&searchBy='+encodeURIComponent(p.searchBy)+'&sort='+encodeURIComponent(p.sort)+'&status_rumah='+p.status+'&page='+halaman+'&limit='+HALAMAN_UKURAN,
        // Server mengirim Cache-Control: no-store. Jangan gunakan cache:false
        // karena jQuery menambahkan parameter '_' yang ditolak validasi input.
        cache: true,
        success: function(response) {
            if (giliran !== giliranMuat) { return; }
            // Gagal jaringan dibedakan dari halaman yang memang kosong -
            // lihat komentar penanda ini di Index::cari_wil(). Gagal = coba
            // langsung dari browser; pesan server dipakai bila itu pun gagal.
            if (response.indexOf('<!-- gagal-jaringan -->') !== -1) {
                muatLangsung(p, giliran, gulirKeAtas, response);
                return;
            }

            var cocok = response.match(/<!--\s*jumlah:(\d+)\s*-->/);
            tampilkanHalaman(response, cocok ? parseInt(cocok[1], 10) : 0, halaman, gulirKeAtas);
        },
        error: function() {
            if (giliran !== giliranMuat) { return; }
            muatLangsung(p, giliran, gulirKeAtas, '<p class="col-span-full py-10 text-center text-sm text-[color:var(--portal-text-muted)]">Data rumah gagal dimuat. Silakan coba lagi.</p>');
        }
    });
}

function gantiHalaman(delta) {
    var target = window.halamanSekarang + delta;
    if (target < 1) { return; }
    muatHalaman(target, true);
}

/**
 * Peredam ketikan. Kotak keyword WAJIB lewat sini, JANGAN memanggil cari_wil()
 * langsung dari onkeyup.
 *
 * Sebelum ini `onkeyup="cari_wil()"` menembakkan SATU request penuh per KETUKAN
 * TOMBOL. Dihitung di browser sungguhan dengan membungkus jQuery.ajax, bukan
 * dibaca dari kode: mengetik "semarang" mengirim DELAPAN request, satu untuk
 * tiap potongan kata ('s', 'se', 'sem', ... 'semarang'). Tujuh di antaranya
 * untuk kata yang belum selesai diketik, jadi hasilnya pun dibuang.
 *
 * Ongkos tiap request itu satu koneksi MySQL plus sampai lima panggilan API
 * SIKUMBANG (Index::SIK_MAKS_BONGKAH). Basis data production dibatasi hosting
 * pada `max_connections_per_hour = 500`; begitu jatah itu habis, SETIAP halaman
 * membalas "Unable to connect to the database" sampai jam berikutnya berganti.
 * Sudah terjadi: log server mencatat nol galat koneksi 10 dan 11 Agt, lalu
 * 7.623 galat 12 Agt dan 4.277 galat 13 Agt, dengan pola khas delapan percobaan
 * koneksi dalam DETIK YANG SAMA - persis sepanjang kata yang diketik.
 *
 * Diukur: satu permintaan PHP = tepat satu koneksi MySQL. Aset statis dan
 * halaman 404 nol koneksi, jadi pemindai bot di log bukan penyebabnya.
 *
 * Pindah ke pagination page-based (commit a25e745) TIDAK menghapus masalah ini.
 * Yang berubah cuma berapa kartu yang dikirim balik; jumlah request tetap satu
 * per ketukan, dan pengambilan dari SIKUMBANG tetap sampai lima bongkahan.
 *
 * 400 ms dipilih karena lebih panjang dari jeda antar ketukan pengetik cepat
 * (sekitar 150 sampai 250 ms) tapi masih terasa seketika. Ketiga dropdown
 * sengaja TETAP memanggil cari_wil() langsung: satu perubahan pilihan memang
 * satu niat mencari, bukan rentetan.
 */
var jedaKetik = null;
function cari_wil_ketik() {
    clearTimeout(jedaKetik);
    jedaKetik = setTimeout(cari_wil, 400);
}

function cari_wil() {
    muatHalaman(1, false);
}

document.addEventListener('DOMContentLoaded', function () {
    cari_wil();
});
</script>
