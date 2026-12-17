<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helpers.php';

/**
 * Pastikan tabel surat_ketetapan_zakat dan pengaturan default tersedia
 */
function ensure_skz_table(?mysqli $conn = null): void
{
    $conn = $conn ?: db();

    $tableSql = "CREATE TABLE IF NOT EXISTS `surat_ketetapan_zakat` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `nomor_urut` INT(11) NULL,
        `nomor_surat` VARCHAR(100) NULL,
        `kode_registrasi` VARCHAR(30) NULL,
        `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved',
        `sumber_input` ENUM('admin','publik') NOT NULL DEFAULT 'admin',
        `tanggal_surat` DATE NOT NULL,
        `nama_pimpinan` VARCHAR(150) NOT NULL,
        `jabatan_pimpinan` VARCHAR(150) NOT NULL,
        `kota_surat` VARCHAR(100) DEFAULT 'Sumbawa Besar',
        `id_upz_badan_usaha` INT(11) NULL,
        `nama_badan_usaha` VARCHAR(200) NOT NULL,
        `alamat_badan_usaha` TEXT NULL,
        `id_upz_dinas` INT(11) NULL,
        `dinas_instansi` VARCHAR(200) NOT NULL,
        `paket_pekerjaan` TEXT NOT NULL,
        `nilai_kontrak` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `persentase_keuntungan` DECIMAL(5,2) NOT NULL DEFAULT 6.00,
        `estimasi_keuntungan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `persentase_zis` DECIMAL(5,2) NOT NULL DEFAULT 2.50,
        `nilai_zis` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `id_objek_zis` INT(11) NULL,
        `objek_zis` VARCHAR(100) NOT NULL DEFAULT 'ZAKAT',
        `id_metode_pembayaran` INT(11) NULL,
        `via_pembayaran` VARCHAR(100) NOT NULL DEFAULT 'TUNAI',
        `nama_penyetor` VARCHAR(150) NOT NULL,
        `nama_petugas` VARCHAR(150) NOT NULL,
        `user_id` INT(11) NULL,
        `keterangan` TEXT NULL,
        `no_hp_pemohon` VARCHAR(30) NULL,
        `lampiran_dokumen` VARCHAR(255) NULL,
        `lampiran_arsip` VARCHAR(255) NULL,
        `token_cetak` VARCHAR(32) NULL,
        `token_skz_used` TINYINT(1) NOT NULL DEFAULT 0,
        `token_bszis_used` TINYINT(1) NOT NULL DEFAULT 0,
        `catatan_verifikasi` TEXT NULL,
        `verified_by` INT(11) NULL,
        `verified_at` DATETIME NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `idx_kode_registrasi` (`kode_registrasi`),
        KEY `idx_status` (`status`),
        KEY `idx_nomor_surat` (`nomor_surat`),
        KEY `idx_tanggal_surat` (`tanggal_surat`),
        KEY `idx_upz_badan_usaha` (`id_upz_badan_usaha`),
        KEY `idx_upz_dinas` (`id_upz_dinas`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $conn->query($tableSql);

    // Auto-migrasi kolom baru untuk tabel surat_ketetapan_zakat yang sudah ada
    static $migrated = false;
    if (!$migrated) {
        $migrated = true;
        $cols = [];
        $resCols = $conn->query("SHOW COLUMNS FROM `surat_ketetapan_zakat`");
        if ($resCols) {
            while ($c = $resCols->fetch_assoc()) {
                $cols[$c['Field']] = $c;
            }
        }

        // Pastikan nomor_urut & nomor_surat boleh NULL untuk permohonan pending/rejected
        if (isset($cols['nomor_urut']) && strtoupper($cols['nomor_urut']['Null'] ?? '') === 'NO') {
            $conn->query("ALTER TABLE `surat_ketetapan_zakat` MODIFY COLUMN `nomor_urut` INT(11) NULL");
        }
        if (isset($cols['nomor_surat']) && strtoupper($cols['nomor_surat']['Null'] ?? '') === 'NO') {
            $conn->query("ALTER TABLE `surat_ketetapan_zakat` MODIFY COLUMN `nomor_surat` VARCHAR(100) NULL");
        }

        $alterCols = [
            'kode_registrasi' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `kode_registrasi` VARCHAR(30) NULL AFTER `nomor_surat`, ADD UNIQUE KEY `idx_kode_registrasi` (`kode_registrasi`)",
            'status' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER `kode_registrasi`, ADD KEY `idx_status` (`status`)",
            'sumber_input' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `sumber_input` ENUM('admin','publik') NOT NULL DEFAULT 'admin' AFTER `status`",
            'no_hp_pemohon' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `no_hp_pemohon` VARCHAR(30) NULL AFTER `keterangan`",
            'lampiran_dokumen' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `lampiran_dokumen` VARCHAR(255) NULL AFTER `no_hp_pemohon`",
            'lampiran_arsip' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `lampiran_arsip` VARCHAR(255) NULL AFTER `lampiran_dokumen`",
            'token_cetak' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `token_cetak` VARCHAR(32) NULL AFTER `lampiran_arsip`",
            'token_skz_used' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `token_skz_used` TINYINT(1) NOT NULL DEFAULT 0 AFTER `token_cetak`",
            'token_bszis_used' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `token_bszis_used` TINYINT(1) NOT NULL DEFAULT 0 AFTER `token_skz_used`",
            'catatan_verifikasi' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `catatan_verifikasi` TEXT NULL AFTER `token_bszis_used`",
            'verified_by' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `verified_by` INT(11) NULL AFTER `catatan_verifikasi`",
            'verified_at' => "ALTER TABLE `surat_ketetapan_zakat` ADD COLUMN `verified_at` DATETIME NULL AFTER `verified_by`"
        ];

        foreach ($alterCols as $colName => $sqlAlter) {
            if (!isset($cols[$colName])) {
                $conn->query($sqlAlter);
            }
        }
    }

    // Tabel rincian paket pekerjaan SKZ (mendukung 1 SKZ berisi banyak rekanan & paket pekerjaan)
    $itemsTableSql = "CREATE TABLE IF NOT EXISTS `surat_ketetapan_zakat_items` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `id_skz` INT(11) NOT NULL,
        `urutan` INT(11) NOT NULL DEFAULT 1,
        `id_upz_badan_usaha` INT(11) NULL,
        `nama_badan_usaha` VARCHAR(200) NULL,
        `uraian_pekerjaan` TEXT NOT NULL,
        `nilai_kontrak` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `estimasi_keuntungan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `nilai_zis` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_id_skz` (`id_skz`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $conn->query($itemsTableSql);

    // Auto-migrasi kolom badan usaha pada tabel items jika belum ada
    static $itemsMigrated = false;
    if (!$itemsMigrated) {
        $itemsMigrated = true;
        $itemCols = [];
        $resItemCols = $conn->query("SHOW COLUMNS FROM `surat_ketetapan_zakat_items`");
        if ($resItemCols) {
            while ($c = $resItemCols->fetch_assoc()) {
                $itemCols[$c['Field']] = true;
            }
        }
        if (!isset($itemCols['id_upz_badan_usaha'])) {
            $conn->query("ALTER TABLE `surat_ketetapan_zakat_items` ADD COLUMN `id_upz_badan_usaha` INT(11) NULL AFTER `urutan`");
        }
        if (!isset($itemCols['nama_badan_usaha'])) {
            $conn->query("ALTER TABLE `surat_ketetapan_zakat_items` ADD COLUMN `nama_badan_usaha` VARCHAR(200) NULL AFTER `id_upz_badan_usaha`");
        }
    }

    // Inisialisasi pengaturan default SKZ & BSZIS jika belum ada
    $defaultSettings = [
        'skz_nama_pimpinan' => 'Syukri Rahmat, S.Ag., M.M Inov',
        'skz_jabatan_pimpinan' => 'Ketua BAZNAS Kabupaten Sumbawa',
        'skz_kota' => 'Sumbawa Besar',
        'skz_default_profit_percent' => '6.00',
        'skz_alamat_kantor' => 'Jl. Hasanuddin No. 01 Kelurahan Bugis Kec. Sumbawa',
        'skz_telepon_kantor' => '082 342 569 646',
        'skz_notif_sound_enabled' => '1',
        'skz_notif_sound_preset' => 'boing_alarm',
        'skz_notif_sound_path' => '',
        'skz_rekening_transfer' => "Bank NTB Syariah: 001-01-00000-0 (a.n. BAZNAS Kabupaten Sumbawa)\nBSI (Bank Syariah Indonesia): 7000-0000-00 (a.n. BAZNAS Kabupaten Sumbawa)",
        'skz_qris_path' => ''
    ];

    foreach ($defaultSettings as $k => $v) {
        $check = $conn->prepare("SELECT id FROM website_settings WHERE setting_key = ?");
        $check->bind_param('s', $k);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$exists) {
            $stmt = $conn->prepare("INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->bind_param('ss', $k, $v);
            $stmt->execute();
            $stmt->close();
        }
    }
}

/**
 * Konversi angka bulan ke format Romawi (1 -> I, 9 -> IX)
 */
function angka_ke_romawi(int $angka): string
{
    $romawiMap = [
        12 => 'XII', 11 => 'XI', 10 => 'X', 9 => 'IX',
        8 => 'VIII', 7 => 'VII', 6 => 'VI', 5 => 'V',
        4 => 'IV', 3 => 'III', 2 => 'II', 1 => 'I'
    ];
    return $romawiMap[$angka] ?? 'I';
}

/**
 * Ambil nomor urut dan nomor surat otomatis berikutnya
 */
function get_next_skz_nomor(?mysqli $conn = null, ?string $tgl = null): array
{
    $conn = $conn ?: db();
    $tgl = $tgl ?: date('Y-m-d');
    $time = strtotime($tgl);
    $bulan = (int)date('n', $time);
    $tahun = date('Y', $time);
    $romawi = angka_ke_romawi($bulan);

    // Ambil nomor urut tertinggi tahun ini (hanya yang sudah approved)
    $stmt = $conn->prepare("SELECT MAX(nomor_urut) as max_urut FROM surat_ketetapan_zakat WHERE YEAR(tanggal_surat) = ? AND nomor_urut IS NOT NULL AND status = 'approved'");
    $stmt->bind_param('s', $tahun);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $nextUrut = ($row && !empty($row['max_urut'])) ? ((int)$row['max_urut'] + 1) : 1;
    $nomorFormatted = str_pad((string)$nextUrut, 2, '0', STR_PAD_LEFT);
    $nomorSurat = "{$nomorFormatted}/PENGUMPULAN/BAZNAS/{$romawi}/{$tahun}";

    return [
        'urut' => $nextUrut,
        'nomor_surat' => $nomorSurat,
        'romawi' => $romawi,
        'tahun' => $tahun
    ];
}

/**
 * Kunci penomoran SKZ per tahun agar input bersamaan antar admin tetap berurutan
 */
function acquire_skz_nomor_lock(mysqli $conn, string $tahun): bool
{
    $lockName = 'skz_nomor_' . preg_replace('/[^0-9]/', '', $tahun);
    $stmt = $conn->prepare("SELECT GET_LOCK(?, 10) AS got_lock");
    if (!$stmt) return false;
    $stmt->bind_param('s', $lockName);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ((int)($row['got_lock'] ?? 0) === 1);
}

function release_skz_nomor_lock(mysqli $conn, string $tahun): void
{
    $lockName = 'skz_nomor_' . preg_replace('/[^0-9]/', '', $tahun);
    $stmt = $conn->prepare("SELECT RELEASE_LOCK(?)");
    if ($stmt) {
        $stmt->bind_param('s', $lockName);
        $stmt->execute();
        $stmt->close();
    }
}

/**
 * Alokasikan nomor urut & nomor surat unik saat menyimpan/menyetujui SKZ.
 * Jika nomor bentrok (karena 2 admin input bersamaan) atau mode otomatis, ambil nomor urut terbaru.
 * Pada tahun baru, nomor otomatis kembali dimulai dari 1.
 */
function allocate_unique_skz_nomor(mysqli $conn, string $tgl, ?int $requestedUrut = null, ?string $requestedNomor = null, bool $preferAuto = true): array
{
    $tgl = $tgl ?: date('Y-m-d');
    $tahun = date('Y', strtotime($tgl));

    acquire_skz_nomor_lock($conn, $tahun);

    $needsFresh = $preferAuto || empty($requestedNomor) || ($requestedUrut === null || $requestedUrut <= 0);
    if (!$needsFresh) {
        // Cek apakah nomor_urut atau nomor_surat sudah dipakai di tahun yang sama
        $chk = $conn->prepare("SELECT id FROM surat_ketetapan_zakat WHERE YEAR(tanggal_surat) = ? AND status = 'approved' AND (nomor_urut = ? OR nomor_surat = ?) LIMIT 1");
        if ($chk) {
            $chk->bind_param('sis', $tahun, $requestedUrut, $requestedNomor);
            $chk->execute();
            $exists = $chk->get_result()->num_rows > 0;
            $chk->close();
            if ($exists) {
                $needsFresh = true;
            }
        }
    }

    if ($needsFresh) {
        $fresh = get_next_skz_nomor($conn, $tgl);
        return [
            'urut' => $fresh['urut'],
            'nomor_surat' => $fresh['nomor_surat'],
            'tahun' => $tahun
        ];
    }

    return [
        'urut' => (int)$requestedUrut,
        'nomor_surat' => (string)$requestedNomor,
        'tahun' => $tahun
    ];
}

/**
 * Generate Kode Registrasi Unik untuk permohonan SKZ Online (contoh: REG-2612-A7F9)
 */
function generate_skz_kode_registrasi(?mysqli $conn = null): string
{
    $conn = $conn ?: db();
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $ym = date('ym');
    for ($attempt = 0; $attempt < 15; $attempt++) {
        $rand = '';
        for ($i = 0; $i < 4; $i++) {
            $rand .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $code = "REG-{$ym}-{$rand}";
        $chk = $conn->prepare("SELECT id FROM surat_ketetapan_zakat WHERE kode_registrasi = ? LIMIT 1");
        $chk->bind_param('s', $code);
        $chk->execute();
        $exists = $chk->get_result()->num_rows > 0;
        $chk->close();
        if (!$exists) {
            return $code;
        }
    }
    return "REG-{$ym}-" . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/**
 * Generate Token Cetak Sekali Pakai (6 karakter) untuk cetak mandiri pemohon
 */
function generate_skz_print_token(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $token = '';
    for ($i = 0; $i < 6; $i++) {
        $token .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $token;
}

/**
 * Hitung jumlah permohonan SKZ Online yang menunggu verifikasi (pending)
 */
function get_skz_pending_count(?mysqli $conn = null): int
{
    try {
        $conn = $conn ?: db();
        ensure_skz_table($conn);
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM surat_ketetapan_zakat WHERE status = 'pending'");
        if ($res && $row = $res->fetch_assoc()) {
            return (int)$row['cnt'];
        }
    } catch (Throwable $e) {
        return 0;
    }
    return 0;
}

/**
 * Format terbilang rupiah
 */
function terbilang_rupiah(float|int $nilai): string
{
    $nilai = abs($nilai);
    $huruf = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
    $hasil = "";

    if ($nilai < 12) {
        $hasil = " " . $huruf[$nilai];
    } else if ($nilai < 20) {
        $hasil = terbilang_rupiah($nilai - 10) . " Belas";
    } else if ($nilai < 100) {
        $hasil = terbilang_rupiah(floor($nilai / 10)) . " Puluh" . terbilang_rupiah($nilai % 10);
    } else if ($nilai < 200) {
        $hasil = " Seratus" . terbilang_rupiah($nilai - 100);
    } else if ($nilai < 1000) {
        $hasil = terbilang_rupiah(floor($nilai / 100)) . " Ratus" . terbilang_rupiah($nilai % 100);
    } else if ($nilai < 2000) {
        $hasil = " Seribu" . terbilang_rupiah($nilai - 1000);
    } else if ($nilai < 1000000) {
        $hasil = terbilang_rupiah(floor($nilai / 1000)) . " Ribu" . terbilang_rupiah($nilai % 1000);
    } else if ($nilai < 1000000000) {
        $hasil = terbilang_rupiah(floor($nilai / 1000000)) . " Juta" . terbilang_rupiah($nilai % 1000000);
    } else if ($nilai < 1000000000000) {
        $hasil = terbilang_rupiah(floor($nilai / 1000000000)) . " Miliar" . terbilang_rupiah(fmod($nilai, 1000000000));
    } else {
        $hasil = "Nilai terlalu besar";
    }

    return trim($hasil) . " Rupiah";
}

/**
 * Ambil URL logo dokumen surat SKZ & BSZIS
 */
function get_skz_logo_url(): string
{
    $customLogo = get_setting('skz_logo_path');
    if (!empty($customLogo)) {
        $fullPath = __DIR__ . '/../' . ltrim($customLogo, '/\\');
        if (file_exists($fullPath)) {
            return base_url($customLogo);
        }
    }
    return base_url('assets/img/logo_baznas_garuda.svg');
}

/**
 * Ambil URL gambar tanda tangan digital Ketua SKZ jika ada
 */
function get_skz_ttd_url(): ?string
{
    $customTtd = get_setting('skz_ttd_path');
    if (!empty($customTtd)) {
        $fullPath = __DIR__ . '/../' . ltrim($customTtd, '/\\');
        if (file_exists($fullPath)) {
            return base_url($customTtd);
        }
    }
    return null;
}

/**
 * Ambil URL gambar QRIS BAZNAS Sumbawa jika sudah diunggah
 */
function get_skz_qris_url(): ?string
{
    $customQris = get_setting('skz_qris_path');
    if (!empty($customQris)) {
        $fullPath = __DIR__ . '/../' . ltrim($customQris, '/\\');
        if (file_exists($fullPath)) {
            return base_url($customQris);
        }
    }
    return null;
}

/**
 * Ambil daftar rincian paket pekerjaan untuk 1 SKZ (fallback ke baris induk jika data lama)
 */
function get_skz_items(?mysqli $conn, array $skzRow): array
{
    $conn = $conn ?: db();
    $idSkz = (int)($skzRow['id'] ?? 0);
    $parentBuId = $skzRow['id_upz_badan_usaha'] ?? null;
    $parentBuNama = $skzRow['nama_badan_usaha'] ?? '';

    if ($idSkz > 0) {
        $stmt = $conn->prepare("SELECT id, urutan, id_upz_badan_usaha, nama_badan_usaha, uraian_pekerjaan, nilai_kontrak, estimasi_keuntungan, nilai_zis FROM surat_ketetapan_zakat_items WHERE id_skz = ? ORDER BY urutan ASC, id ASC");
        if ($stmt) {
            $stmt->bind_param('i', $idSkz);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            if (!empty($rows)) {
                foreach ($rows as &$r) {
                    if (empty($r['nama_badan_usaha'])) {
                        $r['nama_badan_usaha'] = $parentBuNama;
                    }
                    if (empty($r['id_upz_badan_usaha']) && !empty($parentBuId)) {
                        $r['id_upz_badan_usaha'] = $parentBuId;
                    }
                }
                unset($r);
                return $rows;
            }
        }
    }

    return [[
        'id' => 0,
        'urutan' => 1,
        'id_upz_badan_usaha' => $parentBuId,
        'nama_badan_usaha' => $parentBuNama,
        'uraian_pekerjaan' => $skzRow['paket_pekerjaan'] ?? '',
        'nilai_kontrak' => (float)($skzRow['nilai_kontrak'] ?? 0),
        'estimasi_keuntungan' => (float)($skzRow['estimasi_keuntungan'] ?? 0),
        'nilai_zis' => (float)($skzRow['nilai_zis'] ?? 0)
    ]];
}

/**
 * Simpan / perbarui daftar rincian rekanan & paket pekerjaan untuk 1 SKZ
 */
function save_skz_items(?mysqli $conn, int $idSkz, array $items): void
{
    $conn = $conn ?: db();
    $del = $conn->prepare("DELETE FROM surat_ketetapan_zakat_items WHERE id_skz = ?");
    if ($del) {
        $del->bind_param('i', $idSkz);
        $del->execute();
        $del->close();
    }

    $ins = $conn->prepare("INSERT INTO surat_ketetapan_zakat_items (id_skz, urutan, id_upz_badan_usaha, nama_badan_usaha, uraian_pekerjaan, nilai_kontrak, estimasi_keuntungan, nilai_zis) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$ins) return;

    $urutan = 1;
    foreach ($items as $item) {
        $uraian = trim((string)($item['uraian_pekerjaan'] ?? ''));
        if ($uraian === '') continue;
        $buId = !empty($item['id_upz_badan_usaha']) ? (int)$item['id_upz_badan_usaha'] : null;
        $buNama = trim((string)($item['nama_badan_usaha'] ?? ''));
        $kontrak = (float)($item['nilai_kontrak'] ?? 0);
        $untung = (float)($item['estimasi_keuntungan'] ?? 0);
        $zis = (float)($item['nilai_zis'] ?? 0);
        $ins->bind_param('iiissddd', $idSkz, $urutan, $buId, $buNama, $uraian, $kontrak, $untung, $zis);
        $ins->execute();
        $urutan++;
    }
    $ins->close();
}


