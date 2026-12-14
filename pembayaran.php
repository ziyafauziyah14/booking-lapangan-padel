<?php
require 'includes/init.php';

wajib_role('user');

$user = $_SESSION['user'];
$error = '';
$sukses = '';

// Ambil pesan sukses dari proses booking.
if (!empty($_SESSION['flash_success'])) {
    $sukses = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

// Ambil ID booking dari URL untuk memilih booking otomatis.
$booking_terpilih = filter_var(
    $_GET['booking_id'] ?? 0,
    FILTER_VALIDATE_INT
);

if ($booking_terpilih === false || $booking_terpilih < 1) {
    $booking_terpilih = 0;
}

$metode_pembayaran = [
    'transfer_bank' => 'Transfer Bank',
    'e_wallet' => 'E-Wallet',
];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

/**
 * Mengubah booking yang melewati batas pembayaran menjadi expired.
 * Fungsi ini hanya memproses booking milik user yang sedang login.
 */
function proses_kedaluwarsa_pembayaran(PDO $pdo, int $user_id, ?int $booking_id = null): int
{
    if ($booking_id !== null && $booking_id < 1) {
        return 0;
    }

    $pdo->beginTransaction();

    try {
        $sql = "
            SELECT id
            FROM bookings
            WHERE user_id = ?
              AND status = 'pending'
              AND expired_at IS NOT NULL
              AND expired_at <= NOW()
        ";
        $params = [$user_id];

        if ($booking_id !== null) {
            $sql .= " AND id = ?";
            $params[] = $booking_id;
        }

        // Selalu kunci booking lebih dahulu agar urutan lock konsisten dengan admin.
        $sql .= " ORDER BY id FOR UPDATE";
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $booking_ids = $q->fetchAll(PDO::FETCH_COLUMN);

        if (!$booking_ids) {
            $pdo->commit();
            return 0;
        }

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

        $pdo->commit();
        return count($booking_ids);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// Pembayaran pending dari versi sebelumnya yang belum memiliki expired_at
// diberi batas waktu saat pertama kali modul pembayaran dibuka.
$q = $pdo->prepare("
    UPDATE bookings
    JOIN payments ON payments.booking_id = bookings.id
    SET bookings.expired_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE)
    WHERE bookings.user_id = ?
      AND bookings.status = 'pending'
      AND bookings.expired_at IS NULL
      AND payments.status = 'pending'
");
$q->execute([$user['id']]);

// Menyelesaikan booking yang sudah melewati batas waktu sebelum menampilkan data.
proses_kedaluwarsa_pembayaran($pdo, (int) $user['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_input = $_POST['csrf_token'] ?? '';

    if (!is_string($token_input) || !hash_equals($csrf_token, $token_input)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $aksi = $_POST['aksi'] ?? 'buat_pembayaran';

        if ($aksi === 'kedaluwarsa') {
            // Timer hanya meminta server memeriksa satu booking milik user ini.
            $booking_input = $_POST['booking_id'] ?? '';
            $booking_id = filter_var($booking_input, FILTER_VALIDATE_INT);

            if ($booking_id === false || $booking_id < 1) {
                $error = 'Data booking untuk pemeriksaan kedaluwarsa tidak valid.';
            } else {
                proses_kedaluwarsa_pembayaran($pdo, (int) $user['id'], (int) $booking_id);

                $q = $pdo->prepare("SELECT status FROM bookings WHERE id = ? AND user_id = ? LIMIT 1");
                $q->execute([$booking_id, $user['id']]);
                $status_booking = $q->fetchColumn();

                if ($status_booking === 'expired') {
                    $sukses = 'Waktu pembayaran telah berakhir. Booking yang belum dibayar tidak lagi aktif.';
                } elseif ($status_booking === 'pending') {
                    $error = 'Server belum mengonfirmasi kedaluwarsa. Muat ulang halaman untuk menyinkronkan waktu pembayaran.';
                } else {
                    $error = 'Booking tidak ditemukan atau sudah diproses.';
                }
            }
        } else {
            $booking_input = $_POST['booking_id'] ?? '';
            $booking_id = filter_var($booking_input, FILTER_VALIDATE_INT);
            $booking_id = ($booking_id !== false && $booking_id > 0) ? (int) $booking_id : 0;
            $metode = $_POST['metode'] ?? '';

            if ($booking_id < 1 || !is_string($metode) || !isset($metode_pembayaran[$metode])) {
                $error = 'Booking dan metode pembayaran wajib dipilih.';
            } else {
                $pdo->beginTransaction();

                try {
                    $q = $pdo->prepare("
                        SELECT id, total_harga, expired_at,
                               (expired_at IS NOT NULL AND expired_at <= NOW()) AS sudah_kedaluwarsa
                        FROM bookings
                        WHERE id = ? AND user_id = ? AND status = 'pending'
                        FOR UPDATE
                    ");
                    $q->execute([$booking_id, $user['id']]);
                    $booking = $q->fetch();

                    if (!$booking) {
                        $pdo->rollBack();
                        $error = 'Booking tidak ditemukan atau sudah tidak dapat dibayar.';
                    } elseif ((int) $booking['sudah_kedaluwarsa'] === 1) {
                        $q = $pdo->prepare("UPDATE payments SET status = 'failed' WHERE booking_id = ? AND status = 'pending'");
                        $q->execute([$booking_id]);
                        $q = $pdo->prepare("UPDATE bookings SET status = 'expired' WHERE id = ? AND status = 'pending'");
                        $q->execute([$booking_id]);
                        $pdo->commit();
                        $error = 'Waktu pembayaran booking ini sudah habis. Silakan buat booking baru.';
                    } else {
                        $q = $pdo->prepare("
                            SELECT id
                            FROM payments
                            WHERE booking_id = ? AND status IN ('pending', 'success')
                            LIMIT 1
                        ");
                        $q->execute([$booking_id]);

                        if ($q->fetch()) {
                            $pdo->rollBack();
                            $error = 'Pembayaran untuk booking ini sudah dikirim atau berhasil.';
                        } else {
                            // Gunakan batas waktu dari modul booking; jika belum ada, mulai 15 menit saat permintaan pertama dibuat.
                            // COALESCE menjaga batas waktu yang sudah ditetapkan oleh modul booking.
                            $q = $pdo->prepare("
                                UPDATE bookings
                                SET expired_at = COALESCE(expired_at, DATE_ADD(NOW(), INTERVAL 15 MINUTE))
                                WHERE id = ? AND user_id = ? AND status = 'pending'
                            ");
                            $q->execute([$booking_id, $user['id']]);

                            // Periksa kembali batas waktu tepat sebelum membuat transaksi pembayaran.
                            $q = $pdo->prepare("
                                SELECT (expired_at IS NOT NULL AND expired_at <= NOW()) AS sudah_kedaluwarsa
                                FROM bookings
                                WHERE id = ? AND user_id = ? AND status = 'pending'
                                FOR UPDATE
                            ");
                            $q->execute([$booking_id, $user['id']]);
                            $waktu_habis = $q->fetchColumn();

                            if ((int) $waktu_habis === 1) {
                                $q = $pdo->prepare("UPDATE bookings SET status = 'expired' WHERE id = ? AND status = 'pending'");
                                $q->execute([$booking_id]);
                                $pdo->commit();
                                $error = 'Waktu booking sudah habis. Silakan buat booking baru.';
                            } else {
                                $q = $pdo->prepare("
                                    INSERT INTO payments (booking_id, jumlah, metode, status)
                                    VALUES (?, ?, ?, 'pending')
                                ");
                                $q->execute([
                                    $booking['id'],
                                    $booking['total_harga'],
                                    $metode_pembayaran[$metode],
                                ]);

                                $pdo->commit();
                                $sukses = 'Permintaan pembayaran berhasil dibuat. Selesaikan pembayaran sebelum waktu habis dan tunggu verifikasi admin.';
                            }
                        }
                    }
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Gagal memproses pembayaran booking: ' . $e->getMessage());
                    $error = 'Pembayaran belum dapat diproses. Silakan muat ulang halaman dan coba kembali.';
                }
            }
        }
    }
}

// Booking yang sudah memiliki pembayaran pending akan menampilkan countdown.
$q = $pdo->prepare("
    SELECT
        bookings.id,
        bookings.kode_booking,
        bookings.tanggal,
        bookings.jam_mulai,
        bookings.jam_selesai,
        bookings.total_harga,
        bookings.expired_at,
        GREATEST(CEIL(TIMESTAMPDIFF(MICROSECOND, NOW(3), bookings.expired_at) / 1000000), 0) AS sisa_detik,
        payments.id AS payment_id,
        payments.metode
    FROM bookings
    JOIN payments ON payments.id = (
        SELECT pembayaran_aktif.id
        FROM payments AS pembayaran_aktif
        WHERE pembayaran_aktif.booking_id = bookings.id
          AND pembayaran_aktif.status = 'pending'
        ORDER BY pembayaran_aktif.id DESC
        LIMIT 1
    )
    WHERE bookings.user_id = ?
      AND bookings.status = 'pending'
      AND bookings.expired_at IS NOT NULL
      AND bookings.expired_at > NOW()
    ORDER BY bookings.created_at DESC
");
$q->execute([$user['id']]);
$pembayaran_aktif = $q->fetchAll();

// Booking yang belum memiliki pembayaran aktif dapat diproses.
$q = $pdo->prepare("
    SELECT
        id,
        kode_booking,
        tanggal,
        jam_mulai,
        jam_selesai,
        total_harga
    FROM bookings
    WHERE user_id = ?
      AND status = 'pending'
      AND (expired_at IS NULL OR expired_at > NOW())
      AND NOT EXISTS (
          SELECT 1
          FROM payments
          WHERE payments.booking_id = bookings.id
            AND payments.status IN ('pending', 'success')
      )
    ORDER BY created_at DESC
");
$q->execute([$user['id']]);
$booking_belum_dibayar = $q->fetchAll();

// Riwayat menampilkan status pembayaran terakhir untuk setiap booking.
$q = $pdo->prepare("
    SELECT
        bookings.kode_booking,
        bookings.tanggal,
        bookings.total_harga,
        bookings.status AS status_booking,
        (
            SELECT payments.status
            FROM payments
            WHERE payments.booking_id = bookings.id
            ORDER BY payments.id DESC
            LIMIT 1
        ) AS status_pembayaran,
        (
            SELECT payments.metode
            FROM payments
            WHERE payments.booking_id = bookings.id
            ORDER BY payments.id DESC
            LIMIT 1
        ) AS metode_pembayaran
    FROM bookings
    WHERE bookings.user_id = ?
    ORDER BY bookings.created_at DESC
");
$q->execute([$user['id']]);
$riwayat = $q->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pembayaran | Padel Booking</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .countdown { font-size: 24px; font-weight: 700; color: var(--hijau-gelap); letter-spacing: 1px; }
    .countdown-habis { color: var(--merah); }
    .payment-info { margin: 8px 0; color: var(--abu); font-size: 14px; }
    .payment-actions { margin-top: 12px; }
  </style>
</head>
<body>
<div class="navbar">
  <span class="brand">🎾 Padel Booking | Pembayaran</span>
  <span>Halo, <?= e($user['nama']) ?> <a href="booking.php">Booking</a> <a href="invoice.php">Invoice</a> <a href="logout.php">Logout</a></span>
</div>

<div class="container">
  <div class="card">
    <h2>Pembayaran Booking</h2>
    <p>Pilih booking yang belum dibayar dan metode pembayaran. Batas waktu pembayaran adalah 15 menit sesuai waktu kedaluwarsa booking. Setelah permintaan dikirim, pembayaran menunggu verifikasi admin.</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($sukses): ?>
      <div class="alert alert-sukses"><?= e($sukses) ?></div>
    <?php endif; ?>

    <?php if ($booking_belum_dibayar): ?>
      <div class="alert" style="background: var(--hijau-muda); color: var(--hijau-gelap);">Pembayaran pada versi ini masih menggunakan verifikasi manual oleh admin dan belum terhubung ke payment gateway.</div>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
        <input type="hidden" name="aksi" value="buat_pembayaran">
        <div class="form-group">
          <label for="booking_id">Booking</label>
          <select id="booking_id" name="booking_id" required>
            <option value="">-- Pilih Booking --</option>
            <?php foreach ($booking_belum_dibayar as $booking): ?>
              <option value="<?= e($booking['id']) ?>"
    <?= $booking_terpilih === (int) $booking['id'] ? 'selected' : '' ?> >
                <?= e($booking['kode_booking']) ?> -
                <?= e($booking['tanggal']) ?> -
                <?= e(substr($booking['jam_mulai'], 0, 5)) ?>–<?= e(substr($booking['jam_selesai'], 0, 5)) ?> -
                Rp<?= e(number_format((int) $booking['total_harga'], 0, ',', '.')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="metode">Metode Pembayaran</label>
          <select id="metode" name="metode" required>
            <option value="">-- Pilih Metode --</option>
            <?php foreach ($metode_pembayaran as $nilai => $label): ?>
              <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="btn">Kirim Pembayaran</button>
      </form>
    <?php else: ?>
      <p>Tidak ada booking yang menunggu pembayaran baru.</p>
    <?php endif; ?>
  </div>

  <?php if ($pembayaran_aktif): ?>
    <div class="card">
      <h2>Countdown Pembayaran</h2>
      <p>Selesaikan pembayaran sebelum waktu habis. Jika waktu mencapai nol, booking akan otomatis berstatus expired saat sistem memproses batas waktunya.</p>
      <?php foreach ($pembayaran_aktif as $item): ?>
        <div class="card" style="border: 1px solid var(--garis); box-shadow: none; margin-top: 14px;">
          <strong><?= e($item['kode_booking']) ?></strong>
          <p class="payment-info">
            <?= e($item['tanggal']) ?> · <?= e(substr($item['jam_mulai'], 0, 5)) ?>–<?= e(substr($item['jam_selesai'], 0, 5)) ?> ·
            <?= e($item['metode']) ?> · Rp<?= e(number_format((int) $item['total_harga'], 0, ',', '.')) ?>
          </p>
          <div class="countdown" data-countdown="<?= e($item['sisa_detik']) ?>" data-expire-form="form-expire-<?= e($item['id']) ?>">15:00</div>
          <span class="payment-info">Sisa waktu pembayaran</span>
          <form method="post" id="form-expire-<?= e($item['id']) ?>" class="payment-actions">
            <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
            <input type="hidden" name="aksi" value="kedaluwarsa">
            <input type="hidden" name="booking_id" value="<?= e($item['id']) ?>">
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="card">
    <h2>Riwayat Booking dan Pembayaran</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode Booking</th>
            <th>Tanggal</th>
            <th>Total</th>
            <th>Status Booking</th>
            <th>Status Pembayaran</th>
            <th>Metode</th>
            <th>Invoice</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$riwayat): ?>
            <tr><td colspan="7">Belum ada riwayat booking.</td></tr>
          <?php else: ?>
            <?php foreach ($riwayat as $item): ?>
              <tr>
                <td><?= e($item['kode_booking']) ?></td>
                <td><?= e($item['tanggal']) ?></td>
                <td>Rp<?= e(number_format((int) $item['total_harga'], 0, ',', '.')) ?></td>
                <td><span class="badge badge-<?= e($item['status_booking']) ?>"><?= e(ucfirst($item['status_booking'])) ?></span></td>
                <td>
                  <?php if ($item['status_pembayaran']): ?>
                    <span class="badge <?= $item['status_pembayaran'] === 'success' ? 'badge-paid' : ($item['status_pembayaran'] === 'failed' ? 'badge-cancelled' : 'badge-pending') ?>"><?= e(ucfirst($item['status_pembayaran'])) ?></span>
                  <?php else: ?>
                    -
                  <?php endif; ?>
                </td>
                <td><?= e($item['metode_pembayaran'] ?: '-') ?></td>
                <td><a href="invoice.php?kode_booking=<?= urlencode($item['kode_booking']) ?>">Lihat</a></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  const timers = document.querySelectorAll('[data-countdown]');

  timers.forEach(function (timer) {
    const remainingSeconds = Number(timer.dataset.countdown);
    const startedAt = performance.now();
    const form = document.getElementById(timer.dataset.expireForm || '');
    let sudahDikirim = false;
    let intervalId = null;

    if (!Number.isFinite(remainingSeconds) || remainingSeconds < 0) {
      timer.textContent = '--:--';
      timer.classList.add('countdown-habis');
      return;
    }

    function updateCountdown() {
      // Gunakan waktu monotonic browser, bukan jam perangkat yang bisa tidak akurat.
      const elapsed = Math.floor((performance.now() - startedAt) / 1000);
      const sisa = Math.max(0, remainingSeconds - elapsed);
      const menit = String(Math.floor(sisa / 60)).padStart(2, '0');
      const detik = String(sisa % 60).padStart(2, '0');
      timer.textContent = menit + ':' + detik;

      if (sisa <= 60) {
        timer.classList.add('countdown-habis');
      }

      // Beri jeda 2 detik setelah angka nol agar request tidak mendahului jam server.
      if (elapsed >= remainingSeconds + 2 && !sudahDikirim) {
        sudahDikirim = true;
        if (intervalId !== null) window.clearInterval(intervalId);

        // Server tetap menjadi sumber kebenaran untuk status expired.
        if (form) {
          if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
          } else {
            form.submit();
          }
        }
      }
    }

    updateCountdown();
    if (!sudahDikirim) {
      intervalId = window.setInterval(updateCountdown, 1000);
    }
  });
})();
</script>
</body>
</html>
