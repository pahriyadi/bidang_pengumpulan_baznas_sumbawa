<?php
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/skz_helper.php';
ensure_session_started();

$conn = db();
ensure_skz_table($conn);

$appName = get_setting('app_name', 'SIM Pengumpulan ZIS');
$skzProfitPercent = (float)get_setting('skz_default_profit_percent', '6.00');
if ($skzProfitPercent <= 0) {
    $skzProfitPercent = 6.00;
}
$skzZisPercent = 2.50;
$skzAlamat = get_setting('skz_alamat_kantor', 'Jl. Hasanuddin No. 01 Kelurahan Bugis Kec. Sumbawa');
$skzTelp = get_setting('skz_telepon_kantor', '082 342 569 646');
$skzRekeningTransfer = get_setting('skz_rekening_transfer', '');
$skzQrisUrl = get_skz_qris_url();
$logoUrl = get_skz_logo_url();

// Ambil referensi untuk dropdown form
$dinasList = $conn->query("SELECT u.id, u.nama_upz FROM upz u LEFT JOIN kategori_upz k ON u.id_kategori_upz = k.id WHERE k.nama_kategori LIKE '%Dinas%' OR k.nama_kategori LIKE '%Instansi%' OR k.nama_kategori LIKE '%OPD%' OR u.nama_upz LIKE 'Dinas%' OR u.nama_upz LIKE 'Badan%' OR u.nama_upz LIKE 'Bagian%' OR u.nama_upz LIKE 'Kecamatan%' OR u.nama_upz LIKE 'RSUD%' ORDER BY u.nama_upz ASC")->fetch_all(MYSQLI_ASSOC);
if (empty($dinasList)) {
    $dinasList = $conn->query("SELECT id, nama_upz FROM upz ORDER BY nama_upz ASC")->fetch_all(MYSQLI_ASSOC);
}
$allUpzList = $conn->query("SELECT id, nama_upz FROM upz ORDER BY nama_upz ASC")->fetch_all(MYSQLI_ASSOC);
$upzMapById = [];
foreach ($allUpzList as $uRow) {
    $upzMapById[(int)$uRow['id']] = $uRow['nama_upz'];
}
$defaultBuKategoriId = null;
$qKatBu = $conn->query("SELECT id FROM kategori_upz WHERE LOWER(nama_kategori) LIKE '%badan usaha%' OR LOWER(nama_kategori) LIKE '%perusahaan%' OR LOWER(nama_kategori) LIKE '%swasta%' LIMIT 1");
if ($qKatBu && $rKat = $qKatBu->fetch_assoc()) {
    $defaultBuKategoriId = (int)$rKat['id'];
}
$jenisList = get_jenis_pembayaran_list();
$metodeList = get_metode_pembayaran_list();

$activeTab = ($_GET['tab'] ?? 'ajukan') === 'cek' ? 'cek' : 'ajukan';
$regQuery = strtoupper(trim($_GET['reg'] ?? $_POST['reg_search'] ?? ''));
$tokenInput = strtoupper(trim($_GET['token'] ?? $_POST['token_input'] ?? ''));

$errors = [];
$successReg = $_GET['success_reg'] ?? '';
$archiveSuccess = '';
$submittedData = null;

// Jika ada success_reg di URL, ambil ringkasan datanya
if ($successReg !== '') {
    $st = $conn->prepare("SELECT * FROM surat_ketetapan_zakat WHERE kode_registrasi = ? LIMIT 1");
    $st->bind_param('s', $successReg);
    $st->execute();
    $submittedData = $st->get_result()->fetch_assoc();
    $st->close();
}

// Handle POST: Pengajuan Baru atau Upload Arsip
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = $_POST['form_action'] ?? 'submit_permohonan';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } elseif (!empty($_POST['website_url'] ?? '')) {
        // Honeypot anti-spam
        $errors[] = 'Permintaan tidak valid.';
    } elseif ($formAction === 'submit_permohonan') {
        $activeTab = 'ajukan';
        $alamatBadanUsaha = trim($_POST['alamat_badan_usaha'] ?? '');
        $namaPenyetor = trim($_POST['nama_penyetor'] ?? '');
        $noHp = trim($_POST['no_hp_pemohon'] ?? '');
        $dinasInput = trim($_POST['dinas_instansi'] ?? '');

        // Baca multiple item pengada, paket pekerjaan & nilai kontrak
        $buIdArr = $_POST['id_upz_badan_usaha_items'] ?? null;
        $buBaruFlagArr = $_POST['is_bu_baru_flags'] ?? [];
        $buBaruNamaArr = $_POST['nama_badan_usaha_baru_items'] ?? [];
        $paketArr = $_POST['paket_pekerjaan_items'] ?? null;
        $kontrakArr = $_POST['nilai_kontrak_items'] ?? null;
        $itemsToSave = [];
        $nilaiKontrak = 0.0;
        $estimasiKeuntungan = 0.0;
        $nilaiZis = 0.0;

        if (is_array($paketArr)) {
            $rowCount = count($paketArr);
            for ($idx = 0; $idx < $rowCount; $idx++) {
                $isBuBaru = (($buBaruFlagArr[$idx] ?? '0') === '1');
                $buBaruNama = trim((string)($buBaruNamaArr[$idx] ?? ''));
                $buSelectedId = is_array($buIdArr) ? (int)($buIdArr[$idx] ?? 0) : 0;

                $itemBuId = null;
                $buItem = '';
                if ($isBuBaru) {
                    $buItem = $buBaruNama;
                    if ($buItem !== '') {
                        // Cek apakah sudah ada di master UPZ agar tidak duplikat
                        $chkU = $conn->prepare("SELECT id, nama_upz FROM upz WHERE LOWER(nama_upz) = LOWER(?) LIMIT 1");
                        $chkU->bind_param('s', $buItem);
                        $chkU->execute();
                        $existingU = $chkU->get_result()->fetch_assoc();
                        $chkU->close();
                        if ($existingU) {
                            $itemBuId = (int)$existingU['id'];
                            $buItem = $existingU['nama_upz'];
                        } else {
                            $insU = $conn->prepare("INSERT INTO upz (nama_upz, id_kategori_upz) VALUES (?, ?)");
                            if ($insU) {
                                $insU->bind_param('si', $buItem, $defaultBuKategoriId);
                                if ($insU->execute()) {
                                    $itemBuId = $conn->insert_id;
                                }
                                $insU->close();
                            }
                        }
                    }
                } elseif ($buSelectedId > 0 && isset($upzMapById[$buSelectedId])) {
                    $itemBuId = $buSelectedId;
                    $buItem = $upzMapById[$buSelectedId];
                }

                $uraianItem = trim((string)($paketArr[$idx] ?? ''));
                $kClean = preg_replace('/[^0-9]/', '', (string)($kontrakArr[$idx] ?? '0'));
                $kVal = (float)$kClean;
                if ($buItem === '' && $uraianItem === '' && $kVal <= 0) {
                    continue;
                }
                if ($buItem === '') {
                    $errors[] = 'Nama Badan Usaha / Pengada pada baris #' . ($idx + 1) . ' wajib dipilih atau diisi.';
                }
                if ($uraianItem === '') {
                    $errors[] = 'Uraian Paket Pekerjaan pada baris #' . ($idx + 1) . ' wajib diisi.';
                }
                if ($kVal <= 0) {
                    $errors[] = 'Nilai Kontrak pada baris #' . ($idx + 1) . ' harus lebih besar dari Rp 0.';
                }
                $uVal = round($kVal * ($skzProfitPercent / 100), 2);
                $zVal = round($uVal * ($skzZisPercent / 100), 2);
                $itemsToSave[] = [
                    'id_upz_badan_usaha' => $itemBuId,
                    'nama_badan_usaha' => $buItem,
                    'uraian_pekerjaan' => $uraianItem,
                    'nilai_kontrak' => $kVal,
                    'estimasi_keuntungan' => $uVal,
                    'nilai_zis' => $zVal
                ];
                $nilaiKontrak += $kVal;
                $estimasiKeuntungan += $uVal;
                $nilaiZis += $zVal;
            }
        } else {
            $buSingle = trim($_POST['nama_badan_usaha'] ?? '');
            $uraianSingle = trim($_POST['paket_pekerjaan'] ?? '');
            $kClean = preg_replace('/[^0-9]/', '', trim($_POST['nilai_kontrak'] ?? '0'));
            $kVal = (float)$kClean;
            $uVal = round($kVal * ($skzProfitPercent / 100), 2);
            $zVal = round($uVal * ($skzZisPercent / 100), 2);
            if ($buSingle !== '' || $uraianSingle !== '') {
                $itemsToSave[] = [
                    'id_upz_badan_usaha' => null,
                    'nama_badan_usaha' => $buSingle,
                    'uraian_pekerjaan' => $uraianSingle,
                    'nilai_kontrak' => $kVal,
                    'estimasi_keuntungan' => $uVal,
                    'nilai_zis' => $zVal
                ];
                $nilaiKontrak = $kVal;
                $estimasiKeuntungan = $uVal;
                $nilaiZis = $zVal;
            }
        }

        if (empty($itemsToSave)) {
            $errors[] = 'Minimal harus mengisi 1 data Badan Usaha, Paket Pekerjaan, dan Nilai Kontrak.';
        }

        $namaBadanUsaha = '';
        $paketPekerjaan = '';
        if (count($itemsToSave) === 1) {
            $namaBadanUsaha = $itemsToSave[0]['nama_badan_usaha'];
            $paketPekerjaan = $itemsToSave[0]['uraian_pekerjaan'];
        } elseif (count($itemsToSave) > 1) {
            $uniqueCompanies = array_values(array_unique(array_filter(array_column($itemsToSave, 'nama_badan_usaha'))));
            $namaBadanUsaha = (count($uniqueCompanies) === 1)
                ? $uniqueCompanies[0]
                : (count($uniqueCompanies) . ' Rekanan (' . ($uniqueCompanies[0] ?? '-') . ', dll)');
            $paketPekerjaan = '(' . count($itemsToSave) . ' Paket) ' . implode('; ', array_column($itemsToSave, 'uraian_pekerjaan'));
        }

        $idObjekZis = (int)($_POST['id_objek_zis'] ?? 0) ?: null;
        $objekZis = 'ZAKAT';
        if ($idObjekZis) {
            foreach ($jenisList as $j) {
                if ((int)$j['id'] === $idObjekZis) {
                    $objekZis = strtoupper($j['nama_jenis']);
                    break;
                }
            }
        }

        $idMetode = (int)($_POST['id_metode_pembayaran'] ?? 0) ?: null;
        $viaPembayaran = strtoupper(trim($_POST['via_pembayaran'] ?? 'TRANSFER'));
        if ($idMetode) {
            foreach ($metodeList as $m) {
                if ((int)$m['id'] === $idMetode) {
                    $viaPembayaran = strtoupper($m['nama_metode']);
                    break;
                }
            }
        }

        $isTunai = (stripos($viaPembayaran, 'TUNAI') !== false || stripos($viaPembayaran, 'CASH') !== false);
        $keterangan = trim($_POST['keterangan'] ?? '');

        // Validasi wajib
        if ($namaPenyetor === '') $errors[] = 'Nama Penyetor / Penanggung Jawab wajib diisi.';
        if ($noHp === '') $errors[] = 'Nomor WhatsApp / HP aktif wajib diisi.';
        if ($dinasInput === '') $errors[] = 'Dinas / Instansi Pemberi Kerja wajib diisi.';

        // Cek apakah Dinas cocok dengan master UPZ
        $idUpzDinas = null;
        $dinasNama = $dinasInput;
        if (ctype_digit($dinasInput)) {
            $qD = $conn->prepare("SELECT id, nama_upz FROM upz WHERE id = ? LIMIT 1");
            $idCheck = (int)$dinasInput;
            $qD->bind_param('i', $idCheck);
            $qD->execute();
            $rD = $qD->get_result()->fetch_assoc();
            $qD->close();
            if ($rD) {
                $idUpzDinas = (int)$rD['id'];
                $dinasNama = $rD['nama_upz'];
            }
        } else {
            $qD = $conn->prepare("SELECT id, nama_upz FROM upz WHERE LOWER(nama_upz) = LOWER(?) LIMIT 1");
            $qD->bind_param('s', $dinasInput);
            $qD->execute();
            $rD = $qD->get_result()->fetch_assoc();
            $qD->close();
            if ($rD) {
                $idUpzDinas = (int)$rD['id'];
                $dinasNama = $rD['nama_upz'];
            }
        }

        // Validasi Lampiran Dokumen: Wajib jika BUKAN tunai (Transfer/Non-Tunai)
        $hasUpload = isset($_FILES['lampiran_dokumen']) && $_FILES['lampiran_dokumen']['error'] !== UPLOAD_ERR_NO_FILE;
        if (!$isTunai && !$hasUpload) {
            $errors[] = 'Untuk pembayaran non-tunai / transfer, Anda WAJIB mengunggah bukti transfer atau dokumen pendukung (PDF/JPG/PNG).';
        }

        $lampiranPath = null;
        if ($hasUpload && empty($errors)) {
            $file = $_FILES['lampiran_dokumen'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah file lampiran (kode error: ' . $file['error'] . ').';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
                if (!in_array($ext, $allowed, true)) {
                    $errors[] = 'Format file lampiran tidak didukung. Gunakan PDF, JPG, PNG, atau WEBP.';
                } elseif ($file['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'Ukuran file lampiran maksimal 5 MB.';
                } else {
                    $uploadDir = __DIR__ . '/assets/uploads/skz_dokumen/';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }
                    $safeName = 'dok_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . $safeName)) {
                        $lampiranPath = 'assets/uploads/skz_dokumen/' . $safeName;
                    } else {
                        $errors[] = 'Gagal menyimpan file lampiran ke server.';
                    }
                }
            }
        }

        if (empty($errors)) {
            $estimasiKeuntungan = round($nilaiKontrak * ($skzProfitPercent / 100), 2);
            $nilaiZis = round($estimasiKeuntungan * ($skzZisPercent / 100), 2);
            $kodeReg = generate_skz_kode_registrasi($conn);
            $tanggalSurat = date('Y-m-d');
            $namaPimpinan = get_setting('skz_nama_pimpinan', 'Syukri Rahmat, S.Ag., M.M Inov');
            $jabatanPimpinan = get_setting('skz_jabatan_pimpinan', 'Ketua BAZNAS Kabupaten Sumbawa');
            $kotaSurat = get_setting('skz_kota', 'Sumbawa Besar');
            $statusPending = 'pending';
            $sumberPublik = 'publik';
            $petugasDefault = 'Menunggu Verifikasi Staf';

            $sqlIns = "INSERT INTO surat_ketetapan_zakat (
                nomor_urut, nomor_surat, kode_registrasi, status, sumber_input,
                tanggal_surat, nama_pimpinan, jabatan_pimpinan, kota_surat,
                id_upz_badan_usaha, nama_badan_usaha, alamat_badan_usaha,
                id_upz_dinas, dinas_instansi, paket_pekerjaan,
                nilai_kontrak, persentase_keuntungan, estimasi_keuntungan, persentase_zis, nilai_zis,
                id_objek_zis, objek_zis, id_metode_pembayaran, via_pembayaran,
                nama_penyetor, nama_petugas, keterangan, no_hp_pemohon, lampiran_dokumen
            ) VALUES (NULL, NULL, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sqlIns);
            $stmt->bind_param(
                'sssssssssissdddddisissssss',
                $kodeReg,
                $statusPending,
                $sumberPublik,
                $tanggalSurat,
                $namaPimpinan,
                $jabatanPimpinan,
                $kotaSurat,
                $namaBadanUsaha,
                $alamatBadanUsaha,
                $idUpzDinas,
                $dinasNama,
                $paketPekerjaan,
                $nilaiKontrak,
                $skzProfitPercent,
                $estimasiKeuntungan,
                $skzZisPercent,
                $nilaiZis,
                $idObjekZis,
                $objekZis,
                $idMetode,
                $viaPembayaran,
                $namaPenyetor,
                $petugasDefault,
                $keterangan,
                $noHp,
                $lampiranPath
            );

            if ($stmt->execute()) {
                $newSkzId = $conn->insert_id;
                $stmt->close();
                save_skz_items($conn, $newSkzId, $itemsToSave);
                header('Location: skz_online_baznas.php?success_reg=' . urlencode($kodeReg));
                exit;
            } else {
                $errors[] = 'Terjadi kesalahan saat menyimpan permohonan: ' . $conn->error;
                $stmt->close();
            }
        }
    } elseif ($formAction === 'upload_arsip') {
        $activeTab = 'cek';
        $regTarget = strtoupper(trim($_POST['reg_kode'] ?? ''));
        $regQuery = $regTarget;

        $qCheck = $conn->prepare("SELECT id, status, lampiran_arsip FROM surat_ketetapan_zakat WHERE kode_registrasi = ? LIMIT 1");
        $qCheck->bind_param('s', $regTarget);
        $qCheck->execute();
        $rowArsip = $qCheck->get_result()->fetch_assoc();
        $qCheck->close();

        if (!$rowArsip || $rowArsip['status'] !== 'approved') {
            $errors[] = 'Upload arsip hanya dapat dilakukan untuk permohonan yang sudah disetujui.';
        } elseif (!isset($_FILES['lampiran_arsip']) || $_FILES['lampiran_arsip']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Silakan pilih file scan/foto dokumen SKZ & BSZIS yang sudah bertanda tangan & stempel.';
        } else {
            $file = $_FILES['lampiran_arsip'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                $errors[] = 'Format arsip harus PDF, JPG, PNG, atau WEBP.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = 'Ukuran file arsip maksimal 5 MB.';
            } else {
                $uploadDir = __DIR__ . '/assets/uploads/skz_arsip/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $safeName = 'arsip_' . preg_replace('/[^A-Z0-9\-]/', '', $regTarget) . '_' . date('YmdHis') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $safeName)) {
                    $newPath = 'assets/uploads/skz_arsip/' . $safeName;
                    // Hapus arsip lama jika ada
                    if (!empty($rowArsip['lampiran_arsip'])) {
                        $oldFile = __DIR__ . '/' . ltrim($rowArsip['lampiran_arsip'], '/\\');
                        if (file_exists($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                    $up = $conn->prepare("UPDATE surat_ketetapan_zakat SET lampiran_arsip = ? WHERE id = ?");
                    $up->bind_param('si', $newPath, $rowArsip['id']);
                    $up->execute();
                    $up->close();
                    $archiveSuccess = 'Arsip dokumen bertanda tangan & stempel berhasil diunggah. Terima kasih telah melengkapi arsip BAZNAS Kabupaten Sumbawa.';
                } else {
                    $errors[] = 'Gagal menyimpan file arsip ke server.';
                }
            }
        }
    }
}

// Ambil data untuk Cek Status jika regQuery ada
$cekData = null;
$cekNotFound = false;
if ($activeTab === 'cek' && $regQuery !== '') {
    $stCek = $conn->prepare("SELECT * FROM surat_ketetapan_zakat WHERE kode_registrasi = ? LIMIT 1");
    $stCek->bind_param('s', $regQuery);
    $stCek->execute();
    $cekData = $stCek->get_result()->fetch_assoc();
    $stCek->close();
    if (!$cekData) {
        $cekNotFound = true;
    }
}

// Nomor WA BAZNAS bersih untuk link konfirmasi
$waDigits = preg_replace('/[^0-9]/', '', $skzTelp);
if (substr($waDigits, 0, 1) === '0') {
    $waDigits = '62' . substr($waDigits, 1);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permohonan SKZ &amp; BSZIS Online — BAZNAS Kabupaten Sumbawa</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo_baznas_garuda.svg') ?>">
    <link rel="stylesheet" href="<?= asset('adminlte/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('adminlte/plugins/select2/css/select2.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('adminlte/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/custom.css') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <script>
        (function() {
            var theme = localStorage.getItem('theme');
            if (theme === 'dark' || (!theme && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark-mode');
                document.addEventListener('DOMContentLoaded', function() {
                    document.body.classList.add('dark-mode');
                });
            }
        })();
    </script>
    <style>
        html, body {
            background-color: #f4f6f9 !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: #333333;
            min-height: 100vh;
        }
        html.dark-mode,
        html.dark-mode body,
        body.dark-mode {
            background-color: #14171a !important;
            color: #e5e7eb !important;
        }
        .portal-wrapper {
            max-width: 880px;
            margin: 28px auto 40px;
            padding: 0 15px;
        }
        .portal-header {
            background: #ffffff;
            border: 1px solid #b8b8b8;
            border-radius: 6px;
            padding: 18px 22px;
            margin-bottom: 18px;
        }
        html.dark-mode .portal-header,
        body.dark-mode .portal-header {
            background: #1f2328 !important;
            border-color: #374151 !important;
        }
        .portal-card {
            background: #ffffff;
            border: 1px solid #b8b8b8;
            border-radius: 6px;
            box-shadow: none !important;
        }
        html.dark-mode .portal-card,
        body.dark-mode .portal-card {
            background: #1f2328 !important;
            border-color: #374151 !important;
        }
        html.dark-mode .portal-card .card-header,
        html.dark-mode .portal-card .card-footer,
        body.dark-mode .portal-card .card-header,
        body.dark-mode .portal-card .card-footer {
            background-color: #1f2328 !important;
            border-color: #374151 !important;
            color: #e5e7eb !important;
        }
        .calc-box {
            background: #f0f7f3;
            border: 1px solid #0d9f4f;
            border-radius: 6px;
            padding: 14px 16px;
        }
        html.dark-mode .calc-box {
            background: rgba(13, 159, 79, 0.12);
            border-color: #0d9f4f;
        }
        .reg-code-box {
            background: #f0f7f3;
            border: 2px dashed #0d9f4f;
            border-radius: 6px;
            padding: 18px;
            text-align: center;
        }
        html.dark-mode .reg-code-box {
            background: rgba(13, 159, 79, 0.12);
        }
        .reg-code-text {
            font-size: 1.75rem;
            font-weight: 700;
            letter-spacing: 2px;
            color: #0d9f4f;
        }
        .nav-pills .nav-link {
            border: 1px solid #b8b8b8;
            color: #333333;
            background: #ffffff;
            font-weight: 600;
            margin-right: 8px;
        }
        .nav-pills .nav-link.active {
            background-color: #0d9f4f !important;
            border-color: #0d9f4f !important;
            color: #ffffff !important;
        }
        html.dark-mode .nav-pills .nav-link {
            background: #1f2328;
            border-color: #374151;
            color: #e5e7eb;
        }
        .hp-field {
            position: absolute;
            left: -9999px;
            opacity: 0;
            height: 0;
            width: 0;
        }
    </style>
</head>
<body>
<div class="portal-wrapper">
    <!-- Header Portal -->
    <div class="portal-header flat-card d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
        <div class="d-flex align-items-center" style="min-width: 0; flex: 1 1 auto;">
            <img src="<?= clean($logoUrl) ?>" alt="Logo BAZNAS" style="height: 50px; width: auto; object-fit: contain; flex-shrink: 0;" class="mr-3">
            <div style="min-width: 0;">
                <h4 class="font-weight-bold mb-1" style="color: #0d9f4f;">Layanan SKZ &amp; BSZIS Online</h4>
                <div class="text-muted" style="font-size: 0.88rem;">BAZNAS Kabupaten Sumbawa &bull; <?= clean($skzAlamat) ?></div>
            </div>
        </div>
        <div class="d-flex align-items-center flex-shrink-0">
            <button type="button" id="toggleThemePublic" class="btn btn-outline-secondary btn-sm mr-2" title="Ubah Tema Terang/Gelap">
                <i class="fas fa-adjust"></i>
            </button>
            <a href="<?= url('login.php') ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-user-shield mr-1"></i>Login Staf
            </a>
        </div>
    </div>

    <!-- Navigasi Tab -->
    <ul class="nav nav-pills mb-3">
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'ajukan' ? 'active' : '' ?>" href="skz_online_baznas.php?tab=ajukan">
                <i class="fas fa-file-signature mr-1"></i>Ajukan Permohonan SKZ
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $activeTab === 'cek' ? 'active' : '' ?>" href="skz_online_baznas.php?tab=cek">
                <i class="fas fa-search mr-1"></i>Cek Status &amp; Arsip
            </a>
        </li>
    </ul>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" style="border: 1px solid #dc3545;">
            <h6 class="font-weight-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>Periksa Kembali Isian Anda:</h6>
            <ul class="mb-0 pl-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= clean($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($archiveSuccess !== ''): ?>
        <div class="alert alert-success" style="border: 1px solid #0d9f4f;">
            <i class="fas fa-check-circle mr-1"></i><?= clean($archiveSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($submittedData): ?>
        <!-- Halaman Sukses Pendaftaran -->
        <div class="card portal-card">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    <span class="badge badge-success px-3 py-2 mb-2" style="font-size: 0.9rem;">
                        <i class="fas fa-check-circle mr-1"></i>Permohonan Berhasil Dikirim
                    </span>
                    <h4 class="font-weight-bold mt-2">Simpan Nomor Registrasi Anda</h4>
                    <p class="text-muted mb-0">Gunakan nomor registrasi di bawah ini untuk memantau status verifikasi oleh staf BAZNAS Kabupaten Sumbawa.</p>
                </div>

                <div class="reg-code-box my-3">
                    <div class="text-muted small text-uppercase font-weight-bold mb-1">Nomor Registrasi Unik</div>
                    <div class="reg-code-text" id="regCodeCopy"><?= clean($submittedData['kode_registrasi']) ?></div>
                    <div class="d-flex justify-content-center flex-wrap mt-2" style="gap: 8px;">
                        <button type="button" class="btn btn-outline-success btn-sm" onclick="copyText('<?= clean($submittedData['kode_registrasi']) ?>', this)">
                            <i class="fas fa-copy mr-1"></i>Salin Nomor Registrasi
                        </button>
                        <button type="button" class="btn btn-success btn-sm" onclick="downloadBuktiRegistrasi()">
                            <i class="fas fa-image mr-1"></i>Simpan Gambar (PNG)
                        </button>
                    </div>
                </div>

                <?php $submittedItems = get_skz_items($conn, $submittedData); ?>
                <table class="table table-bordered table-sm mb-3">
                    <tr>
                        <th width="35%">Dinas / Instansi</th>
                        <td><?= clean($submittedData['dinas_instansi']) ?></td>
                    </tr>
                    <tr>
                        <th>Jumlah Pengada / Paket</th>
                        <td><strong><?= count($submittedItems) ?> Baris</strong> (<?= clean($submittedData['nama_badan_usaha']) ?>)</td>
                    </tr>
                    <tr>
                        <th>Total Nilai Kontrak</th>
                        <td>Rp <?= number_format((float)$submittedData['nilai_kontrak'], 0, ',', '.') ?></td>
                    </tr>
                    <tr>
                        <th>Total Estimasi ZIS (2,5% x <?= rtrim(rtrim(number_format((float)$submittedData['persentase_keuntungan'], 2, ',', '.'), '0'), ',') ?>%)</th>
                        <td><strong class="text-success">Rp <?= number_format((float)$submittedData['nilai_zis'], 0, ',', '.') ?></strong> (<?= clean($submittedData['via_pembayaran']) ?>)</td>
                    </tr>
                </table>

                <?php if (count($submittedItems) > 0): ?>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm mb-0" style="font-size: 0.85rem;">
                            <thead class="bg-light">
                                <tr>
                                    <th width="5%" class="text-center">No</th>
                                    <th width="28%">Nama Badan Usaha</th>
                                    <th>Paket Pekerjaan</th>
                                    <th width="18%" class="text-right">Kontrak</th>
                                    <th width="16%" class="text-right">ZIS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submittedItems as $sIdx => $sIt): ?>
                                    <tr>
                                        <td class="text-center"><?= $sIdx + 1 ?></td>
                                        <td><strong><?= clean($sIt['nama_badan_usaha'] ?: $submittedData['nama_badan_usaha']) ?></strong></td>
                                        <td><?= clean($sIt['uraian_pekerjaan']) ?></td>
                                        <td class="text-right">Rp <?= number_format((float)$sIt['nilai_kontrak'], 0, ',', '.') ?></td>
                                        <td class="text-right text-success font-weight-bold">Rp <?= number_format((float)$sIt['nilai_zis'], 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-center flex-wrap" style="gap: 10px;">
                    <a href="skz_online_baznas.php?tab=cek&reg=<?= urlencode($submittedData['kode_registrasi']) ?>" class="btn btn-success">
                        <i class="fas fa-search mr-1"></i>Cek Status Sekarang
                    </a>
                    <?php if ($waDigits !== ''):
                        $waMsg = rawurlencode("Assalamu'alaikum Admin BAZNAS Sumbawa, saya telah mengajukan Permohonan SKZ Online:\nNo. Registrasi: {$submittedData['kode_registrasi']}\nBadan Usaha: {$submittedData['nama_badan_usaha']}\nPaket: {$submittedData['paket_pekerjaan']}\nNilai ZIS: Rp " . number_format((float)$submittedData['nilai_zis'], 0, ',', '.') . "\nMohon bantuan verifikasinya. Terima kasih.");
                    ?>
                        <a href="https://wa.me/<?= $waDigits ?>?text=<?= $waMsg ?>" target="_blank" class="btn btn-outline-success">
                            <i class="fab fa-whatsapp mr-1"></i>Konfirmasi via WhatsApp
                        </a>
                    <?php endif; ?>
                    <a href="skz_online_baznas.php?tab=ajukan" class="btn btn-outline-secondary">
                        <i class="fas fa-plus mr-1"></i>Ajukan Permohonan Lain
                    </a>
                </div>
            </div>
        </div>

    <?php elseif ($activeTab === 'ajukan'): ?>
        <!-- Form Pengajuan Online -->
        <div class="card portal-card">
            <div class="card-header bg-white" style="border-bottom: 1px solid #dee2e6;">
                <h5 class="card-title font-weight-bold mb-0"><i class="fas fa-edit mr-2 text-success"></i>Formulir Permohonan SKZ &amp; BSZIS Rekanan</h5>
            </div>
            <form method="POST" action="skz_online_baznas.php?tab=ajukan" enctype="multipart/form-data" id="formPermohonanSkz">
                <input type="hidden" name="csrf_token" value="<?= clean(csrf_token()) ?>">
                <input type="hidden" name="form_action" value="submit_permohonan">
                <input type="text" name="website_url" class="hp-field" tabindex="-1" autocomplete="off">

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Dinas / Instansi Pemberi Kerja <span class="text-danger">*</span></label>
                            <select name="dinas_instansi" id="selectDinasPublik" class="form-control select2-dinas" required style="width: 100%;">
                                <option value="">-- Pilih atau Ketik Nama Dinas / Instansi --</option>
                                <?php foreach ($dinasList as $d): ?>
                                    <option value="<?= (int)$d['id'] ?>" <?= (($_POST['dinas_instansi'] ?? '') == $d['id']) ? 'selected' : '' ?>>
                                        <?= clean($d['nama_upz']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Alamat Dinas / Instansi</label>
                            <input type="text" name="alamat_badan_usaha" class="form-control" value="<?= clean($_POST['alamat_badan_usaha'] ?? '') ?>" placeholder="Contoh: Jl. Garuda No. 12 Sumbawa">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Nama Penyetor / Penanggung Jawab <span class="text-danger">*</span></label>
                            <input type="text" name="nama_penyetor" class="form-control" required value="<?= clean($_POST['nama_penyetor'] ?? '') ?>" placeholder="Nama lengkap penandatangan/penyetor">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Nomor WhatsApp / HP Aktif <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp_pemohon" class="form-control" required value="<?= clean($_POST['no_hp_pemohon'] ?? '') ?>" placeholder="Contoh: 081234567890">
                            <small class="text-muted">Digunakan staf BAZNAS untuk konfirmasi verifikasi atau kode akses cetak.</small>
                        </div>
                    </div>

                    <hr class="my-2" style="border-top: 1px dashed #ced4da;">

                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 6px;">
                        <label class="font-weight-bold mb-0">Daftar Pengada (Badan Usaha), Paket Pekerjaan &amp; Nilai Kontrak <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-outline-primary btn-xs" id="btnPublikTambahPaket">
                            <i class="fas fa-plus-circle mr-1"></i>Tambah Rekanan &amp; Paket
                        </button>
                    </div>

                    <?php
                    $postBuIdArr = $_POST['id_upz_badan_usaha_items'] ?? [''];
                    $postBuFlagArr = $_POST['is_bu_baru_flags'] ?? ['0'];
                    $postBuBaruArr = $_POST['nama_badan_usaha_baru_items'] ?? [''];
                    $postPaketArr = $_POST['paket_pekerjaan_items'] ?? [''];
                    $postKontrakArr = $_POST['nilai_kontrak_items'] ?? [''];
                    $initRowsCount = max(1, count($postPaketArr));
                    ?>
                    <div id="publikPaketContainer">
                        <?php for ($rIdx = 0; $rIdx < $initRowsCount; $rIdx++):
                            $isRowBaru = (($postBuFlagArr[$rIdx] ?? '0') === '1');
                            $selBuId = (int)($postBuIdArr[$rIdx] ?? 0);
                        ?>
                            <div class="publik-item-row p-2 mb-2 rounded" style="border: 1px solid #d1d5db;">
                                <div class="row align-items-start">
                                    <div class="col-md-4 mb-2 mb-md-0">
                                        <div class="d-flex align-items-center mb-1">
                                            <span class="badge badge-secondary mr-2 publik-num-badge">#<?= $rIdx + 1 ?></span>
                                            <small class="font-weight-bold text-muted">Nama Badan Usaha / CV / PT</small>
                                        </div>
                                        <div class="publik-bu-select-wrap" style="<?= $isRowBaru ? 'display:none;' : '' ?>">
                                            <select name="id_upz_badan_usaha_items[]" class="form-control form-control-sm select2-publik-rekanan" style="width: 100%;" <?= $isRowBaru ? '' : 'required' ?>>
                                                <option value="">-- Pilih Badan Usaha dari Database --</option>
                                                <?php foreach ($allUpzList as $u): ?>
                                                    <option value="<?= (int)$u['id'] ?>" <?= ($selBuId === (int)$u['id']) ? 'selected' : '' ?>>
                                                        <?= clean($u['nama_upz']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <input type="hidden" name="is_bu_baru_flags[]" class="hid-publik-bu-baru" value="<?= $isRowBaru ? '1' : '0' ?>">
                                        <input type="text" name="nama_badan_usaha_baru_items[]" class="form-control form-control-sm inp-publik-bu-baru" style="<?= $isRowBaru ? '' : 'display:none;' ?>" <?= $isRowBaru ? 'required' : '' ?> value="<?= clean($postBuBaruArr[$rIdx] ?? '') ?>" placeholder="Ketik nama CV / PT baru...">
                                        <label class="mb-0 mt-1 d-inline-flex align-items-center small text-muted" style="cursor: pointer; user-select: none;">
                                            <input type="checkbox" class="chk-publik-bu-baru mr-1" <?= $isRowBaru ? 'checked' : '' ?>> Belum terdaftar? Tambah baru
                                        </label>
                                    </div>
                                    <div class="col-md-5 mb-2 mb-md-0">
                                        <div class="mb-1"><small class="font-weight-bold text-muted">Uraian Paket Pekerjaan</small></div>
                                        <textarea name="paket_pekerjaan_items[]" class="form-control form-control-sm" rows="2" required placeholder="Contoh: Pengadaan ATK Dinas Pendidikan 2026"><?= clean($postPaketArr[$rIdx] ?? '') ?></textarea>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <small class="font-weight-bold text-muted">Nilai Kontrak (Rp)</small>
                                            <?php if ($rIdx > 0): ?>
                                                <button type="button" class="btn btn-outline-danger btn-xs btn-publik-remove" title="Hapus baris"><i class="fas fa-times"></i></button>
                                            <?php endif; ?>
                                        </div>
                                        <input type="text" name="nilai_kontrak_items[]" class="form-control form-control-sm text-right font-weight-bold publik-kontrak-input" required value="<?= clean($postKontrakArr[$rIdx] ?? '') ?>" placeholder="150.000.000">
                                        <small class="text-muted d-block mt-1 publik-item-preview" style="font-size: 0.74rem;"></small>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <!-- Kalkulator Otomatis -->
                    <div class="calc-box mb-3 mt-2">
                        <div class="row text-center text-md-left align-items-center">
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="small text-muted">Total Nilai Kontrak</div>
                                <div class="font-weight-bold" id="txtTotalKontrak">Rp 0</div>
                            </div>
                            <div class="col-md-4 mb-2 mb-md-0">
                                <div class="small text-muted">Estimasi Keuntungan (<?= rtrim(rtrim(number_format($skzProfitPercent, 2, ',', '.'), '0'), ',') ?>%)</div>
                                <div class="font-weight-bold" id="txtEstimasiUntung">Rp 0</div>
                            </div>
                            <div class="col-md-4">
                                <div class="small text-muted">Total Kewajiban ZIS (2,5%)</div>
                                <div class="font-weight-bold text-success" style="font-size: 1.2rem;" id="txtNilaiZis">Rp 0</div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Objek ZIS <span class="text-danger">*</span></label>
                            <select name="id_objek_zis" class="form-control" required>
                                <?php if (!empty($jenisList)): ?>
                                    <?php foreach ($jenisList as $j): ?>
                                        <option value="<?= (int)$j['id'] ?>" <?= (stripos($j['nama_jenis'], 'zakat') !== false && empty($_POST['id_objek_zis'])) || (($_POST['id_objek_zis'] ?? '') == $j['id']) ? 'selected' : '' ?>>
                                            <?= clean($j['nama_jenis']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="0">ZAKAT</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold">Metode / Via Pembayaran <span class="text-danger">*</span></label>
                            <select name="id_metode_pembayaran" id="selectMetodeBayar" class="form-control" required>
                                <?php if (!empty($metodeList)): ?>
                                    <?php foreach ($metodeList as $m): ?>
                                        <option value="<?= (int)$m['id'] ?>" data-nama="<?= clean(strtoupper($m['nama_metode'])) ?>" <?= (($_POST['id_metode_pembayaran'] ?? '') == $m['id']) ? 'selected' : '' ?>>
                                            <?= clean($m['nama_metode']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="0" data-nama="TRANSFER">TRANSFER BANK</option>
                                    <option value="0" data-nama="TUNAI">TUNAI (KASIR BAZNAS)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Info Rekening BAZNAS & QRIS (Muncul otomatis jika metode Transfer / Non-Tunai) -->
                    <div id="boxInfoTransferBaznas" class="p-3 mb-3 rounded" style="border: 1.5px solid #0d9f4f; background: rgba(13, 159, 79, 0.05); display: none;">
                        <h6 class="font-weight-bold text-success mb-2"><i class="fas fa-university mr-1"></i>Informasi Rekening &amp; QRIS Pembayaran BAZNAS Kabupaten Sumbawa</h6>
                        <div class="row align-items-center">
                            <div class="<?= !empty($skzQrisUrl) ? 'col-md-8' : 'col-md-12' ?> mb-2 mb-md-0">
                                <?php if (trim($skzRekeningTransfer) !== ''): ?>
                                    <div class="p-2 rounded bg-white border" style="white-space: pre-line; font-size: 0.9rem; color: #111827;"><?= clean($skzRekeningTransfer) ?></div>
                                <?php else: ?>
                                    <div class="text-muted small">Silakan hubungi staf BAZNAS Kabupaten Sumbawa untuk nomor rekening tujuan transfer.</div>
                                <?php endif; ?>
                                <small class="text-muted d-block mt-1"><i class="fas fa-info-circle mr-1 text-success"></i>Silakan transfer sesuai <strong>Total Kewajiban ZIS</strong> di atas, lalu unggah bukti transfer di bawah ini.</small>
                            </div>
                            <?php if (!empty($skzQrisUrl)): ?>
                                <div class="col-md-4 text-center">
                                    <div class="p-2 bg-white border rounded d-inline-block">
                                        <img src="<?= clean($skzQrisUrl) ?>" alt="QRIS BAZNAS Kabupaten Sumbawa" style="max-width: 150px; max-height: 150px; object-fit: contain; display: block; margin: 0 auto;">
                                        <a href="<?= clean($skzQrisUrl) ?>" target="_blank" class="btn btn-outline-success btn-xs mt-2">
                                            <i class="fas fa-search-plus mr-1"></i>Perbesar QRIS
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold" id="labelUploadDokumen">
                            Upload Dokumen Pendukung / Bukti Transfer <span class="text-danger" id="badgeWajibUpload">*</span>
                        </label>
                        <input type="file" name="lampiran_dokumen" id="inputLampiranDokumen" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                        <small class="text-muted d-block mt-1" id="helpUploadDokumen">
                            Untuk pembayaran <strong>Transfer / Non-Tunai</strong>, wajib melampirkan Bukti Transfer (atau gabungan SPK &amp; Bukti Transfer) format PDF/JPG/PNG (Maks. 5 MB).
                        </small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan / Keterangan Tambahan (Opsional)</label>
                        <input type="text" name="keterangan" class="form-control" value="<?= clean($_POST['keterangan'] ?? '') ?>" placeholder="Informasi tambahan untuk petugas BAZNAS (jika ada)">
                    </div>
                </div>

                <div class="card-footer bg-white d-flex justify-content-between align-items-center" style="border-top: 1px solid #dee2e6;">
                    <small class="text-muted"><span class="text-danger">*</span> Wajib diisi</small>
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="fas fa-paper-plane mr-1"></i>Kirim Permohonan SKZ
                    </button>
                </div>
            </form>
        </div>

    <?php else: ?>
        <!-- Tab 2: Cek Status, Token Cetak & Upload Arsip -->
        <div class="card portal-card mb-3">
            <div class="card-body">
                <form method="GET" action="skz_online_baznas.php" class="form-inline justify-content-center" style="gap: 8px;">
                    <input type="hidden" name="tab" value="cek">
                    <label class="font-weight-bold mr-2">Nomor Registrasi:</label>
                    <input type="text" name="reg" class="form-control" style="min-width: 240px; text-transform: uppercase;" required value="<?= clean($regQuery) ?>" placeholder="Contoh: REG-2612-A7F9">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-search mr-1"></i>Lacak Status
                    </button>
                </form>
            </div>
        </div>

        <?php if ($cekNotFound): ?>
            <div class="alert alert-warning" style="border: 1px solid #ffc107;">
                <i class="fas fa-exclamation-circle mr-1"></i>Nomor Registrasi <strong><?= clean($regQuery) ?></strong> tidak ditemukan. Pastikan penulisan kode sudah benar.
            </div>
        <?php elseif ($cekData): ?>
            <div class="card portal-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap" style="border-bottom: 1px solid #dee2e6;">
                    <div>
                        <span class="text-muted small">Kode Registrasi:</span>
                        <strong class="ml-1" style="font-size: 1.05rem;"><?= clean($cekData['kode_registrasi']) ?></strong>
                    </div>
                    <div>
                        <?php if ($cekData['status'] === 'pending'): ?>
                            <span class="badge badge-warning px-3 py-1"><i class="fas fa-clock mr-1"></i>Menunggu Verifikasi Staf</span>
                        <?php elseif ($cekData['status'] === 'approved'): ?>
                            <span class="badge badge-success px-3 py-1"><i class="fas fa-check-circle mr-1"></i>Disetujui / SKZ Terbit</span>
                        <?php else: ?>
                            <span class="badge badge-danger px-3 py-1"><i class="fas fa-times-circle mr-1"></i>Ditolak / Perlu Perbaikan</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <?php if ($cekData['status'] === 'rejected' && !empty($cekData['catatan_verifikasi'])): ?>
                        <div class="alert alert-danger mb-3">
                            <strong>Alasan Penolakan / Catatan Staf:</strong><br>
                            <?= nl2br(clean($cekData['catatan_verifikasi'])) ?>
                        </div>
                    <?php endif; ?>

                    <table class="table table-bordered table-sm mb-3">
                        <?php if ($cekData['status'] === 'approved' && !empty($cekData['nomor_surat'])): ?>
                            <tr class="bg-light">
                                <th width="34%">Nomor Surat Resmi SKZ</th>
                                <td><strong class="text-success"><?= clean($cekData['nomor_surat']) ?></strong></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <th width="34%">Nama Badan Usaha</th>
                            <td><?= clean($cekData['nama_badan_usaha']) ?></td>
                        </tr>
                        <tr>
                            <th>Dinas / Instansi</th>
                            <td><?= clean($cekData['dinas_instansi']) ?></td>
                        </tr>
                        <tr>
                            <th>Paket Pekerjaan</th>
                            <td><?= clean($cekData['paket_pekerjaan']) ?></td>
                        </tr>
                        <tr>
                            <th>Nilai Kontrak / ZIS</th>
                            <td>Rp <?= number_format((float)$cekData['nilai_kontrak'], 0, ',', '.') ?> &rarr; <strong class="text-success">Rp <?= number_format((float)$cekData['nilai_zis'], 0, ',', '.') ?></strong> (<?= clean($cekData['via_pembayaran']) ?>)</td>
                        </tr>
                    </table>

                    <?php if ($cekData['status'] === 'approved'): ?>
                        <div class="row">
                            <!-- Panel Token Cetak Sekali Pakai -->
                            <div class="col-md-6 mb-3">
                                <div class="p-3 h-100" style="border: 1px solid #b8b8b8; border-radius: 6px;">
                                    <h6 class="font-weight-bold text-dark"><i class="fas fa-print mr-1 text-primary"></i>Cetak Mandiri (Token Sekali Pakai)</h6>
                                    <p class="text-muted small mb-2">
                                        Pencetakan standar dilakukan oleh staf BAZNAS. Jika Anda diberi <strong>Kode Token Sekali Pakai</strong> oleh staf BAZNAS, masukkan di bawah ini:
                                    </p>
                                    <?php
                                    $dbToken = trim((string)($cekData['token_cetak'] ?? ''));
                                    $tokenMatched = ($dbToken !== '' && $tokenInput !== '' && hash_equals($dbToken, $tokenInput));
                                    ?>
                                    <?php if ($tokenMatched): ?>
                                        <div class="alert alert-info py-2 px-3 small mb-2">
                                            Token valid! Setiap tombol hanya berlaku <strong>1x cetak</strong>. Jangan lupa unggah kembali dokumen yang sudah bertanda tangan &amp; stempel pada panel di sebelah kanan.
                                        </div>
                                        <div class="d-flex flex-wrap" style="gap: 8px;">
                                            <?php if ((int)$cekData['token_skz_used'] === 0): ?>
                                                <a href="<?= url('pages/skz/cetak_skz.php?id=' . (int)$cekData['id'] . '&reg=' . urlencode($cekData['kode_registrasi']) . '&token=' . urlencode($dbToken)) ?>" target="_blank" class="btn btn-outline-success btn-sm">
                                                    <i class="fas fa-file-invoice mr-1"></i>Cetak SKZ (1x)
                                                </a>
                                            <?php else: ?>
                                                <span class="badge badge-secondary py-2 px-2">SKZ Sudah Dicetak</span>
                                            <?php endif; ?>

                                            <?php if ((int)$cekData['token_bszis_used'] === 0): ?>
                                                <a href="<?= url('pages/skz/cetak_bszis.php?id=' . (int)$cekData['id'] . '&reg=' . urlencode($cekData['kode_registrasi']) . '&token=' . urlencode($dbToken)) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-receipt mr-1"></i>Cetak BSZIS (1x)
                                                </a>
                                            <?php else: ?>
                                                <span class="badge badge-secondary py-2 px-2">BSZIS Sudah Dicetak</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <?php if ($tokenInput !== ''): ?>
                                            <div class="text-danger small mb-2"><i class="fas fa-times-circle mr-1"></i>Kode token tidak cocok atau belum diaktifkan staf.</div>
                                        <?php endif; ?>
                                        <form method="GET" action="skz_online_baznas.php" class="form-inline" style="gap: 6px;">
                                            <input type="hidden" name="tab" value="cek">
                                            <input type="hidden" name="reg" value="<?= clean($cekData['kode_registrasi']) ?>">
                                            <input type="text" name="token" class="form-control form-control-sm" style="width: 140px; text-transform: uppercase;" placeholder="Kode Token" required>
                                            <button type="submit" class="btn btn-outline-primary btn-sm">Buka Akses</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Panel Upload Arsip Bertanda Tangan & Stempel -->
                            <div class="col-md-6 mb-3">
                                <div class="p-3 h-100" style="border: 1px solid #0d9f4f; border-radius: 6px; background: rgba(13,159,79,0.03);">
                                    <h6 class="font-weight-bold text-success"><i class="fas fa-archive mr-1"></i>Upload Arsip Bertanda Tangan &amp; Stempel</h6>
                                    <?php if (!empty($cekData['lampiran_arsip'])): ?>
                                        <div class="alert alert-success py-2 px-3 small mb-2">
                                            <i class="fas fa-check-circle mr-1"></i>Arsip bertanda tangan &amp; stempel perusahaan sudah diterima oleh BAZNAS.
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted small mb-2">
                                            Khusus pencetakan mandiri, wajib mengunggah kembali scan/foto SKZ &amp; BSZIS yang sudah <strong>ditandatangani &amp; distempel perusahaan</strong> sebagai arsip resmi BAZNAS.
                                        </p>
                                    <?php endif; ?>
                                    <form method="POST" action="skz_online_baznas.php?tab=cek&reg=<?= urlencode($cekData['kode_registrasi']) ?>" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?= clean(csrf_token()) ?>">
                                        <input type="hidden" name="form_action" value="upload_arsip">
                                        <input type="hidden" name="reg_kode" value="<?= clean($cekData['kode_registrasi']) ?>">
                                        <div class="form-group mb-2">
                                            <input type="file" name="lampiran_arsip" class="form-control-file form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                                        </div>
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="fas fa-upload mr-1"></i><?= !empty($cekData['lampiran_arsip']) ? 'Perbarui File Arsip' : 'Kirim Arsip ke BAZNAS' ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script src="<?= asset('adminlte/plugins/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/select2/js/select2.full.min.js') ?>"></script>
<script>
function copyText(text, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function() {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check mr-1"></i>Tersalin!';
            setTimeout(function() { btn.innerHTML = orig; }, 1500);
        });
    }
}

<?php if ($submittedData): ?>
function downloadBuktiRegistrasi() {
    var data = <?= json_encode([
        'kode_registrasi' => $submittedData['kode_registrasi'],
        'tanggal' => date('d/m/Y H:i', strtotime($submittedData['created_at'] ?? 'now')),
        'nama_badan_usaha' => $submittedData['nama_badan_usaha'],
        'nama_penyetor' => $submittedData['nama_penyetor'],
        'no_hp' => $submittedData['no_hp_pemohon'] ?? '-',
        'dinas' => $submittedData['dinas_instansi'],
        'paket' => $submittedData['paket_pekerjaan'],
        'nilai_kontrak' => 'Rp ' . number_format((float)$submittedData['nilai_kontrak'], 0, ',', '.'),
        'nilai_zis' => 'Rp ' . number_format((float)$submittedData['nilai_zis'], 0, ',', '.'),
        'via' => $submittedData['via_pembayaran']
    ]) ?>;

    var canvas = document.createElement('canvas');
    var W = 900;
    var H = 600;
    canvas.width = W;
    canvas.height = H;
    var ctx = canvas.getContext('2d');

    // Background putih bersih
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, W, H);

    // Border luar
    ctx.strokeStyle = '#b8b8b8';
    ctx.lineWidth = 2;
    ctx.strokeRect(12, 12, W - 24, H - 24);

    // Header hijau BAZNAS
    ctx.fillStyle = '#0d9f4f';
    ctx.fillRect(12, 12, W - 24, 86);

    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 26px Inter, Arial, sans-serif';
    ctx.fillText('BUKTI REGISTRASI PERMOHONAN SKZ & BSZIS ONLINE', 36, 52);
    ctx.font = '15px Inter, Arial, sans-serif';
    ctx.fillStyle = 'rgba(255,255,255,0.92)';
    ctx.fillText('BAZNAS Kabupaten Sumbawa  •  Tunjukkan bukti ini kepada Staf BAZNAS untuk verifikasi', 36, 78);

    // Kotak Nomor Registrasi Unik
    ctx.fillStyle = '#f0f7f3';
    ctx.fillRect(36, 120, W - 72, 102);
    ctx.save();
    ctx.setLineDash([8, 6]);
    ctx.strokeStyle = '#0d9f4f';
    ctx.lineWidth = 2;
    ctx.strokeRect(36, 120, W - 72, 102);
    ctx.restore();

    ctx.textAlign = 'center';
    ctx.fillStyle = '#5e6073';
    ctx.font = 'bold 14px Inter, Arial, sans-serif';
    ctx.fillText('NOMOR REGISTRASI UNIK', W / 2, 148);
    ctx.fillStyle = '#0d9f4f';
    ctx.font = 'bold 40px Inter, Arial, sans-serif';
    ctx.fillText(data.kode_registrasi, W / 2, 196);

    // Tabel Rincian
    ctx.textAlign = 'left';
    var rows = [
        ['Tanggal Pengajuan', data.tanggal + ' WITA'],
        ['Nama Badan Usaha', data.nama_badan_usaha],
        ['Penyetor / No. WA', data.nama_penyetor + ' (' + data.no_hp + ')'],
        ['Dinas / Instansi', data.dinas],
        ['Paket Pekerjaan', data.paket],
        ['Nilai Kontrak', data.nilai_kontrak],
        ['Estimasi ZIS & Via', data.nilai_zis + '  (' + data.via + ')']
    ];

    var startY = 252;
    var rowH = 40;
    for (var i = 0; i < rows.length; i++) {
        var y = startY + i * rowH;
        ctx.fillStyle = (i % 2 === 0) ? '#f9fafb' : '#ffffff';
        ctx.fillRect(36, y, W - 72, rowH);
        ctx.strokeStyle = '#e5e7eb';
        ctx.lineWidth = 1;
        ctx.strokeRect(36, y, W - 72, rowH);

        ctx.fillStyle = '#4b5563';
        ctx.font = 'bold 15px Inter, Arial, sans-serif';
        ctx.fillText(rows[i][0], 52, y + 25);

        ctx.fillStyle = (i === rows.length - 1) ? '#0d9f4f' : '#111827';
        ctx.font = (i === rows.length - 1 || i === 1) ? 'bold 15px Inter, Arial, sans-serif' : '15px Inter, Arial, sans-serif';
        var valText = String(rows[i][1] || '-');
        if (valText.length > 62) valText = valText.substring(0, 59) + '...';
        ctx.fillText(valText, 260, y + 25);
    }

    // Footer
    ctx.fillStyle = '#6b7280';
    ctx.font = '13px Inter, Arial, sans-serif';
    ctx.fillText('Status saat ini: MENUNGGU VERIFIKASI STAF BAZNAS  |  Cek status berkala di portal SKZ Online BAZNAS Sumbawa.', 36, H - 30);

    var link = document.createElement('a');
    link.download = 'Bukti_Registrasi_SKZ_' + data.kode_registrasi + '.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
}
<?php endif; ?>

$(function() {
    $('#toggleThemePublic').on('click', function() {
        var isDark = !document.documentElement.classList.contains('dark-mode');
        document.documentElement.classList.toggle('dark-mode', isDark);
        document.body.classList.toggle('dark-mode', isDark);
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });

    if ($('.select2-dinas').length) {
        $('.select2-dinas').select2({
            theme: 'bootstrap4',
            tags: true,
            placeholder: '-- Pilih atau Ketik Nama Dinas / Instansi --'
        });
    }

    var profitPercent = <?= json_encode($skzProfitPercent) ?>;
    var zisPercent = <?= json_encode($skzZisPercent) ?>;

    function formatRupiah(num) {
        return 'Rp ' + Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function reindexPublikRows() {
        $('#publikPaketContainer .publik-item-row').each(function(i) {
            $(this).find('.publik-num-badge').text('#' + (i + 1));
        });
    }

    function recalcZis() {
        var totalKontrak = 0;
        var totalUntung = 0;
        var totalZis = 0;

        $('#publikPaketContainer .publik-item-row').each(function() {
            var $inp = $(this).find('.publik-kontrak-input');
            var raw = ($inp.val() || '').replace(/[^0-9]/g, '');
            var val = parseFloat(raw) || 0;
            if (raw !== '') {
                $inp.val(raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.'));
            }
            var untung = val * (profitPercent / 100);
            var zis = untung * (zisPercent / 100);
            totalKontrak += val;
            totalUntung += untung;
            totalZis += zis;
            $(this).find('.publik-item-preview').text('Laba: ' + formatRupiah(untung) + ' | ZIS: ' + formatRupiah(zis));
        });

        $('#txtTotalKontrak').text(formatRupiah(totalKontrak));
        $('#txtEstimasiUntung').text(formatRupiah(totalUntung));
        $('#txtNilaiZis').text(formatRupiah(totalZis));
    }

    var publikUpzOptionsHtml = <?= json_encode(implode('', array_map(function($u) {
        return '<option value="' . (int)$u['id'] . '">' . htmlspecialchars((string)$u['nama_upz'], ENT_QUOTES, 'UTF-8') . '</option>';
    }, $allUpzList))) ?>;

    function initPublikRekananSelect2($el) {
        if ($.fn.select2) {
            $el.select2({
                theme: 'bootstrap4',
                placeholder: '-- Pilih Badan Usaha dari Database --',
                width: '100%'
            });
        }
    }

    initPublikRekananSelect2($('.select2-publik-rekanan'));

    $(document).on('change', '.chk-publik-bu-baru', function() {
        var $row = $(this).closest('.publik-item-row');
        var isNew = $(this).is(':checked');
        $row.find('.hid-publik-bu-baru').val(isNew ? '1' : '0');
        var $selWrap = $row.find('.publik-bu-select-wrap');
        var $sel = $row.find('.select2-publik-rekanan');
        var $inpBaru = $row.find('.inp-publik-bu-baru');

        if (isNew) {
            $selWrap.hide();
            $sel.prop('required', false);
            $inpBaru.show().prop('required', true).focus();
        } else {
            $inpBaru.hide().prop('required', false);
            $selWrap.show();
            $sel.prop('required', true);
        }
    });

    $('#btnPublikTambahPaket').on('click', function() {
        var no = $('#publikPaketContainer .publik-item-row').length + 1;
        var rowHtml = '<div class="publik-item-row p-2 mb-2 rounded" style="border: 1px solid #d1d5db;">'
            + '<div class="row align-items-start">'
            + '<div class="col-md-4 mb-2 mb-md-0">'
            + '<div class="d-flex align-items-center mb-1">'
            + '<span class="badge badge-secondary mr-2 publik-num-badge">#' + no + '</span>'
            + '<small class="font-weight-bold text-muted">Nama Badan Usaha / CV / PT</small>'
            + '</div>'
            + '<div class="publik-bu-select-wrap">'
            + '<select name="id_upz_badan_usaha_items[]" class="form-control form-control-sm select2-publik-rekanan" style="width: 100%;" required>'
            + '<option value="">-- Pilih Badan Usaha dari Database --</option>'
            + publikUpzOptionsHtml
            + '</select>'
            + '</div>'
            + '<input type="hidden" name="is_bu_baru_flags[]" class="hid-publik-bu-baru" value="0">'
            + '<input type="text" name="nama_badan_usaha_baru_items[]" class="form-control form-control-sm inp-publik-bu-baru" style="display:none;" placeholder="Ketik nama CV / PT baru...">'
            + '<label class="mb-0 mt-1 d-inline-flex align-items-center small text-muted" style="cursor: pointer; user-select: none;">'
            + '<input type="checkbox" class="chk-publik-bu-baru mr-1"> Belum terdaftar? Tambah baru'
            + '</label>'
            + '</div>'
            + '<div class="col-md-5 mb-2 mb-md-0">'
            + '<div class="mb-1"><small class="font-weight-bold text-muted">Uraian Paket Pekerjaan</small></div>'
            + '<textarea name="paket_pekerjaan_items[]" class="form-control form-control-sm" rows="2" required placeholder="Paket pekerjaan ke-' + no + '"></textarea>'
            + '</div>'
            + '<div class="col-md-3">'
            + '<div class="d-flex justify-content-between align-items-center mb-1">'
            + '<small class="font-weight-bold text-muted">Nilai Kontrak (Rp)</small>'
            + '<button type="button" class="btn btn-outline-danger btn-xs btn-publik-remove" title="Hapus baris"><i class="fas fa-times"></i></button>'
            + '</div>'
            + '<input type="text" name="nilai_kontrak_items[]" class="form-control form-control-sm text-right font-weight-bold publik-kontrak-input" required placeholder="150.000.000">'
            + '<small class="text-muted d-block mt-1 publik-item-preview" style="font-size: 0.74rem;"></small>'
            + '</div>'
            + '</div></div>';
        var $newRow = $(rowHtml);
        $('#publikPaketContainer').append($newRow);
        initPublikRekananSelect2($newRow.find('.select2-publik-rekanan'));
        reindexPublikRows();
        recalcZis();
    });

    $(document).on('click', '.btn-publik-remove', function() {
        if ($('#publikPaketContainer .publik-item-row').length <= 1) return;
        $(this).closest('.publik-item-row').remove();
        reindexPublikRows();
        recalcZis();
    });

    $(document).on('input keyup change', '.publik-kontrak-input', recalcZis);
    recalcZis();

    function updateUploadRequirement() {
        var $opt = $('#selectMetodeBayar option:selected');
        var nama = ($opt.data('nama') || $opt.text() || '').toUpperCase();
        var isTunai = (nama.indexOf('TUNAI') !== -1 || nama.indexOf('CASH') !== -1);
        if (isTunai) {
            $('#inputLampiranDokumen').prop('required', false);
            $('#badgeWajibUpload').hide();
            $('#boxInfoTransferBaznas').slideUp(150);
            $('#helpUploadDokumen').html('Untuk pembayaran <strong>Tunai ke Kasir BAZNAS</strong>, unggah dokumen bersifat <strong>opsional</strong> (berkas fisik dapat dibawa saat ke kasir).');
        } else {
            $('#inputLampiranDokumen').prop('required', true);
            $('#badgeWajibUpload').show();
            $('#boxInfoTransferBaznas').slideDown(150);
            $('#helpUploadDokumen').html('Untuk pembayaran <strong>Transfer / Non-Tunai</strong>, <strong>WAJIB</strong> melampirkan Bukti Transfer atau dokumen pendukung (PDF/JPG/PNG, Maks. 5 MB).');
        }
    }

    $('#selectMetodeBayar').on('change', updateUploadRequirement);
    updateUploadRequirement();
});
</script>
</body>
</html>
