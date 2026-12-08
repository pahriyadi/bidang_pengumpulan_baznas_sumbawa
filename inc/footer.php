            </div>
        </section>
    </div>
    <?php include __DIR__ . '/footer_content.php'; ?>
</div>
<script src="<?= asset('adminlte/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-responsive/js/dataTables.responsive.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-colreorder/js/dataTables.colReorder.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-colreorder/js/colReorder.bootstrap4.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-buttons/js/dataTables.buttons.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/jszip/jszip.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/pdfmake/pdfmake.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/pdfmake/vfs_fonts.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-buttons/js/buttons.html5.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-buttons/js/buttons.print.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/datatables-buttons/js/buttons.colVis.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= asset('adminlte/plugins/select2/js/select2.full.min.js') ?>"></script>
<script src="<?= asset('adminlte/dist/js/adminlte.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: '2' ?>"></script>

<!-- Modal Tambah Catatan -->
<div class="modal fade" id="addNoteModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border elevation-0" style="border-radius: 4px; border: 1px solid #b8b8b8 !important; box-shadow: none !important;">
            <div class="modal-header bg-white" style="border-bottom: 1px solid #b8b8b8;">
                <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-plus mr-2 text-success"></i>Tambah Catatan Baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="addNoteForm" class="no-preloader">
                <input type="hidden" name="type" value="note">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Judul Catatan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" placeholder="Misal: Catat no telp Ketua UPZ Masjid Jami'" required style="border: 1px solid #b8b8b8 !important;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan / Keterangan</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Detail catatan..." style="border: 1px solid #b8b8b8 !important;"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-top: 1px solid #b8b8b8;">
                    <button type="button" class="btn btn-light border" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i>Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Pengingat -->
<div class="modal fade" id="addReminderModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border elevation-0" style="border-radius: 4px; border: 1px solid #b8b8b8 !important; box-shadow: none !important;">
            <div class="modal-header bg-white" style="border-bottom: 1px solid #b8b8b8;">
                <h5 class="modal-title font-weight-bold text-dark"><i class="fas fa-plus mr-2 text-warning"></i>Tambah Pengingat Baru</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="addReminderForm" class="no-preloader">
                <input type="hidden" name="type" value="reminder">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold">Judul Pengingat <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="title" placeholder="Misal: Selesaikan setoran UPZ Masjid Agung" required style="border: 1px solid #b8b8b8 !important;">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Catatan / Keterangan</label>
                        <textarea class="form-control" name="description" rows="3" placeholder="Detail tugas atau transaksi..." style="border: 1px solid #b8b8b8 !important;"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Tanggal Jatuh Tempo</label>
                        <input type="date" class="form-control" name="due_date" value="<?= date('Y-m-d') ?>" style="border: 1px solid #b8b8b8 !important;">
                    </div>
                </div>
                <div class="modal-footer bg-light" style="border-top: 1px solid #b8b8b8;">
                    <button type="button" class="btn btn-light border" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning" style="color: #333; background-color: #ffc107; border-color: #ffc107;"><i class="fas fa-save mr-1"></i>Simpan Pengingat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showAddNoteModal() {
    $('#addNoteModal').modal('show');
}

function showAddReminderModal() {
    $('#addReminderModal').modal('show');
}

$('#addNoteForm').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize() + '&action=create_reminder';
    $.ajax({
        url: '',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                $('#addNoteModal').modal('hide');
                Swal.fire({
                    title: 'Sukses',
                    text: res.message,
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }
    });
});

$('#addReminderForm').on('submit', function(e) {
    e.preventDefault();
    var formData = $(this).serialize() + '&action=create_reminder';
    $.ajax({
        url: '',
        method: 'POST',
        data: formData,
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                $('#addReminderModal').modal('hide');
                Swal.fire({
                    title: 'Sukses',
                    text: res.message,
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }
    });
});

function toggleReminder(id, isChecked) {
    var is_completed = isChecked ? 1 : 0;
    $.ajax({
        url: '',
        method: 'POST',
        data: {
            action: 'toggle_reminder',
            id: id,
            is_completed: is_completed
        },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                location.reload();
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }
    });
}

function deleteReminder(id) {
    Swal.fire({
        title: 'Hapus Item?',
        text: 'Catatan/pengingat ini akan dihapus secara permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: '',
                method: 'POST',
                data: {
                    action: 'delete_reminder',
                    id: id
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        Swal.fire({
                            title: 'Terhapus',
                            text: res.message,
                            icon: 'success',
                            timer: 1000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }
            });
        }
    });
}

// ==========================================
// GLOBAL DANA MODE SWITCHER (Penerimaan vs Pengumpulan)
// ==========================================
function switchGlobalDanaMode(mode) {
    if (typeof window.showPreloader === 'function') {
        window.showPreloader();
    }
    $.ajax({
        url: '',
        method: 'POST',
        data: {
            action: 'set_dana_mode',
            dana_mode: mode
        },
        dataType: 'json',
        success: function(res) {
            var currentUrl = new URL(window.location.href);
            if (currentUrl.searchParams.has('dana_mode')) {
                currentUrl.searchParams.set('dana_mode', mode);
            }
            if (currentUrl.searchParams.has('set_dana_mode')) {
                currentUrl.searchParams.delete('set_dana_mode');
            }
            window.location.href = currentUrl.toString();
        },
        error: function() {
            var currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('set_dana_mode', mode);
            window.location.href = currentUrl.toString();
        }
    });
}

// ==========================================
// DARK / LIGHT MODE CONTROLLER (BAZNAS SIM)
// ==========================================
function toggleDarkMode() {
    var isDark = document.body.classList.toggle('dark-mode');
    document.documentElement.classList.toggle('dark-mode', isDark);
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    updateThemeUI(isDark);
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { isDark: isDark } }));
}

function updateThemeUI(isDark) {
    var icon = document.getElementById('theme-toggle-icon');
    if (icon) {
        if (isDark) {
            icon.className = 'fas fa-sun text-warning';
        } else {
            icon.className = 'fas fa-moon';
        }
    }
    var nav = document.querySelector('.main-header.navbar');
    if (nav) {
        if (isDark) {
            nav.classList.remove('navbar-white', 'navbar-light');
            nav.classList.add('navbar-dark');
        } else {
            nav.classList.remove('navbar-dark');
            nav.classList.add('navbar-white', 'navbar-light');
        }
    }
    var sidebar = document.querySelector('.main-sidebar');
    if (sidebar) {
        if (isDark) {
            sidebar.classList.remove('sidebar-light-success');
            sidebar.classList.add('sidebar-dark-success');
        } else {
            sidebar.classList.remove('sidebar-dark-success');
            sidebar.classList.add('sidebar-light-success');
        }
    }
}

// Initial UI synchronization on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    var isDark = document.body.classList.contains('dark-mode') || document.documentElement.classList.contains('dark-mode');
    if (isDark && !document.body.classList.contains('dark-mode')) {
        document.body.classList.add('dark-mode');
    }
    updateThemeUI(isDark);
});
</script>
<?php include __DIR__ . '/widget_ai_copilot.php'; ?>
<script src="<?= asset('js/skz_notif.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/skz_notif.js') ?: '1' ?>"></script>
<?php if (function_exists('is_authenticated') && is_authenticated()):
    $skzPollEnabled = get_setting('skz_notif_sound_enabled', '1') === '1';
    $skzPollPreset = get_setting('skz_notif_sound_preset', 'boing_alarm');
    $skzPollCustomPath = get_setting('skz_notif_sound_path', '');
    $skzPollCustomUrl = !empty($skzPollCustomPath) ? base_url($skzPollCustomPath) : '';
?>
<script>
(function() {
    var checkUrl = <?= json_encode(url('pages/skz/check_pending.php')) ?>;
    var skzPageUrl = <?= json_encode(url('pages/skz/index.php')) ?>;
    var soundEnabled = <?= json_encode($skzPollEnabled) ?>;
    var soundPreset = <?= json_encode($skzPollPreset) ?>;
    var soundCustomUrl = <?= json_encode($skzPollCustomUrl) ?>;

    function pollPendingSkz() {
        fetch(checkUrl, { credentials: 'same-origin' })
            .then(function(r) { return r.ok ? r.json() : null; })
            .then(function(res) {
                if (!res || !res.success) return;
                var maxId = parseInt(res.max_id || 0, 10);
                var stored = localStorage.getItem('skz_last_max_id');

                if (stored === null) {
                    localStorage.setItem('skz_last_max_id', String(maxId));
                    return;
                }

                var lastMaxId = parseInt(stored, 10) || 0;
                if (maxId > lastMaxId) {
                    localStorage.setItem('skz_last_max_id', String(maxId));

                    var announce = 'Halo staf BAZNAS! Ada permohonan SKZ baru masuk!';
                    var played = true;
                    if (soundEnabled && window.SkzNotifPlayer) {
                        played = window.SkzNotifPlayer.play(soundPreset, soundCustomUrl, announce);
                    }

                    // Reload tabel & badge jika sedang berada di halaman SKZ
                    if (window.jQuery && jQuery('#skzTable').length && jQuery.fn.DataTable) {
                        jQuery('#skzTable').DataTable().ajax.reload(null, false);
                    }
                    var badge = document.getElementById('badgePendingCount');
                    if (badge) {
                        badge.textContent = String(res.pending_count || 0);
                    }

                    var info = res.latest ? (res.latest.nama_badan_usaha + ' (' + (res.latest.kode_registrasi || '') + ')') : 'Permohonan SKZ Online baru masuk';
                    if (typeof Swal !== 'undefined') {
                        var extraBtn = (!played && soundEnabled)
                            ? ' <button type="button" class="btn btn-warning btn-xs mt-1 ml-1" onclick="window.SkzNotifPlayer && window.SkzNotifPlayer.play(' + JSON.stringify(soundPreset) + ', ' + JSON.stringify(soundCustomUrl) + ', ' + JSON.stringify(announce) + ')"><i class="fas fa-volume-up mr-1"></i>Bunyikan</button>'
                            : '';
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'info',
                            title: 'Permohonan SKZ Baru Masuk!',
                            html: '<small>' + info + '</small><br><a href="' + skzPageUrl + '" class="btn btn-success btn-xs mt-1">Buka Daftar SKZ</a>' + extraBtn,
                            showConfirmButton: false,
                            timer: 12000,
                            timerProgressBar: true
                        });
                    }
                }
            })
            .catch(function() {});
    }

    // Cek saat halaman selesai dimuat, lalu setiap 15 detik
    setTimeout(pollPendingSkz, 2500);
    setInterval(pollPendingSkz, 15000);
})();
</script>
<?php endif; ?>
</body>
</html>
<?php
if (function_exists('end_page_cache')) {
    end_page_cache();
}
?>
