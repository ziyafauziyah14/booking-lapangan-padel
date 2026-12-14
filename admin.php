<?php
require 'includes/init.php';
wajib_role('admin');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
$pesan_admin = $_SESSION['flash_admin'] ?? null;
unset($_SESSION['flash_admin']);

/**
 * Menandai pembayaran dan booking yang melewati batas waktu sebagai gagal/expired.
 */
function proses_kedaluwarsa_admin(PDO $pdo): void
{
    $pdo->beginTransaction();

    try {
        $q = $pdo->query("
            SELECT id
            FROM bookings
            WHERE status = 'pending'
              AND expired_at IS NOT NULL
              AND expired_at <= NOW()
            ORDER BY id
            FOR UPDATE
        ");
        $booking_ids = $q->fetchAll(PDO::FETCH_COLUMN);

        if ($booking_ids) {
            $placeholder = implode(',', array_fill(0, count($booking_ids), '?'));

            $q = $pdo->prepare("
                UPDATE payments
                SET status = 'failed'
                WHERE status = 'pending'
                  AND booking_id IN ($placeholder)
            ");
            $q->execute($booking_ids);

            $q = $pdo->prepare("
                UPDATE bookings
                SET status = 'expired'
                WHERE status = 'pending'
                  AND id IN ($placeholder)
            ");
            $q->execute($booking_ids);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Pembayaran pending dari versi sebelumnya yang belum memiliki expired_at
// diberi batas waktu saat pertama kali modul admin dibuka.
$pdo->exec("
    UPDATE bookings
    JOIN payments ON payments.booking_id = bookings.id
    SET bookings.expired_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
    WHERE bookings.status = 'pending'
      AND bookings.expired_at IS NULL
      AND payments.status = 'pending'
");

// Request POST diproses lebih dahulu agar tindakan Admin tidak didahului
// oleh proses kedaluwarsa otomatis pada halaman yang sudah lama terbuka.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_input = $_POST['csrf_token'] ?? '';

    if (!is_string($token_input) || !hash_equals($csrf_token, $token_input)) {
        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Sesi formulir tidak valid. Silakan coba kembali.'];
        header('Location: admin.php');
        exit;
    }

    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'verifikasi_pembayaran') {
        $payment_id_input = $_POST['payment_id'] ?? '';
        $payment_id = filter_var($payment_id_input, FILTER_VALIDATE_INT);
        $keputusan = $_POST['keputusan'] ?? '';

        if ($payment_id === false || $payment_id < 1 || !in_array($keputusan, ['success', 'failed'], true)) {
            $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Data verifikasi pembayaran tidak valid.'];
        } else {
            $pdo->beginTransaction();

            try {
                // Ambil relasi tanpa lock terlebih dahulu; booking_id tidak berubah.
                $q = $pdo->prepare("SELECT booking_id FROM payments WHERE id = ? LIMIT 1");
                $q->execute([$payment_id]);
                $booking_id = $q->fetchColumn();

                if (!$booking_id) {
                    $pdo->rollBack();
                    $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Data pembayaran tidak ditemukan.'];
                } else {
                    // Kunci booking lebih dahulu, konsisten dengan proses pembayaran dan expiry.
                    $q = $pdo->prepare("
                        SELECT id, status, expired_at, total_harga,
                               (expired_at IS NOT NULL AND expired_at <= NOW()) AS sudah_kedaluwarsa
                        FROM bookings
                        WHERE id = ?
                        FOR UPDATE
                    ");
                    $q->execute([$booking_id]);
                    $booking = $q->fetch();

                    $q = $pdo->prepare("
                        SELECT id, status, jumlah
                        FROM payments
                        WHERE id = ? AND booking_id = ?
                        FOR UPDATE
                    ");
                    $q->execute([$payment_id, $booking_id]);
                    $payment = $q->fetch();

                    if (!$booking || !$payment) {
                        $pdo->rollBack();
                        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Data booking atau pembayaran tidak ditemukan.'];
                    } elseif ($payment['status'] !== 'pending' || $booking['status'] !== 'pending') {
                        $pdo->rollBack();
                        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Pembayaran ini sudah diproses atau booking tidak lagi aktif.'];
                    } elseif ((int) $booking['sudah_kedaluwarsa'] === 1) {
                        $q = $pdo->prepare("
                            UPDATE payments
                            SET status = 'failed'
                            WHERE booking_id = ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id]);
                        $q = $pdo->prepare("
                            UPDATE bookings
                            SET status = 'expired'
                            WHERE id = ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id]);
                        $pdo->commit();
                        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Waktu pembayaran sudah habis. Booking otomatis menjadi expired.'];
                    } elseif ($keputusan === 'success' && (int) $payment['jumlah'] !== (int) $booking['total_harga']) {
                        $pdo->rollBack();
                        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Jumlah pembayaran tidak sesuai dengan total booking. Verifikasi dibatalkan.'];
                    } elseif ($keputusan === 'success') {
                        $q = $pdo->prepare("
                            UPDATE payments
                            SET status = 'success', paid_at = NOW()
                            WHERE id = ? AND booking_id = ? AND status = 'pending'
                        ");
                        $q->execute([$payment_id, $booking_id]);

                        if ($q->rowCount() !== 1) {
                            throw new RuntimeException('Status pembayaran berubah sebelum verifikasi selesai.');
                        }

                        // Jika ada data pending ganda dari transaksi lama, tutup percobaan lainnya.
                        $q = $pdo->prepare("
                            UPDATE payments
                            SET status = 'failed'
                            WHERE booking_id = ? AND id <> ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id, $payment_id]);

                        $q = $pdo->prepare("
                            UPDATE bookings
                            SET status = 'paid'
                            WHERE id = ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id]);

                        if ($q->rowCount() !== 1) {
                            throw new RuntimeException('Status booking berubah sebelum verifikasi selesai.');
                        }

                        $pdo->commit();
                        $_SESSION['flash_admin'] = ['tipe' => 'sukses', 'teks' => 'Pembayaran berhasil diverifikasi. Status booking berubah menjadi paid.'];
                    } else {
                        // Penolakan Admin bersifat final untuk booking ini:
                        // semua percobaan pembayaran yang masih pending ditutup.
                        // Booking dibatalkan agar User tidak dapat mengirim ulang pembayaran.
                        $q = $pdo->prepare("
                            UPDATE payments
                            SET status = 'failed'
                            WHERE booking_id = ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id]);

                        if ($q->rowCount() < 1) {
                            throw new RuntimeException('Tidak ada pembayaran pending yang dapat ditolak.');
                        }

                        $q = $pdo->prepare("
                            UPDATE bookings
                            SET status = 'cancelled'
                            WHERE id = ? AND status = 'pending'
                        ");
                        $q->execute([$booking_id]);

                        if ($q->rowCount() !== 1) {
                            throw new RuntimeException('Status booking berubah sebelum pembatalan selesai.');
                        }

                        $pdo->commit();
                        $_SESSION['flash_admin'] = [
                            'tipe' => 'sukses',
                            'teks' => 'Pembayaran ditolak. Status pembayaran menjadi failed dan booking dibatalkan. User tidak dapat mengirim ulang pembayaran untuk booking ini.'
                        ];
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal memverifikasi pembayaran: ' . $e->getMessage());
                $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Verifikasi belum dapat diproses. Silakan muat ulang halaman dan coba kembali.'];
            }
        }
    } elseif ($aksi === 'aktifkan_mitra') {
        $user_id_input = $_POST['user_id'] ?? '';
        $user_id = filter_var($user_id_input, FILTER_VALIDATE_INT);
        $user_id = ($user_id !== false && $user_id > 0) ? (int) $user_id : 0;

        if ($user_id < 1) {
            $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Data mitra tidak valid.'];
        } else {
            $q = $pdo->prepare("
                UPDATE users
                SET status = 'aktif'
                WHERE id = ? AND role = 'mitra' AND status = 'pending'
            ");
            $q->execute([$user_id]);

            $_SESSION['flash_admin'] = $q->rowCount() > 0
                ? ['tipe' => 'sukses', 'teks' => 'Akun mitra berhasil diaktifkan.']
                : ['tipe' => 'error', 'teks' => 'Mitra tidak ditemukan atau sudah diproses.'];
        }
    } else {
        $_SESSION['flash_admin'] = ['tipe' => 'error', 'teks' => 'Aksi tidak dikenali.'];
    }

    header('Location: admin.php');
    exit;
}

// Untuk request GET, bersihkan transaksi kedaluwarsa sebelum menampilkan dashboard.
// Pada request POST, pengecekan kedaluwarsa dilakukan di dalam handler verifikasi
// agar keputusan Admin diproses secara konsisten dalam transaksi yang sama.
proses_kedaluwarsa_admin($pdo);

$ringkasan = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role = 'user') AS total_users,
        (SELECT COUNT(*) FROM users WHERE role = 'mitra') AS total_mitra,
        (SELECT COUNT(*) FROM bookings) AS total_bookings,
        (SELECT COUNT(*) FROM payments WHERE status = 'pending') AS pembayaran_pending
")->fetch();

$users = $pdo->query("
    SELECT id, nama, email, no_hp, role, status, created_at
    FROM users
    WHERE role IN ('user', 'mitra')
    ORDER BY created_at DESC
")->fetchAll();

$bookings = $pdo->query("
    SELECT
        bookings.kode_booking,
        users.nama AS nama_user,
        courts.nama AS nama_lapangan,
        bookings.tanggal,
        bookings.jam_mulai,
        bookings.jam_selesai,
        bookings.total_harga,
        bookings.status,
        bookings.created_at
    FROM bookings
    JOIN users ON users.id = bookings.user_id
    JOIN courts ON courts.id = bookings.court_id
    ORDER BY bookings.created_at DESC
")->fetchAll();

$payments = $pdo->query("
    SELECT
        payments.id AS payment_id,
        bookings.id AS booking_id,
        bookings.kode_booking,
        bookings.status AS status_booking,
        bookings.expired_at,
        users.nama AS nama_user,
        payments.jumlah,
        payments.metode,
        payments.status,
        payments.paid_at
    FROM payments
    JOIN bookings ON bookings.id = payments.booking_id
    JOIN users ON users.id = bookings.user_id
    ORDER BY payments.id DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | Padel Booking</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="navbar">
  <span class="brand">🎾 Padel Booking | Admin</span>
  <span>Halo, <?= e($_SESSION['user']['nama']) ?> <a href="logout.php">Logout</a></span>
</div>

<div class="container">
  <?php if ($pesan_admin): ?>
    <div class="alert <?= $pesan_admin['tipe'] === 'sukses' ? 'alert-sukses' : 'alert-error' ?>"><?= e($pesan_admin['teks']) ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>Dashboard Admin</h2>
    <p>Total pengguna: <strong><?= e($ringkasan['total_users']) ?></strong></p>
    <p>Total mitra: <strong><?= e($ringkasan['total_mitra']) ?></strong></p>
    <p>Total booking: <strong><?= e($ringkasan['total_bookings']) ?></strong></p>
    <p>Pembayaran menunggu: <strong><?= e($ringkasan['pembayaran_pending']) ?></strong></p>
  </div>

  <div class="card">
    <h2>Data Pengguna</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>No. HP</th>
            <th>Role</th>
            <th>Status</th>
            <th>Tanggal Daftar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$users): ?>
            <tr><td colspan="7">Belum ada pengguna terdaftar.</td></tr>
          <?php else: ?>
            <?php foreach ($users as $user): ?>
              <tr>
                <td><?= e($user['nama']) ?></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['no_hp'] ?: '-') ?></td>
                <td><?= e(ucfirst($user['role'])) ?></td>
                <td><span class="badge <?= $user['status'] === 'aktif' ? 'badge-paid' : 'badge-pending' ?>"><?= e(ucfirst($user['status'])) ?></span></td>
                <td><?= e($user['created_at'] ?: '-') ?></td>
                <td>
                  <?php if ($user['role'] === 'mitra' && $user['status'] === 'pending'): ?>
                    <form method="post" style="display:inline-block;">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                      <input type="hidden" name="aksi" value="aktifkan_mitra">
                      <input type="hidden" name="user_id" value="<?= e($user['id']) ?>">
                      <button type="submit" class="btn btn-kecil">Aktifkan Mitra</button>
                    </form>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2>Data Booking</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Pengguna</th>
            <th>Lapangan</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Total</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$bookings): ?>
            <tr><td colspan="7">Belum ada booking.</td></tr>
          <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
              <tr>
                <td><?= e($booking['kode_booking']) ?></td>
                <td><?= e($booking['nama_user']) ?></td>
                <td><?= e($booking['nama_lapangan']) ?></td>
                <td><?= e($booking['tanggal']) ?></td>
                <td><?= e(substr($booking['jam_mulai'], 0, 5)) ?>–<?= e(substr($booking['jam_selesai'], 0, 5)) ?></td>
                <td>Rp<?= e(number_format((int) $booking['total_harga'], 0, ',', '.')) ?></td>
                <td><span class="badge badge-<?= e($booking['status']) ?>"><?= e(ucfirst($booking['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2>Data Pembayaran</h2>
    <p style="margin-bottom: 12px; color: var(--abu); font-size: 14px;">Periksa pembayaran melalui kanal pembayaran yang digunakan, kemudian pilih tindakan verifikasi.</p>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode Booking</th>
            <th>Pengguna</th>
            <th>Jumlah</th>
            <th>Metode</th>
            <th>Status</th>
            <th>Waktu Bayar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$payments): ?>
            <tr><td colspan="7">Belum ada data pembayaran.</td></tr>
          <?php else: ?>
            <?php foreach ($payments as $payment): ?>
              <tr>
                <td><?= e($payment['kode_booking']) ?></td>
                <td><?= e($payment['nama_user']) ?></td>
                <td>Rp<?= e(number_format((int) $payment['jumlah'], 0, ',', '.')) ?></td>
                <td><?= e($payment['metode'] ?: '-') ?></td>
                <td>
                  <span class="badge <?= $payment['status'] === 'success' ? 'badge-paid' : ($payment['status'] === 'failed' ? 'badge-cancelled' : 'badge-pending') ?>">
                    <?= e(ucfirst($payment['status'])) ?>
                  </span>
                </td>
                <td><?= e($payment['paid_at'] ?: '-') ?></td>
                <td>
                  <?php if ($payment['status'] === 'pending' && $payment['status_booking'] === 'pending'): ?>
                    <form method="post" style="display:inline-block; margin: 2px;">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                      <input type="hidden" name="aksi" value="verifikasi_pembayaran">
                      <input type="hidden" name="payment_id" value="<?= e($payment['payment_id']) ?>">
                      <input type="hidden" name="keputusan" value="success">
                      <button type="submit" class="btn btn-kecil">Setujui</button>
                    </form>
                    <form method="post" style="display:inline-block; margin: 2px;" onsubmit="return confirm('Tolak pembayaran ini?')">
                      <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                      <input type="hidden" name="aksi" value="verifikasi_pembayaran">
                      <input type="hidden" name="payment_id" value="<?= e($payment['payment_id']) ?>">
                      <input type="hidden" name="keputusan" value="failed">
                      <button type="submit" class="btn btn-kecil btn-merah">Tolak</button>
                    </form>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
