<?php
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/skz_helper.php';
require_auth();

$conn = db();
ensure_skz_table($conn);

$logoUrl = get_skz_logo_url();
$alamatKantor = get_setting('skz_alamat_kantor', 'Jl. Hasanuddin No. 01 Kelurahan Bugis Kec. Sumbawa');
$telpKantor = get_setting('skz_telepon_kantor', '082 342 569 646');
$publicUrl = base_url('skz_online_baznas.php');
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=4&data=' . rawurlencode($publicUrl);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Pengajuan SKZ &amp; BSZIS Online - BAZNAS Kabupaten Sumbawa</title>
    <link rel="stylesheet" href="<?= asset('adminlte/plugins/fontawesome-free/css/all.min.css') ?>">
    <style>
        @page {
            size: A4 portrait;
            margin: 9mm 14mm 9mm 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #e9ecef;
            color: #1f2937;
            margin: 0;
            padding: 20px 0 40px;
            font-size: 9.5pt;
            line-height: 1.35;
        }
        .no-print-bar {
            max-width: 210mm;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
            border: 1px solid #b8b8b8;
            border-radius: 6px;
            padding: 10px 16px;
        }
        .btn-tool {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #0d9f4f;
            background: #0d9f4f;
            color: #ffffff;
        }
        .btn-tool-outline {
            background: #ffffff;
            color: #374151;
            border-color: #9ca3af;
        }
        .sheet {
            width: 210mm;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #b8b8b8;
            padding: 10mm 14mm;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .kop-header {
            display: flex;
            align-items: center;
            border-bottom: 2.5px solid #0d9f4f;
            padding-bottom: 7px;
            margin-bottom: 10px;
        }
        .kop-header img {
            height: 50px;
            width: auto;
            margin-right: 12px;
            object-fit: contain;
        }
        .kop-title {
            flex: 1;
        }
        .kop-title h1 {
            margin: 0;
            font-size: 13.5pt;
            color: #0d9f4f;
            letter-spacing: 0.2px;
        }
        .kop-title p {
            margin: 2px 0 0;
            font-size: 8.8pt;
            color: #4b5563;
        }
        .hero-banner {
            background: #f0f7f3;
            border: 1.5px solid #0d9f4f;
            border-radius: 6px;
            padding: 9px 13px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .hero-text h2 {
            margin: 0 0 3px;
            font-size: 11.8pt;
            color: #065f46;
        }
        .hero-text p {
            margin: 0 0 6px;
            font-size: 9pt;
            color: #374151;
        }
        .url-pill {
            display: inline-block;
            background: #ffffff;
            border: 1px dashed #0d9f4f;
            color: #0d9f4f;
            font-weight: bold;
            font-size: 9.5pt;
            padding: 4px 8px;
            border-radius: 4px;
            word-break: break-all;
        }
        .qr-box {
            text-align: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 5px;
            flex-shrink: 0;
        }
        .qr-box img {
            width: 80px;
            height: 80px;
            display: block;
        }
        .qr-box span {
            display: block;
            font-size: 7.2pt;
            font-weight: bold;
            color: #374151;
            margin-top: 2px;
        }
        .section-heading {
            font-size: 10.5pt;
            font-weight: bold;
            color: #111827;
            border-left: 4px solid #0d9f4f;
            padding-left: 8px;
            margin: 0 0 7px;
        }
        .steps-list {
            list-style: none;
            margin: 0 0 9px;
            padding: 0;
        }
        .steps-list li {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            padding: 6px 9px;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            margin-bottom: 5px;
            background: #ffffff;
        }
        .step-num {
            width: 21px;
            height: 21px;
            border-radius: 50%;
            background: #0d9f4f;
            color: #ffffff;
            font-weight: bold;
            font-size: 9pt;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .step-body strong {
            display: block;
            font-size: 9.5pt;
            color: #111827;
            margin-bottom: 1px;
        }
        .step-body p {
            margin: 0;
            font-size: 8.7pt;
            color: #374151;
        }
        .info-grid {
            display: flex;
            gap: 10px;
            margin-bottom: 8px;
        }
        .info-card {
            flex: 1;
            border: 1px solid #d1d5db;
            border-radius: 5px;
            padding: 7px 10px;
            background: #f9fafb;
        }
        .info-card h4 {
            margin: 0 0 3px;
            font-size: 9.2pt;
            color: #0d9f4f;
        }
        .info-card ul {
            margin: 0;
            padding-left: 15px;
            font-size: 8.4pt;
            color: #374151;
        }
        .footer-note {
            border-top: 1px solid #d1d5db;
            padding-top: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 8.3pt;
            color: #4b5563;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar {
                display: none !important;
            }
            .sheet {
                width: 100%;
                min-height: auto;
                border: none;
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>

<div class="no-print-bar">
    <div style="font-size: 13px; color: #374151;">
        <i class="fas fa-info-circle text-success"></i> Gunakan tombol di kanan untuk mencetak langsung atau memilih <strong>Save as PDF</strong>.
    </div>
    <div style="display: flex; gap: 8px;">
        <button type="button" class="btn-tool btn-tool-outline" onclick="window.close()">Tutup</button>
        <button type="button" class="btn-tool" onclick="window.print()">
            <i class="fas fa-print"></i> Cetak / Simpan PDF
        </button>
    </div>
</div>

<div class="sheet">
    <!-- Kop Surat -->
    <div class="kop-header">
        <img src="<?= clean($logoUrl) ?>" alt="Logo BAZNAS">
        <div class="kop-title">
            <h1>BADAN AMIL ZAKAT NASIONAL (BAZNAS) KABUPATEN SUMBAWA</h1>
            <p><?= clean($alamatKantor) ?> &bull; Telp/WhatsApp: <?= clean($telpKantor) ?></p>
        </div>
    </div>

    <!-- Banner Utama + QR Code -->
    <div class="hero-banner">
        <div class="hero-text">
            <h2>PANDUAN PENGAJUAN SKZ &amp; BSZIS SECARA ONLINE</h2>
            <p>Kini rekanan/penyedia barang dan jasa dapat mengajukan <strong>Surat Ketetapan Zakat (SKZ)</strong> dan <strong>Bukti Setoran ZIS (BSZIS)</strong> secara online dari kantor/rumah tanpa antre.</p>
            <div class="url-pill"><?= clean($publicUrl) ?></div>
        </div>
        <div class="qr-box">
            <img src="<?= clean($qrUrl) ?>" alt="QR Code SKZ Online" onerror="this.style.display='none'">
            <span>SCAN DI SINI</span>
        </div>
    </div>

    <!-- Langkah-langkah -->
    <h3 class="section-heading">LANGKAH-LANGKAH PENGAJUAN ONLINE</h3>
    <ol class="steps-list">
        <li>
            <div class="step-num">1</div>
            <div class="step-body">
                <strong>Buka Portal Layanan SKZ Online (Tanpa Login)</strong>
                <p>Scan QR Code di atas atau akses alamat <strong><?= clean($publicUrl) ?></strong> melalui HP/Laptop pada tab <em>Ajukan Permohonan SKZ</em>.</p>
            </div>
        </li>
        <li>
            <div class="step-num">2</div>
            <div class="step-body">
                <strong>Isi Data Perusahaan, Paket Pekerjaan &amp; Nilai Kontrak</strong>
                <p>Lengkapi Nama Badan Usaha (CV/PT), Nama Penyetor, No. WhatsApp aktif, Dinas Pemberi Kerja, Nama Paket, dan Nilai Kontrak. Sistem akan menghitung estimasi laba &amp; kewajiban ZIS (2,5%) secara otomatis.</p>
            </div>
        </li>
        <li>
            <div class="step-num">3</div>
            <div class="step-body">
                <strong>Pilih Metode Pembayaran &amp; Unggah Dokumen Pendukung</strong>
                <p><strong>Transfer / Non-Tunai:</strong> Wajib mengunggah foto/PDF Bukti Transfer (maks. 5 MB).<br>
                   <strong>Tunai ke Kasir BAZNAS:</strong> Unggah dokumen bersifat opsional (berkas fisik dapat dibawa saat penyetoran di kasir).</p>
            </div>
        </li>
        <li>
            <div class="step-num">4</div>
            <div class="step-body">
                <strong>Kirim Permohonan &amp; Simpan Nomor Registrasi Unik</strong>
                <p>Setelah dikirim, sistem menerbitkan <strong>Nomor Registrasi Unik</strong> (contoh: <code>REG-2612-XXXX</code>). Klik <em>Simpan Gambar (PNG)</em> atau catat kode tersebut untuk pengecekan dan konfirmasi ke Staf BAZNAS.</p>
            </div>
        </li>
        <li>
            <div class="step-num">5</div>
            <div class="step-body">
                <strong>Verifikasi Oleh Staf BAZNAS &amp; Cek Status</strong>
                <p>Staf BAZNAS memverifikasi kelengkapan berkas. Anda dapat memantau status pengajuan kapan saja melalui tab <em>Cek Status &amp; Arsip</em> menggunakan Nomor Registrasi Unik.</p>
            </div>
        </li>
        <li>
            <div class="step-num">6</div>
            <div class="step-body">
                <strong>Pencetakan Dokumen &amp; Penyerahan Arsip Resmi</strong>
                <p>Setelah berstatus <strong>Disetujui</strong>, dokumen SKZ &amp; BSZIS dicetak oleh staf BAZNAS (atau cetak mandiri apabila diberi <em>Kode Token Sekali Pakai</em> oleh staf, lalu wajib mengunggah kembali scan dokumen yang sudah bertanda tangan &amp; stempel perusahaan pada menu <em>Upload Arsip</em>).</p>
            </div>
        </li>
    </ol>

    <!-- Catatan Ringkas -->
    <div class="info-grid">
        <div class="info-card">
            <h4><i class="fas fa-check-circle"></i> Keuntungan Pengajuan Online</h4>
            <ul>
                <li>Proses verifikasi di kantor jauh lebih cepat.</li>
                <li>Menghindari kesalahan ketik nama perusahaan/paket.</li>
                <li>Status pengajuan dapat dipantau secara real-time.</li>
            </ul>
        </div>
        <div class="info-card">
            <h4><i class="fas fa-headset"></i> Layanan Informasi &amp; Bantuan</h4>
            <ul>
                <li>WhatsApp / Telp BAZNAS: <strong><?= clean($telpKantor) ?></strong></li>
                <li>Alamat: <?= clean($alamatKantor) ?></li>
                <li>Jam Layanan: Senin - Jumat (Jam Kerja)</li>
            </ul>
        </div>
    </div>

    <div class="footer-note">
        <span>Dokumen resmi sosialisasi layanan digital — BAZNAS Kabupaten Sumbawa</span>
        <span>Dicetak pada: <?= date('d/m/Y') ?></span>
    </div>
</div>

</body>
</html>
