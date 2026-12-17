<?php
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/skz_helper.php';
require_auth();

$activeMenu = 'skz';
$pageTitle = 'Surat Ketetapan Zakat (SKZ) & BSZIS';
$pageDescription = 'Kelola SKZ dan Bukti Setoran ZIS Rekanan Proyek';
$breadcrumbs = '<li class="breadcrumb-item"><a href="' . url('index.php') . '">Beranda</a></li><li class="breadcrumb-item active">SKZ & BSZIS</li>';

$conn = db();
ensure_skz_table($conn);

// Handle AJAX DataTables Server-Side Processing
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['draw'])) {
    $statusFilter = $_GET['status_filter'] ?? 'all';
    $baseWhere = '1=1';
    if (in_array($statusFilter, ['pending', 'approved', 'rejected'], true)) {
        $baseWhere = "s.status = '{$statusFilter}'";
    }

    datatable_handler('surat_ketetapan_zakat s', [
        0 => 's.id',
        1 => 's.nomor_surat',
        2 => 's.nama_badan_usaha',
        3 => 's.dinas_instansi',
        4 => 's.nilai_kontrak',
        5 => 's.nilai_zis',
        6 => 's.via_pembayaran',
        7 => 's.id'
    ], [
        'select' => 's.*',
        'where' => $baseWhere,
        'search_columns' => ['s.nomor_surat', 's.kode_registrasi', 's.nama_badan_usaha', 's.dinas_instansi', 's.paket_pekerjaan', 's.nama_penyetor', 's.no_hp_pemohon'],
        'row_formatter' => function($row, $no) {
            $status = $row['status'] ?? 'approved';
            $sumber = $row['sumber_input'] ?? 'admin';
            $tglSurat = date('d/m/Y', strtotime($row['tanggal_surat']));

            if ($status === 'approved' && !empty($row['nomor_surat'])) {
                $nomorCol = '<strong>' . clean($row['nomor_surat']) . '</strong>';
            } else {
                $nomorCol = '<span class="text-muted font-italic">Belum Terbit Nomor</span>';
            }
            if (!empty($row['kode_registrasi'])) {
                $nomorCol .= '<br><span class="badge badge-outline-secondary" style="border:1px solid #6c757d; color:#495057; background:rgba(108,117,125,0.06);">' . clean($row['kode_registrasi']) . '</span>';
            }
            if ($sumber === 'publik') {
                $nomorCol .= ' <span class="badge badge-outline-info" style="border:1px solid #17a2b8; color:#117a8b; background:rgba(23,162,184,0.08);">Online</span>';
            }
            $nomorCol .= '<br><small class="text-muted"><i class="far fa-calendar-alt mr-1"></i>' . $tglSurat . '</small>';

            if ($status === 'pending') {
                $nomorCol .= ' <span class="badge badge-warning">Menunggu Verifikasi</span>';
            } elseif ($status === 'rejected') {
                $nomorCol .= ' <span class="badge badge-danger">Ditolak</span>';
            }

            if (!empty($row['lampiran_arsip'])) {
                $arsipUrl = base_url($row['lampiran_arsip']);
                $nomorCol .= '<br><a href="' . clean($arsipUrl) . '" target="_blank" class="badge badge-success mt-1" title="Lihat Arsip Bertanda Tangan & Stempel"><i class="fas fa-archive mr-1"></i>Arsip Lengkap</a>';
            }

            $badanUsahaCol = '<strong>' . clean($row['nama_badan_usaha']) . '</strong>';
            if (!empty($row['paket_pekerjaan'])) {
                $badanUsahaCol .= '<br><small class="text-muted text-truncate d-inline-block" style="max-width: 250px;" title="' . clean($row['paket_pekerjaan']) . '"><i class="fas fa-briefcase mr-1"></i>' . clean($row['paket_pekerjaan']) . '</small>';
            }

            $dinasCol = '<span class="badge badge-outline-secondary font-weight-normal" style="border:1px solid #6c757d; color:#6c757d; background-color:rgba(108,117,125,0.05);">' . clean($row['dinas_instansi']) . '</span>';

            $nilaiKontrak = 'Rp ' . number_format((float)$row['nilai_kontrak'], 0, ',', '.');
            $nilaiZis = '<strong class="text-success" style="color: #0d9f4f !important;">Rp ' . number_format((float)$row['nilai_zis'], 0, ',', '.') . '</strong>';
            if ((float)$row['persentase_keuntungan'] > 0) {
                $nilaiKontrak .= '<br><small class="text-muted">(Est. ' . rtrim(rtrim(number_format((float)$row['persentase_keuntungan'], 2, ',', '.'), '0'), ',') . '%)</small>';
            }

            $viaCol = '<span class="badge badge-outline-info" style="border:1px solid #17a2b8; color:#17a2b8; background-color:rgba(23,162,184,0.05);">' . clean($row['via_pembayaran']) . '</span><br><small class="text-muted">' . clean($row['objek_zis']) . '</small>';
            if (!empty($row['lampiran_dokumen'])) {
                $dokUrl = base_url($row['lampiran_dokumen']);
                $viaCol .= '<br><a href="' . clean($dokUrl) . '" target="_blank" class="small text-primary"><i class="fas fa-paperclip mr-1"></i>Lampiran</a>';
            }

            if ($status === 'pending' || $status === 'rejected') {
                $btnLabel = $status === 'pending' ? 'Verifikasi' : 'Tinjau';
                $btnClass = $status === 'pending' ? 'btn-success' : 'btn-outline-warning';
                $actionBtns = '
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary btn-xs" onclick="openDetailModal(' . $row['id'] . ')" title="Lihat Detail Permohonan">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn ' . $btnClass . ' btn-xs" onclick="openVerifyModal(' . $row['id'] . ')" title="Verifikasi Dokumen">
                            <i class="fas fa-check-double mr-1"></i>' . $btnLabel . '
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-xs" onclick="deleteSkz(' . $row['id'] . ')" title="Hapus Data">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                ';
            } else {
                $actionBtns = '
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary btn-xs" onclick="openDetailModal(' . $row['id'] . ')" title="Lihat Detail Permohonan &amp; Arsip">
                            <i class="fas fa-eye"></i>
                        </button>
                        <a href="' . url('pages/skz/cetak_skz.php?id=' . $row['id']) . '" target="_blank" class="btn btn-outline-success btn-xs" title="Cetak SKZ (Lampiran 1)">
                            <i class="fas fa-file-invoice mr-1"></i>SKZ
                        </a>
                        <a href="' . url('pages/skz/cetak_bszis.php?id=' . $row['id']) . '" target="_blank" class="btn btn-outline-primary btn-xs" title="Cetak BSZIS (Lampiran 2)">
                            <i class="fas fa-receipt mr-1"></i>BSZIS
                        </a>
                        <button type="button" class="btn btn-outline-info btn-xs" onclick="openTokenModal(' . $row['id'] . ')" title="Token Cetak Mandiri (1x Pakai)">
                            <i class="fas fa-key"></i>
                        </button>
                        <a href="' . url('pages/skz/form.php?id=' . $row['id']) . '" class="btn btn-outline-warning btn-xs" title="Edit Data">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button type="button" class="btn btn-outline-danger btn-xs" onclick="deleteSkz(' . $row['id'] . ')" title="Hapus Data">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                ';
            }

            return [
                $no,
                $nomorCol,
                $badanUsahaCol,
                $dinasCol,
                $nilaiKontrak,
                $nilaiZis,
                $viaCol,
                $actionBtns
            ];
        }
    ]);
}

// Handle AJAX POST Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'get_detail') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("SELECT * FROM surat_ketetapan_zakat WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan.']);
        } else {
            $row['lampiran_dokumen_url'] = !empty($row['lampiran_dokumen']) ? base_url($row['lampiran_dokumen']) : '';
            $row['lampiran_arsip_url'] = !empty($row['lampiran_arsip']) ? base_url($row['lampiran_arsip']) : '';
            $row['items'] = get_skz_items($conn, $row);
            echo json_encode(['success' => true, 'data' => $row]);
        }
        exit;
    }

    if ($action === 'verify_approve') {
        $id = (int)($_POST['id'] ?? 0);
        $catatan = trim($_POST['catatan_verifikasi'] ?? '');
        $stmt = $conn->prepare("SELECT * FROM surat_ketetapan_zakat WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Data permohonan tidak ditemukan.']);
            exit;
        }

        $tglSurat = $row['tanggal_surat'] ?: date('Y-m-d');
        $nomorUrut = $row['nomor_urut'];
        $nomorSurat = $row['nomor_surat'];
        $lockTahun = null;
        $okUpd = false;
        $errMsg = '';

        try {
            if (empty($nomorSurat) || empty($nomorUrut)) {
                $allocated = allocate_unique_skz_nomor($conn, $tglSurat, null, null, true);
                $nomorUrut = $allocated['urut'];
                $nomorSurat = $allocated['nomor_surat'];
                $lockTahun = $allocated['tahun'];
            }

            $petugas = current_user()['full_name'] ?? 'Petugas Amil';
            $uid = (int)(current_user()['id'] ?? 0);
            $now = date('Y-m-d H:i:s');

            $upd = $conn->prepare("UPDATE surat_ketetapan_zakat SET status = 'approved', nomor_urut = ?, nomor_surat = ?, nama_petugas = ?, catatan_verifikasi = ?, verified_by = ?, verified_at = ? WHERE id = ?");
            $upd->bind_param('isssisi', $nomorUrut, $nomorSurat, $petugas, $catatan, $uid, $now, $id);
            $okUpd = $upd->execute();
            if (!$okUpd) {
                $errMsg = $conn->error;
            }
            $upd->close();
        } finally {
            if ($lockTahun !== null) {
                release_skz_nomor_lock($conn, $lockTahun);
            }
        }

        if ($okUpd) {
            log_audit('APPROVE_SKZ', 'surat_ketetapan_zakat', $id, "Menyetujui SKZ Online ({$row['kode_registrasi']}) -> Nomor {$nomorSurat}");
            echo json_encode([
                'success' => true,
                'message' => "Permohonan disetujui! Nomor Surat resmi diterbitkan: {$nomorSurat}",
                'nomor_surat' => $nomorSurat,
                'id' => $id
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menyetujui permohonan: ' . $errMsg]);
        }
        exit;
    }

    if ($action === 'verify_reject') {
        $id = (int)($_POST['id'] ?? 0);
        $catatan = trim($_POST['catatan_verifikasi'] ?? '');
        if ($catatan === '') {
            echo json_encode(['success' => false, 'message' => 'Alasan penolakan wajib diisi agar pemohon mengetahui kekurangannya.']);
            exit;
        }
        $uid = (int)(current_user()['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $upd = $conn->prepare("UPDATE surat_ketetapan_zakat SET status = 'rejected', catatan_verifikasi = ?, verified_by = ?, verified_at = ? WHERE id = ?");
        $upd->bind_param('sisi', $catatan, $uid, $now, $id);
        if ($upd->execute()) {
            log_audit('REJECT_SKZ', 'surat_ketetapan_zakat', $id, "Menolak SKZ Online ID: {$id}. Alasan: {$catatan}");
            echo json_encode(['success' => true, 'message' => 'Permohonan telah ditolak dan catatan dikirim ke status pelacakan pemohon.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menolak permohonan: ' . $conn->error]);
        }
        $upd->close();
        exit;
    }

    if ($action === 'generate_token') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $conn->prepare("SELECT id, status, kode_registrasi, nomor_surat, nama_badan_usaha, no_hp_pemohon FROM surat_ketetapan_zakat WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || $row['status'] !== 'approved') {
            echo json_encode(['success' => false, 'message' => 'Token cetak hanya tersedia untuk SKZ yang sudah disetujui.']);
            exit;
        }

        $kodeReg = $row['kode_registrasi'];
        if (empty($kodeReg)) {
            $kodeReg = generate_skz_kode_registrasi($conn);
        }
        $token = generate_skz_print_token();

        $upd = $conn->prepare("UPDATE surat_ketetapan_zakat SET kode_registrasi = ?, token_cetak = ?, token_skz_used = 0, token_bszis_used = 0 WHERE id = ?");
        $upd->bind_param('ssi', $kodeReg, $token, $id);
        if ($upd->execute()) {
            log_audit('GENERATE_TOKEN_SKZ', 'surat_ketetapan_zakat', $id, "Membuat token cetak sekali pakai untuk {$kodeReg}");
            echo json_encode([
                'success' => true,
                'token_cetak' => $token,
                'kode_registrasi' => $kodeReg,
                'nomor_surat' => $row['nomor_surat'],
                'nama_badan_usaha' => $row['nama_badan_usaha'],
                'no_hp_pemohon' => $row['no_hp_pemohon'] ?? ''
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal membuat token cetak: ' . $conn->error]);
        }
        $upd->close();
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM surat_ketetapan_zakat WHERE id = ?");
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                log_audit('DELETE_SKZ', 'surat_ketetapan_zakat', $id, "Menghapus SKZ ID: {$id}");
                echo json_encode(['success' => true, 'message' => 'Data SKZ & BSZIS berhasil dihapus.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menghapus data: ' . $conn->error]);
            }
            $stmt->close();
        } else {
            echo json_encode(['success' => false, 'message' => 'ID data tidak valid.']);
        }
        exit;
    }

    if ($action === 'save_settings') {
        $pimpinan = trim($_POST['skz_nama_pimpinan'] ?? '');
        $jabatan = trim($_POST['skz_jabatan_pimpinan'] ?? '');
        $kota = trim($_POST['skz_kota'] ?? 'Sumbawa Besar');
        $kantor = trim($_POST['skz_alamat_kantor'] ?? '');
        $telp = trim($_POST['skz_telepon_kantor'] ?? '');
        $resetLogo = (int)($_POST['reset_logo'] ?? 0);

        $updates = [
            'skz_nama_pimpinan' => $pimpinan,
            'skz_jabatan_pimpinan' => $jabatan,
            'skz_kota' => $kota,
            'skz_alamat_kantor' => $kantor,
            'skz_telepon_kantor' => $telp
        ];

        // Reset logo jika diminta
        if (!empty($_POST['reset_logo'])) {
            $oldPath = get_setting('skz_logo_path');
            if (!empty($oldPath)) {
                $fullOld = __DIR__ . '/../../' . ltrim($oldPath, '/\\');
                if (file_exists($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $updates['skz_logo_path'] = '';
        }

        // Upload logo baru jika diunggah
        if (isset($_FILES['skz_logo']) && $_FILES['skz_logo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['skz_logo'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

            if (in_array($ext, $allowed, true) && $file['size'] <= 2 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../../assets/uploads/skz_logo/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }

                $newFileName = 'logo_skz_' . time() . '.' . $ext;
                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $oldPath = get_setting('skz_logo_path');
                    if (!empty($oldPath) && $oldPath !== 'assets/uploads/skz_logo/' . $newFileName) {
                        $fullOld = __DIR__ . '/../../' . ltrim($oldPath, '/\\');
                        if (file_exists($fullOld)) {
                            @unlink($fullOld);
                        }
                    }
                    $updates['skz_logo_path'] = 'assets/uploads/skz_logo/' . $newFileName;
                }
            }
        }

        // Reset TTD jika diminta
        if (!empty($_POST['reset_ttd'])) {
            $oldTtd = get_setting('skz_ttd_path');
            if (!empty($oldTtd)) {
                $fullOld = __DIR__ . '/../../' . ltrim($oldTtd, '/\\');
                if (file_exists($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $updates['skz_ttd_path'] = '';
        }

        // Upload TTD baru jika diunggah
        if (isset($_FILES['skz_ttd']) && $_FILES['skz_ttd']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['skz_ttd'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];

            if (in_array($ext, $allowed, true) && $file['size'] <= 2 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../../assets/uploads/skz_ttd/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }

                $newFileName = 'ttd_ketua_' . time() . '.' . $ext;
                $destPath = $uploadDir . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $destPath)) {
                    $oldTtd = get_setting('skz_ttd_path');
                    if (!empty($oldTtd) && $oldTtd !== 'assets/uploads/skz_ttd/' . $newFileName) {
                        $fullOld = __DIR__ . '/../../' . ltrim($oldTtd, '/\\');
                        if (file_exists($fullOld)) {
                            @unlink($fullOld);
                        }
                    }
                    $updates['skz_ttd_path'] = 'assets/uploads/skz_ttd/' . $newFileName;
                }
            }
        }

        $updates['skz_notif_sound_enabled'] = !empty($_POST['skz_notif_sound_enabled']) ? '1' : '0';
        $updates['skz_notif_sound_preset'] = trim($_POST['skz_notif_sound_preset'] ?? 'boing_alarm');

        if (!empty($_POST['reset_notif_sound'])) {
            $oldSound = get_setting('skz_notif_sound_path');
            if (!empty($oldSound)) {
                $fullOld = __DIR__ . '/../../' . ltrim($oldSound, '/\\');
                if (file_exists($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $updates['skz_notif_sound_path'] = '';
        }

        if (isset($_FILES['skz_notif_sound_file']) && $_FILES['skz_notif_sound_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['skz_notif_sound_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedAudio = ['mp3', 'wav', 'ogg', 'm4a'];
            if (in_array($ext, $allowedAudio, true) && $file['size'] <= 3 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../../assets/uploads/skz_sound/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $newFileName = 'notif_skz_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
                    $oldSound = get_setting('skz_notif_sound_path');
                    if (!empty($oldSound)) {
                        $fullOld = __DIR__ . '/../../' . ltrim($oldSound, '/\\');
                        if (file_exists($fullOld)) {
                            @unlink($fullOld);
                        }
                    }
                    $updates['skz_notif_sound_path'] = 'assets/uploads/skz_sound/' . $newFileName;
                    $updates['skz_notif_sound_preset'] = 'custom';
                }
            }
        }

        // Pengaturan Rekening Transfer & QRIS BAZNAS Sumbawa
        $updates['skz_rekening_transfer'] = trim($_POST['skz_rekening_transfer'] ?? '');

        if (!empty($_POST['reset_qris'])) {
            $oldQris = get_setting('skz_qris_path');
            if (!empty($oldQris)) {
                $fullOld = __DIR__ . '/../../' . ltrim($oldQris, '/\\');
                if (file_exists($fullOld)) {
                    @unlink($fullOld);
                }
            }
            $updates['skz_qris_path'] = '';
        }

        if (isset($_FILES['skz_qris']) && $_FILES['skz_qris']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['skz_qris'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            if (in_array($ext, $allowed, true) && $file['size'] <= 2 * 1024 * 1024) {
                $uploadDir = __DIR__ . '/../../assets/uploads/skz_qris/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $newFileName = 'qris_baznas_' . time() . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newFileName)) {
                    $oldQris = get_setting('skz_qris_path');
                    if (!empty($oldQris)) {
                        $fullOld = __DIR__ . '/../../' . ltrim($oldQris, '/\\');
                        if (file_exists($fullOld)) {
                            @unlink($fullOld);
                        }
                    }
                    $updates['skz_qris_path'] = 'assets/uploads/skz_qris/' . $newFileName;
                }
            }
        }

        foreach ($updates as $k => $v) {
            $stmt = $conn->prepare("INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->bind_param('sss', $k, $v, $v);
            $stmt->execute();
            $stmt->close();
        }

        log_audit('UPDATE_SETTINGS_SKZ', 'website_settings', null, "Memperbarui Pimpinan, Logo & TTD SKZ: {$pimpinan}");
        echo json_encode(['success' => true, 'message' => 'Pengaturan penandatangan, logo, dan tanda tangan SKZ berhasil disimpan.']);
        exit;
    }
}

// Ambil info pimpinan terkini untuk modal
$skzPimpinan = get_setting('skz_nama_pimpinan', 'Syukri Rahmat, S.Ag., M.M Inov');
$skzJabatan = get_setting('skz_jabatan_pimpinan', 'Ketua BAZNAS Kabupaten Sumbawa');
$skzKota = get_setting('skz_kota', 'Sumbawa Besar');
$skzAlamat = get_setting('skz_alamat_kantor', 'Jl. Hasanuddin No. 01 Kelurahan Bugis Kec. Sumbawa');
$skzTelp = get_setting('skz_telepon_kantor', '082 342 569 646');
$skzLogoUrl = get_skz_logo_url();
$skzHasCustomLogo = !empty(get_setting('skz_logo_path'));
$skzTtdUrl = get_skz_ttd_url();
$skzHasCustomTtd = !empty($skzTtdUrl);
$skzNotifEnabled = get_setting('skz_notif_sound_enabled', '1') === '1';
$skzNotifPreset = get_setting('skz_notif_sound_preset', 'boing_alarm');
$skzNotifSoundPath = get_setting('skz_notif_sound_path', '');
$skzNotifSoundUrl = !empty($skzNotifSoundPath) ? base_url($skzNotifSoundPath) : '';
$skzRekeningTransfer = get_setting('skz_rekening_transfer', '');
$skzQrisUrl = get_skz_qris_url();
$skzHasCustomQris = !empty($skzQrisUrl);
$pendingCount = get_skz_pending_count($conn);
$publicFormUrl = base_url('skz_online_baznas.php');

include __DIR__ . '/../../inc/header.php';
?>

<div class="card shadow-none" style="border: 1px solid #b8b8b8; overflow: visible !important;">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap" style="border-bottom: 1px solid #dee2e6; position: relative; z-index: 30; overflow: visible !important;">
        <h3 class="card-title font-weight-bold text-dark mb-0"><i class="fas fa-list-alt mr-2 text-success"></i>Daftar Surat Ketetapan &amp; Bukti Setor</h3>
        <div class="card-tools ml-auto mt-2 mt-sm-0 d-flex flex-wrap align-items-center" style="gap: 6px;">
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-globe mr-1"></i>Portal Online
                </button>
                <div class="dropdown-menu dropdown-menu-right" style="z-index: 1060;">
                    <a class="dropdown-item" href="javascript:void(0)" onclick="copyPublicSkzLink('<?= clean($publicFormUrl) ?>', this)">
                        <i class="fas fa-link mr-2 text-primary"></i>Salin Link Publik
                    </a>
                    <a class="dropdown-item" href="<?= clean($publicFormUrl) ?>" target="_blank">
                        <i class="fas fa-external-link-alt mr-2 text-secondary"></i>Buka Portal Publik
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= url('pages/skz/cetak_sosialisasi.php') ?>" target="_blank">
                        <i class="fas fa-file-pdf mr-2 text-danger"></i>Cetak Panduan (PDF)
                    </a>
                </div>
            </div>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown" data-boundary="window" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-sliders-h mr-1"></i>Menu
                </button>
                <div class="dropdown-menu dropdown-menu-right" style="z-index: 1060;">
                    <a class="dropdown-item" href="<?= url('pages/skz/laporan.php') ?>">
                        <i class="fas fa-chart-bar mr-2 text-info"></i>Laporan SKZ &amp; BSZIS
                    </a>
                    <a class="dropdown-item" href="javascript:void(0)" data-toggle="modal" data-target="#settingsModal">
                        <i class="fas fa-user-cog mr-2 text-secondary"></i>Pengaturan Pimpinan &amp; Kop
                    </a>
                </div>
            </div>
            <a href="<?= url('pages/skz/form.php') ?>" class="btn btn-outline-success btn-sm">
                <i class="fas fa-plus-circle mr-1"></i>Buat SKZ Baru
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Filter Status Permohonan -->
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 8px;">
            <div class="btn-group btn-group-sm" role="group" id="skzStatusFilterGroup">
                <button type="button" class="btn btn-outline-secondary active" data-status="all">Semua</button>
                <button type="button" class="btn btn-outline-warning" data-status="pending">
                    Menunggu Verifikasi
                    <?php if ($pendingCount > 0): ?>
                        <span class="badge badge-warning ml-1" id="badgePendingCount"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </button>
                <button type="button" class="btn btn-outline-success" data-status="approved">Disetujui</button>
                <button type="button" class="btn btn-outline-danger" data-status="rejected">Ditolak</button>
            </div>
            <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Cari cepat menggunakan <strong>Nomor Surat</strong>, <strong>Kode Registrasi</strong> (REG-...), atau <strong>Nama Badan Usaha</strong>.</small>
        </div>

        <div class="table-responsive">
            <table id="skzTable" class="table table-bordered table-hover" style="width: 100%; font-size: 0.88rem;">
                <thead>
                    <tr>
                        <th width="4%" class="text-center">No</th>
                        <th width="18%">Nomor & Tgl Surat</th>
                        <th>Badan Usaha & Pekerjaan</th>
                        <th width="14%">Dinas / Instansi</th>
                        <th width="14%">Nilai Kontrak</th>
                        <th width="13%">Nilai ZIS</th>
                        <th width="11%">Via & Objek</th>
                        <th width="14%" class="text-center">Aksi & Cetak</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Pengaturan Pimpinan & Pejabat Penandatangan -->
<div class="modal fade" id="settingsModal" tabindex="-1" role="dialog" aria-labelledby="settingsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content shadow-none" style="border: 1px solid #b8b8b8;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="settingsModalLabel">
                    <i class="fas fa-user-shield mr-2 text-success"></i>Pengaturan Penandatangan SKZ
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formSettingsSkz" class="no-preloader">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Nama Pimpinan / Pejabat Penandatangan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="skz_nama_pimpinan" value="<?= clean($skzPimpinan) ?>" required placeholder="Contoh: Syukri Rahmat, S.Ag., M.M Inov">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Jabatan Pimpinan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="skz_jabatan_pimpinan" value="<?= clean($skzJabatan) ?>" required placeholder="Contoh: Ketua BAZNAS Kabupaten Sumbawa">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Kota Penandatanganan</label>
                        <input type="text" class="form-control" name="skz_kota" value="<?= clean($skzKota) ?>" placeholder="Contoh: Sumbawa Besar">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Alamat Kantor (Kop BSZIS)</label>
                        <textarea class="form-control" name="skz_alamat_kantor" rows="2" placeholder="Alamat kantor BAZNAS"><?= clean($skzAlamat) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Nomor Telepon Kantor (Kop BSZIS)</label>
                        <input type="text" class="form-control" name="skz_telepon_kantor" value="<?= clean($skzTelp) ?>" placeholder="Contoh: 082 342 569 646">
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-image mr-1 text-success"></i>Logo Surat (SKZ & BSZIS)</label>
                        <div class="d-flex align-items-center flex-wrap">
                            <div class="mr-3 mb-2" style="width: 130px; height: 75px; border: 1px solid #ced4da; background: #fff; display: flex; align-items: center; justify-content: center; padding: 4px; border-radius: 4px;">
                                <img id="previewSkzLogo" src="<?= $skzLogoUrl ?>" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                            </div>
                            <div class="mb-2" style="flex: 1; min-width: 200px;">
                                <input type="file" name="skz_logo" id="inputSkzLogo" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" class="form-control-file">
                                <small class="text-muted d-block mt-1">Format: PNG, JPG, SVG, atau WEBP (Maks. 2MB). Kosongkan jika tidak ingin mengubah.</small>
                                <?php if ($skzHasCustomLogo): ?>
                                    <button type="button" class="btn btn-outline-danger btn-xs mt-1" id="btnResetLogo">
                                        <i class="fas fa-undo mr-1"></i>Reset ke Logo Garuda BAZNAS Default
                                    </button>
                                <?php endif; ?>
                                <input type="hidden" name="reset_logo" id="reset_logo" value="0">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-signature mr-1 text-primary"></i>Tanda Tangan Ketua / Pimpinan</label>
                        <div class="d-flex align-items-center flex-wrap">
                            <div class="mr-3 mb-2" style="width: 130px; height: 75px; border: 1px solid #ced4da; background: #fff; display: flex; align-items: center; justify-content: center; padding: 4px; border-radius: 4px;">
                                <img id="previewSkzTtd" src="<?= $skzTtdUrl ?: '' ?>" style="<?= empty($skzTtdUrl) ? 'display:none;' : '' ?>max-width: 100%; max-height: 100%; object-fit: contain;">
                                <span id="textNoTtd" class="text-muted font-italic" style="<?= !empty($skzTtdUrl) ? 'display:none;' : '' ?>font-size: 0.78rem;">(Belum ada TTD)</span>
                            </div>
                            <div class="mb-2" style="flex: 1; min-width: 200px;">
                                <input type="file" name="skz_ttd" id="inputSkzTtd" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" class="form-control-file">
                                <small class="text-muted d-block mt-1">Format: PNG transparan (disarankan), JPG, SVG, WEBP (Maks. 2MB).</small>
                                <?php if ($skzHasCustomTtd): ?>
                                    <button type="button" class="btn btn-outline-danger btn-xs mt-1" id="btnResetTtd">
                                        <i class="fas fa-trash-alt mr-1"></i>Hapus Tanda Tangan
                                    </button>
                                <?php endif; ?>
                                <input type="hidden" name="reset_ttd" id="reset_ttd" value="0">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold"><i class="fas fa-volume-up mr-1 text-warning"></i>Suara Notifikasi Permohonan SKZ Online</label>
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="skzNotifEnabled" name="skz_notif_sound_enabled" value="1" <?= $skzNotifEnabled ? 'checked' : '' ?>>
                            <label class="custom-control-label" for="skzNotifEnabled">Bunyikan alarm lucu otomatis saat ada permohonan baru masuk</label>
                        </div>
                        <div class="input-group input-group-sm mb-2">
                            <select name="skz_notif_sound_preset" id="selectSkzSoundPreset" class="form-control">
                                <option value="boing_alarm" <?= $skzNotifPreset === 'boing_alarm' ? 'selected' : '' ?>>Boing Karet + Sirine Kartun + Koin (Ekstrem!)</option>
                                <option value="duck_quack" <?= $skzNotifPreset === 'duck_quack' ? 'selected' : '' ?>>Bebek Ribut + Koin Kasir (Lucu!)</option>
                                <option value="chicken_squeak" <?= $skzNotifPreset === 'chicken_squeak' ? 'selected' : '' ?>>Ayam Karet Pencet + Pop! (Ngakak!)</option>
                                <option value="fanfare_extreme" <?= $skzNotifPreset === 'fanfare_extreme' ? 'selected' : '' ?>>Terompet Kerajaan + Bell</option>
                                <option value="custom" <?= $skzNotifPreset === 'custom' ? 'selected' : '' ?>>Upload File Suara Sendiri (MP3/WAV/OGG)</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-warning" id="btnTestSkzSound" title="Dengarkan Contoh Suara">
                                    <i class="fas fa-play mr-1"></i>Tes Suara
                                </button>
                            </div>
                        </div>
                        <div id="boxCustomSoundUpload" style="<?= $skzNotifPreset === 'custom' ? '' : 'display:none;' ?>">
                            <input type="file" name="skz_notif_sound_file" id="inputSkzSoundFile" accept="audio/mpeg,audio/wav,audio/ogg,audio/mp4,.mp3,.wav,.ogg,.m4a" class="form-control-file">
                            <small class="text-muted d-block mt-1">
                                Format MP3/WAV/OGG/M4A (Maks. 3 MB).
                                <?php if (!empty($skzNotifSoundUrl)): ?>
                                    <span class="text-success font-weight-bold">File kustom aktif tersimpan.</span>
                                    <input type="hidden" name="reset_notif_sound" id="reset_notif_sound" value="0">
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>

                    <hr>
                    <div class="form-group">
                        <label class="font-weight-bold"><i class="fas fa-university mr-1 text-success"></i>Rekening Transfer BAZNAS Sumbawa (Portal Online)</label>
                        <textarea class="form-control" name="skz_rekening_transfer" rows="3" placeholder="Contoh: Bank NTB Syariah: 001-01-00000-0 (a.n. BAZNAS Kab. Sumbawa)"><?= clean($skzRekeningTransfer) ?></textarea>
                        <small class="text-muted">Otomatis tampil di halaman permohonan online jika pemohon memilih pembayaran Transfer / Non-Tunai.</small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold"><i class="fas fa-qrcode mr-1 text-primary"></i>Gambar QRIS BAZNAS Sumbawa</label>
                        <div class="d-flex align-items-center flex-wrap">
                            <div class="mr-3 mb-2" style="width: 110px; height: 110px; border: 1px solid #ced4da; background: #fff; display: flex; align-items: center; justify-content: center; padding: 4px; border-radius: 4px;">
                                <img id="previewSkzQris" src="<?= $skzQrisUrl ?: '' ?>" style="<?= empty($skzQrisUrl) ? 'display:none;' : '' ?>max-width: 100%; max-height: 100%; object-fit: contain;">
                                <span id="textNoQris" class="text-muted font-italic text-center" style="<?= !empty($skzQrisUrl) ? 'display:none;' : '' ?>font-size: 0.75rem;">(Belum ada QRIS)</span>
                            </div>
                            <div class="mb-2" style="flex: 1; min-width: 200px;">
                                <input type="file" name="skz_qris" id="inputSkzQris" accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp" class="form-control-file">
                                <small class="text-muted d-block mt-1">Format: PNG/JPG/WEBP (Maks. 2MB). Tampil otomatis bersama info rekening saat pemohon memilih Transfer.</small>
                                <?php if ($skzHasCustomQris): ?>
                                    <button type="button" class="btn btn-outline-danger btn-xs mt-1" id="btnResetQris">
                                        <i class="fas fa-trash-alt mr-1"></i>Hapus Gambar QRIS
                                    </button>
                                <?php endif; ?>
                                <input type="hidden" name="reset_qris" id="reset_qris" value="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success" id="btnSaveSettings">
                        <i class="fas fa-save mr-1"></i>Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Lihat Detail Permohonan SKZ -->
<div class="modal fade" id="detailModal" tabindex="-1" role="dialog" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content shadow-none" style="border: 1px solid #b8b8b8;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="detailModalLabel">
                    <i class="fas fa-eye mr-2 text-secondary"></i>Detail Permohonan SKZ &amp; BSZIS
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="detailModalBody">
                <div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-secondary"></i></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Verifikasi Permohonan SKZ Online -->
<div class="modal fade" id="verifyModal" tabindex="-1" role="dialog" aria-labelledby="verifyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content shadow-none" style="border: 1px solid #b8b8b8;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="verifyModalLabel">
                    <i class="fas fa-check-double mr-2 text-success"></i>Verifikasi Permohonan SKZ Online
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="verifyModalBody">
                <div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-success"></i></div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between flex-wrap" id="verifyModalFooter">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
                <div id="verifyActionButtons">
                    <button type="button" class="btn btn-outline-danger mr-1" id="btnRejectSkz" onclick="submitRejectSkz()">
                        <i class="fas fa-times-circle mr-1"></i>Tolak
                    </button>
                    <button type="button" class="btn btn-success" id="btnApproveSkz" onclick="submitApproveSkz()">
                        <i class="fas fa-check-circle mr-1"></i>Setujui &amp; Terbitkan Nomor SKZ
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Token Cetak Mandiri Sekali Pakai -->
<div class="modal fade" id="tokenModal" tabindex="-1" role="dialog" aria-labelledby="tokenModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content shadow-none" style="border: 1px solid #b8b8b8;">
            <div class="modal-header bg-light">
                <h5 class="modal-title font-weight-bold" id="tokenModalLabel">
                    <i class="fas fa-key mr-2 text-info"></i>Token Cetak Mandiri (1x Pakai)
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="tokenModalBody">
                <div class="text-center py-3"><i class="fa fa-spinner fa-spin fa-2x text-info"></i></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
var currentSkzStatusFilter = 'all';
var currentVerifyId = 0;

function copyPublicSkzLink(url, btn) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(url).then(function() {
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check mr-1"></i>Link Tersalin!';
            setTimeout(function() { btn.innerHTML = orig; }, 1600);
        });
    } else {
        prompt('Salin tautan publik berikut:', url);
    }
}

$(document).ready(function() {
    var table = $('#skzTable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: window.location.href,
            type: 'GET',
            data: function(d) {
                d.status_filter = currentSkzStatusFilter;
            }
        },
        order: [[0, 'desc']],
        columnDefs: [
            { targets: [0, 7], orderable: false },
            { targets: [0, 7], className: 'text-center' }
        ],
        language: {
            processing: '<div class="text-center py-2"><i class="fa fa-spinner fa-spin fa-2x text-success"></i></div>',
            search: "Cari Data:",
            lengthMenu: "Tampilkan _MENU_ data",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(disaring dari _MAX_ total data)",
            paginate: {
                first: "Pertama",
                last: "Terakhir",
                next: "Berikutnya",
                previous: "Sebelumnya"
            }
        }
    });

    $('#skzStatusFilterGroup button').on('click', function() {
        $('#skzStatusFilterGroup button').removeClass('active');
        $(this).addClass('active');
        currentSkzStatusFilter = $(this).data('status');
        table.ajax.reload();
    });

    // Preview Logo saat dipilih
    $('#inputSkzLogo').on('change', function(e) {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(evt) {
                $('#previewSkzLogo').attr('src', evt.target.result);
                $('#reset_logo').val('0');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Tombol Reset Logo
    $('#btnResetLogo').on('click', function() {
        $('#reset_logo').val('1');
        $('#previewSkzLogo').attr('src', '<?= base_url("assets/img/logo_baznas_garuda.svg") ?>');
        $('#inputSkzLogo').val('');
        $(this).hide();
    });

    // Preview TTD saat dipilih
    $('#inputSkzTtd').on('change', function(e) {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(evt) {
                $('#previewSkzTtd').attr('src', evt.target.result).show();
                $('#textNoTtd').hide();
                $('#reset_ttd').val('0');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    // Preview & Reset QRIS
    $('#inputSkzQris').on('change', function(e) {
        if (this.files && this.files[0]) {
            var reader = new FileReader();
            reader.onload = function(evt) {
                $('#previewSkzQris').attr('src', evt.target.result).show();
                $('#textNoQris').hide();
                $('#reset_qris').val('0');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    $('#btnResetQris').on('click', function() {
        $('#reset_qris').val('1');
        $('#previewSkzQris').attr('src', '').hide();
        $('#textNoQris').show();
        $('#inputSkzQris').val('');
        $(this).hide();
    });

    // Tombol Reset TTD
    $('#btnResetTtd').on('click', function() {
        $('#reset_ttd').val('1');
        $('#previewSkzTtd').attr('src', '').hide();
        $('#textNoTtd').show();
        $('#inputSkzTtd').val('');
        $(this).hide();
    });

    // Toggle input file suara kustom & Tes Suara Notifikasi
    $('#selectSkzSoundPreset').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#boxCustomSoundUpload').slideDown(150);
        } else {
            $('#boxCustomSoundUpload').slideUp(150);
        }
    });

    $('#btnTestSkzSound').on('click', function() {
        var preset = $('#selectSkzSoundPreset').val();
        var customUrl = <?= json_encode($skzNotifSoundUrl) ?>;
        var fileInput = document.getElementById('inputSkzSoundFile');
        if (preset === 'custom' && fileInput && fileInput.files && fileInput.files[0]) {
            customUrl = URL.createObjectURL(fileInput.files[0]);
        }
        if (window.SkzNotifPlayer) {
            window.SkzNotifPlayer.play(preset, customUrl, 'Halo staf BAZNAS! Ada permohonan SKZ baru masuk!');
        }
    });

    // Simpan Pengaturan Pimpinan & Logo
    $('#formSettingsSkz').on('submit', function(e) {
        e.preventDefault();
        if (window.hidePreloader) window.hidePreloader();
        var $btn = $('#btnSaveSettings');
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i>Menyimpan...');

        var formData = new FormData(this);
        formData.append('action', 'save_settings');

        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(resp) {
                if (window.hidePreloader) window.hidePreloader();
                $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Pengaturan');
                if (resp.success) {
                    $('#settingsModal').modal('hide');
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: resp.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        alert(resp.message);
                    }
                    setTimeout(function() {
                        location.reload();
                    }, 1200);
                } else {
                    alert(resp.message || 'Gagal menyimpan pengaturan.');
                }
            },
            error: function() {
                $btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Simpan Pengaturan');
                alert('Terjadi kesalahan jaringan.');
            }
        });
    });
});

function deleteSkz(id) {
    var confirmMsg = 'Apakah Anda yakin ingin menghapus data SKZ & BSZIS ini? Data yang dihapus tidak dapat dipulihkan.';
    
    var executeDelete = function() {
        $.ajax({
            url: window.location.href,
            type: 'POST',
            data: { action: 'delete', id: id },
            dataType: 'json',
            success: function(resp) {
                if (resp.success) {
                    $('#skzTable').DataTable().ajax.reload(null, false);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus!',
                            text: resp.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                    } else {
                        alert(resp.message);
                    }
                } else {
                    alert(resp.message || 'Gagal menghapus data.');
                }
            },
            error: function() {
                alert('Terjadi kesalahan jaringan.');
            }
        });
    };

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: confirmMsg,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                executeDelete();
            }
        });
    } else if (confirm(confirmMsg)) {
        executeDelete();
    }
}

function escHtml(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function fmtRp(val) {
    var num = Math.round(parseFloat(val) || 0);
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function renderFilePreviewHtml(url, emptyText) {
    if (!url) {
        return '<span class="text-muted font-italic">' + escHtml(emptyText) + '</span>';
    }
    var isPdf = url.toLowerCase().endsWith('.pdf');
    var out = '<a href="' + escHtml(url) + '" target="_blank" class="btn btn-outline-primary btn-xs mb-2"><i class="fas fa-external-link-alt mr-1"></i>Buka File di Tab Baru</a>';
    if (!isPdf) {
        out += '<div class="mt-1"><img src="' + escHtml(url) + '" class="img-fluid border rounded" style="max-height: 240px;"></div>';
    }
    return out;
}

function renderSkzItemsMiniTable(items) {
    if (!items || !items.length) return '';
    var rows = '';
    for (var i = 0; i < items.length; i++) {
        var it = items[i];
        rows += '<tr>'
            + '<td class="text-center">' + (i + 1) + '</td>'
            + '<td><strong>' + escHtml(it.nama_badan_usaha || '-') + '</strong></td>'
            + '<td>' + escHtml(it.uraian_pekerjaan || '-') + '</td>'
            + '<td class="text-right">' + fmtRp(it.nilai_kontrak) + '</td>'
            + '<td class="text-right text-success font-weight-bold">' + fmtRp(it.nilai_zis) + '</td>'
            + '</tr>';
    }
    return '<div class="table-responsive mt-2 mb-2"><table class="table table-bordered table-sm mb-0" style="font-size:0.82rem;">'
        + '<thead class="bg-light"><tr><th width="5%" class="text-center">No</th><th width="25%">Badan Usaha / Pengada</th><th>Paket Pekerjaan</th><th width="17%" class="text-right">Kontrak</th><th width="15%" class="text-right">ZIS</th></tr></thead>'
        + '<tbody>' + rows + '</tbody></table></div>';
}

function openDetailModal(id) {
    $('#detailModalBody').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-secondary"></i></div>');
    $('#detailModal').modal('show');

    $.post(window.location.href, { action: 'get_detail', id: id }, function(resp) {
        if (!resp.success) {
            $('#detailModalBody').html('<div class="alert alert-danger">' + escHtml(resp.message) + '</div>');
            return;
        }
        var d = resp.data;
        var statusBadge = '<span class="badge badge-success">Disetujui</span>';
        if (d.status === 'pending') statusBadge = '<span class="badge badge-warning">Menunggu Verifikasi</span>';
        else if (d.status === 'rejected') statusBadge = '<span class="badge badge-danger">Ditolak</span>';

        var sumberBadge = (d.sumber_input === 'publik')
            ? '<span class="badge badge-info ml-1">Pengajuan Online</span>'
            : '<span class="badge badge-secondary ml-1">Input Admin</span>';

        var html = '<table class="table table-bordered table-sm mb-3">'
            + '<tr><th width="34%">Status &amp; Sumber</th><td>' + statusBadge + sumberBadge + '</td></tr>'
            + '<tr><th>Nomor Surat Resmi</th><td><strong>' + escHtml(d.nomor_surat || 'Belum terbit') + '</strong></td></tr>'
            + '<tr><th>Kode Registrasi Unik</th><td><strong>' + escHtml(d.kode_registrasi || '-') + '</strong></td></tr>'
            + '<tr><th>Tanggal Surat</th><td>' + escHtml(d.tanggal_surat || '-') + '</td></tr>'
            + '<tr><th>Badan Usaha</th><td><strong>' + escHtml(d.nama_badan_usaha) + '</strong><br><small class="text-muted">' + escHtml(d.alamat_badan_usaha || '-') + '</small></td></tr>'
            + '<tr><th>Penyetor &amp; No. WA</th><td>' + escHtml(d.nama_penyetor) + ' &bull; <span class="text-success font-weight-bold">' + escHtml(d.no_hp_pemohon || '-') + '</span></td></tr>'
            + '<tr><th>Dinas / Instansi</th><td>' + escHtml(d.dinas_instansi) + '</td></tr>'
            + '<tr><th>Paket Pekerjaan</th><td>' + escHtml(d.paket_pekerjaan) + '</td></tr>'
            + '<tr><th>Nilai Kontrak</th><td>' + fmtRp(d.nilai_kontrak) + ' (Est. Laba ' + escHtml(d.persentase_keuntungan) + '%: ' + fmtRp(d.estimasi_keuntungan) + ')</td></tr>'
            + '<tr><th>Kewajiban ZIS</th><td><strong class="text-success" style="font-size:1.05rem;">' + fmtRp(d.nilai_zis) + '</strong> (' + escHtml(d.objek_zis) + ' / ' + escHtml(d.via_pembayaran) + ')</td></tr>'
            + '<tr><th>Petugas Verifikator</th><td>' + escHtml(d.nama_petugas || '-') + (d.verified_at ? ' <small class="text-muted">(' + escHtml(d.verified_at) + ')</small>' : '') + '</td></tr>'
            + (d.keterangan ? '<tr><th>Keterangan Pemohon</th><td>' + escHtml(d.keterangan) + '</td></tr>' : '')
            + (d.catatan_verifikasi ? '<tr><th>Catatan Verifikasi</th><td>' + escHtml(d.catatan_verifikasi) + '</td></tr>' : '')
            + '<tr><th>Dokumen Pendukung / Bukti Transfer</th><td>' + renderFilePreviewHtml(d.lampiran_dokumen_url, 'Tidak ada lampiran dokumen.') + '</td></tr>'
            + '<tr><th>Arsip Bertanda Tangan &amp; Stempel</th><td>' + renderFilePreviewHtml(d.lampiran_arsip_url, 'Belum ada arsip scan yang diunggah pemohon.') + '</td></tr>'
            + '</table>'
            + (d.items && d.items.length > 1 ? '<div class="font-weight-bold small mb-1">Rincian ' + d.items.length + ' Pengada &amp; Paket Pekerjaan:</div>' + renderSkzItemsMiniTable(d.items) : '');
        $('#detailModalBody').html(html);
    }, 'json');
}

function openVerifyModal(id) {
    currentVerifyId = id;
    $('#verifyModalBody').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-success"></i></div>');
    $('#verifyActionButtons').show();
    $('#verifyModal').modal('show');

    $.post(window.location.href, { action: 'get_detail', id: id }, function(resp) {
        if (!resp.success) {
            $('#verifyModalBody').html('<div class="alert alert-danger">' + escHtml(resp.message) + '</div>');
            $('#verifyActionButtons').hide();
            return;
        }
        var d = resp.data;
        var lampHtml = '<span class="text-muted font-italic">Tidak ada lampiran (Pembayaran Tunai / belum diunggah)</span>';
        if (d.lampiran_dokumen_url) {
            var isPdf = d.lampiran_dokumen_url.toLowerCase().endsWith('.pdf');
            lampHtml = '<a href="' + escHtml(d.lampiran_dokumen_url) + '" target="_blank" class="btn btn-outline-primary btn-sm mb-2"><i class="fas fa-external-link-alt mr-1"></i>Buka Lampiran di Tab Baru</a>';
            if (!isPdf) {
                lampHtml += '<div class="mt-1"><img src="' + escHtml(d.lampiran_dokumen_url) + '" class="img-fluid border rounded" style="max-height: 280px;"></div>';
            }
        }

        var html = '<table class="table table-bordered table-sm mb-3">'
            + '<tr><th width="34%">Kode Registrasi</th><td><strong>' + escHtml(d.kode_registrasi || '-') + '</strong></td></tr>'
            + '<tr><th>Badan Usaha</th><td><strong>' + escHtml(d.nama_badan_usaha) + '</strong><br><small class="text-muted">' + escHtml(d.alamat_badan_usaha) + '</small></td></tr>'
            + '<tr><th>Penyetor &amp; No. WA</th><td>' + escHtml(d.nama_penyetor) + ' &bull; <span class="text-success font-weight-bold">' + escHtml(d.no_hp_pemohon || '-') + '</span></td></tr>'
            + '<tr><th>Dinas / Instansi</th><td>' + escHtml(d.dinas_instansi) + '</td></tr>'
            + '<tr><th>Paket Pekerjaan</th><td>' + escHtml(d.paket_pekerjaan) + '</td></tr>'
            + '<tr><th>Nilai Kontrak</th><td>' + fmtRp(d.nilai_kontrak) + '</td></tr>'
            + '<tr><th>Kewajiban ZIS</th><td><strong class="text-success" style="font-size:1.05rem;">' + fmtRp(d.nilai_zis) + '</strong> (' + escHtml(d.objek_zis) + ' / ' + escHtml(d.via_pembayaran) + ')</td></tr>'
            + (d.keterangan ? '<tr><th>Keterangan Pemohon</th><td>' + escHtml(d.keterangan) + '</td></tr>' : '')
            + '<tr><th>Dokumen Pendukung</th><td>' + lampHtml + '</td></tr>'
            + '</table>'
            + (d.items && d.items.length > 1 ? '<div class="font-weight-bold small mb-1">Rincian ' + d.items.length + ' Pengada &amp; Paket Pekerjaan:</div>' + renderSkzItemsMiniTable(d.items) : '')
            + '<div class="form-group mb-0">'
            + '<label class="font-weight-bold">Catatan Verifikasi / Alasan Penolakan</label>'
            + '<textarea id="inputCatatanVerifikasi" class="form-control" rows="2" placeholder="Opsional jika disetujui, wajib diisi jika menolak permohonan...">' + escHtml(d.catatan_verifikasi || '') + '</textarea>'
            + '</div>';
        $('#verifyModalBody').html(html);
    }, 'json');
}

function submitApproveSkz() {
    if (!currentVerifyId) return;
    var $btn = $('#btnApproveSkz');
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i>Memproses...');
    $.post(window.location.href, {
        action: 'verify_approve',
        id: currentVerifyId,
        catatan_verifikasi: $('#inputCatatanVerifikasi').val() || ''
    }, function(resp) {
        $btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i>Setujui &amp; Terbitkan Nomor SKZ');
        if (resp.success) {
            $('#verifyModal').modal('hide');
            $('#skzTable').DataTable().ajax.reload(null, false);
            var $badge = $('#badgePendingCount');
            if ($badge.length) {
                var c = Math.max(0, (parseInt($badge.text(), 10) || 1) - 1);
                if (c === 0) $badge.remove(); else $badge.text(c);
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Disetujui!',
                    html: escHtml(resp.message) + '<br><br>'
                        + '<a href="<?= url("pages/skz/cetak_skz.php?id=") ?>' + resp.id + '" target="_blank" class="btn btn-success btn-sm mr-2"><i class="fas fa-file-invoice mr-1"></i>Cetak SKZ</a>'
                        + '<a href="<?= url("pages/skz/cetak_bszis.php?id=") ?>' + resp.id + '" target="_blank" class="btn btn-primary btn-sm"><i class="fas fa-receipt mr-1"></i>Cetak BSZIS</a>',
                    showConfirmButton: true,
                    confirmButtonText: 'Tutup'
                });
            } else {
                alert(resp.message);
            }
        } else {
            alert(resp.message || 'Gagal menyetujui permohonan.');
        }
    }, 'json');
}

function submitRejectSkz() {
    if (!currentVerifyId) return;
    var catatan = ($('#inputCatatanVerifikasi').val() || '').trim();
    if (!catatan) {
        alert('Silakan isi alasan penolakan pada kolom Catatan Verifikasi.');
        $('#inputCatatanVerifikasi').focus();
        return;
    }
    var $btn = $('#btnRejectSkz');
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin mr-1"></i>Menolak...');
    $.post(window.location.href, {
        action: 'verify_reject',
        id: currentVerifyId,
        catatan_verifikasi: catatan
    }, function(resp) {
        $btn.prop('disabled', false).html('<i class="fas fa-times-circle mr-1"></i>Tolak');
        if (resp.success) {
            $('#verifyModal').modal('hide');
            $('#skzTable').DataTable().ajax.reload(null, false);
            var $badge = $('#badgePendingCount');
            if ($badge.length) {
                var c = Math.max(0, (parseInt($badge.text(), 10) || 1) - 1);
                if (c === 0) $badge.remove(); else $badge.text(c);
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'info', title: 'Ditolak', text: resp.message, timer: 1800, showConfirmButton: false });
            } else {
                alert(resp.message);
            }
        } else {
            alert(resp.message || 'Gagal menolak permohonan.');
        }
    }, 'json');
}

function openTokenModal(id) {
    $('#tokenModalBody').html('<div class="text-center py-3"><i class="fa fa-spinner fa-spin fa-2x text-info"></i></div>');
    $('#tokenModal').modal('show');
    $.post(window.location.href, { action: 'get_detail', id: id }, function(resp) {
        if (!resp.success) {
            $('#tokenModalBody').html('<div class="alert alert-danger">' + escHtml(resp.message) + '</div>');
            return;
        }
        renderTokenBody(resp.data);
    }, 'json');
}

function renderTokenBody(d) {
    var hasToken = !!(d.token_cetak);
    var skzUsed = parseInt(d.token_skz_used || 0, 10) === 1;
    var bszisUsed = parseInt(d.token_bszis_used || 0, 10) === 1;
    var html = '<p class="small text-muted mb-2">Berikan <strong>Kode Token Sekali Pakai</strong> hanya jika pemohon meminta cetak mandiri. Setelah mencetak, ingatkan pemohon untuk mengunggah kembali scan dokumen yang sudah bertanda tangan &amp; stempel perusahaan di halaman Cek Status.</p>'
        + '<div class="p-3 mb-3 text-center" style="border:1px dashed #17a2b8; border-radius:6px; background:rgba(23,162,184,0.05);">'
        + '<div class="small text-muted">Nomor Registrasi: <strong>' + escHtml(d.kode_registrasi || '(Belum Ada)') + '</strong></div>'
        + (hasToken
            ? '<div class="font-weight-bold text-info mt-1" style="font-size:1.7rem; letter-spacing:3px;">' + escHtml(d.token_cetak) + '</div>'
              + '<div class="mt-2">'
              + '<span class="badge ' + (skzUsed ? 'badge-secondary' : 'badge-success') + ' mr-1">SKZ: ' + (skzUsed ? 'Sudah Dipakai' : 'Tersedia (1x)') + '</span>'
              + '<span class="badge ' + (bszisUsed ? 'badge-secondary' : 'badge-primary') + '">BSZIS: ' + (bszisUsed ? 'Sudah Dipakai' : 'Tersedia (1x)') + '</span>'
              + '</div>'
            : '<div class="text-muted font-italic my-2">Belum ada token cetak aktif.</div>')
        + '</div>';

    if (hasToken && d.kode_registrasi) {
        var portalUrl = <?= json_encode($publicFormUrl) ?> + '?tab=cek&reg=' + encodeURIComponent(d.kode_registrasi) + '&token=' + encodeURIComponent(d.token_cetak);
        html += '<div class="mb-3"><label class="small font-weight-bold">Tautan Akses Cepat Pemohon:</label>'
            + '<div class="input-group input-group-sm">'
            + '<input type="text" class="form-control" readonly value="' + escHtml(portalUrl) + '" id="tokenQuickUrl">'
            + '<div class="input-group-append"><button class="btn btn-outline-secondary" type="button" onclick="copyPublicSkzLink(document.getElementById(\'tokenQuickUrl\').value, this)">Salin</button></div>'
            + '</div></div>';
    }

    html += '<button type="button" class="btn btn-info btn-sm btn-block" onclick="generateNewToken(' + d.id + ')">'
        + '<i class="fas fa-sync-alt mr-1"></i>' + (hasToken ? 'Buat Token Baru (Reset Kuota 1x)' : 'Aktifkan &amp; Buat Token Cetak (1x)')
        + '</button>';
    $('#tokenModalBody').html(html);
}

function generateNewToken(id) {
    $.post(window.location.href, { action: 'generate_token', id: id }, function(resp) {
        if (resp.success) {
            renderTokenBody({
                id: id,
                kode_registrasi: resp.kode_registrasi,
                token_cetak: resp.token_cetak,
                token_skz_used: 0,
                token_bszis_used: 0
            });
            $('#skzTable').DataTable().ajax.reload(null, false);
        } else {
            alert(resp.message || 'Gagal membuat token.');
        }
    }, 'json');
}
</script>

<?php include __DIR__ . '/../../inc/footer.php'; ?>
