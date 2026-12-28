<?php
/**
 * Pembantu suite: kode MFA login untuk alamat uji (*.test) atau lingkungan tanpa SMTP_HOST.
 * Di luar production libraries/Otp_login.php menulis kodenya ke application/cache/otp_uji/,
 * bukan mengirim email - pola PERSIS sama dengan kode_otp_uji() di _otp_uji.php, tapi untuk
 * langkah kedua LOGIN (MFA, temuan pentest 28 Des 2026), bukan verifikasi email pendaftaran.
 *
 * Dipakai oleh harness yang login sebagai admin/admin_kabkota/admin_bidang (Auth::PERAN_WAJIB_MFA):
 * sesudah do_login mengembalikan status "mfa_required", kirim kode_mfa_uji($email) ke
 * Auth/do_verifikasi_mfa (field 'kode_mfa') lewat sesi/cookie jar yang sama untuk menyelesaikan login.
 */
function kode_mfa_uji($email) {
    $f = dirname(__DIR__, 2) . '/application/cache/otp_uji/mfa_' . sha1(strtolower($email)) . '.txt';
    return is_file($f) ? trim((string) file_get_contents($f)) : '';
}
