<?php
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/skz_helper.php';
require_auth();

header('Content-Type: application/json');

$conn = db();
ensure_skz_table($conn);

$res = $conn->query("SELECT COUNT(*) AS pending_count, COALESCE(MAX(id), 0) AS max_id FROM surat_ketetapan_zakat WHERE status = 'pending'");
$row = $res ? $res->fetch_assoc() : ['pending_count' => 0, 'max_id' => 0];

$pendingCount = (int)($row['pending_count'] ?? 0);
$maxId = (int)($row['max_id'] ?? 0);

$latest = null;
if ($maxId > 0) {
    $st = $conn->prepare("SELECT id, kode_registrasi, nama_badan_usaha, nilai_zis, via_pembayaran FROM surat_ketetapan_zakat WHERE id = ? LIMIT 1");
    $st->bind_param('i', $maxId);
    $st->execute();
    $latest = $st->get_result()->fetch_assoc();
    $st->close();
}

echo json_encode([
    'success' => true,
    'pending_count' => $pendingCount,
    'max_id' => $maxId,
    'latest' => $latest
]);
