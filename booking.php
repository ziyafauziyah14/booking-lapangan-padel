<?php
require 'includes/init.php';
wajib_role('user');

$user = $_SESSION['user'];
$error = '';
$sukses = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $court_id = (int) ($_POST['court_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $jam_mulai = $_POST['jam_mulai'] ?? '';
    $jam_selesai = $_POST['jam_selesai'] ?? '';

    // Validasi input dasar
    if (!$court_id || !$tanggal || !$jam_mulai || !$jam_selesai) {
        $error = 'Semua data booking wajib diisi.';
    } elseif ($jam_selesai <= $jam_mulai) {
        $error = 'Jam selesai harus lebih besar dari jam mulai.';
    } elseif ($jam_mulai < '06:00' || $jam_selesai > '22:00') {
        $error = 'Booking hanya tersedia pukul 06:00 sampai 22:00.';
    } elseif ($tanggal < date('Y-m-d')) {
        $error = 'Tanggal booking tidak boleh sebelum hari ini.';
    } else {
        // Cek lapangan aktif
        $q = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND status = 'aktif'");
        $q->execute([$court_id]);
        $court = $q->fetch();

        if (!$court) {
            $error = 'Lapangan tidak ditemukan atau sedang tidak aktif.';
        } else {
            // Cek apakah jadwal bentrok dengan booking lain
            $q = $pdo->prepare("
                SELECT id
                FROM bookings
                WHERE court_id = ?
                  AND tanggal = ?
                  AND status NOT IN ('cancelled', 'expired')
                  AND jam_mulai < ?
                  AND jam_selesai > ?
                LIMIT 1
            ");
            $q->execute([$court_id, $tanggal, $jam_selesai, $jam_mulai]);

            if ($q->fetch()) {
                $error = 'Jadwal tersebut sudah dibooking. Silakan pilih jam lain.';
            } else {
                // Hitung harga per jam berdasarkan pricing_rules
                $mulai = new DateTime($jam_mulai);
                $selesai = new DateTime($jam_selesai);

                $total_harga = 0;
                $waktu = clone $mulai;

                while ($waktu < $selesai) {
                    $jam_awal = $waktu->format('H:i:s');
                    $next = clone $waktu;
                    $next->modify('+1 hour');

                    if ($next > $selesai) {
                        $next = clone $selesai;
                    }

                    $jam_akhir = $next->format('H:i:s');
                    $hari = date('N', strtotime($tanggal));
                    $tipe_hari = ($hari >= 6) ? 'weekend' : 'weekday';

                    $q = $pdo->prepare("
                        SELECT harga_per_jam
                        FROM pricing_rules
                        WHERE tipe_hari = ?
                          AND jam_mulai <= ?
                          AND jam_selesai >= ?
                        LIMIT 1
                    ");
                    $q->execute([$tipe_hari, $jam_awal, $jam_akhir]);
                    $harga = $q->fetch();

                    if (!$harga) {
                        $error = 'Harga untuk jam booking tersebut tidak tersedia.';
                        break;
                    }

                    $total_harga += (int) $harga['harga_per_jam'];
                    $waktu = $next;
                }

                if (!$error) {
                    $kode_booking = 'PDL-' . date('YmdHis') . '-' . random_int(100, 999);

                    $q = $pdo->prepare("
                        INSERT INTO bookings
                        (kode_booking, user_id, court_id, tanggal, jam_mulai, jam_selesai, total_harga, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                    ");
                    $q->execute([
                        $kode_booking,
                        $user['id'],
                        $court_id,
                        $tanggal,
                        $jam_mulai,
                        $jam_selesai,
                        $total_harga
                    ]);

                    // Langsung arahkan ke halaman pembayaran milik Orang 3
                    header("Location: pembayaran.php");
                    exit;
                }
            }
        }
    }
}

// Ambil daftar lapangan aktif
$courts = $pdo->query("SELECT id, nama, tipe FROM courts WHERE status = 'aktif' ORDER BY id")->fetchAll();

// Ambil aturan harga untuk kalkulator estimasi real-time di frontend
$pricing_rules = $pdo->query("SELECT tipe_hari, jam_mulai, jam_selesai, harga_per_jam FROM pricing_rules")->fetchAll(PDO::FETCH_ASSOC);

// Ambil jadwal yang sudah terisi mulai hari ini untuk info ke user
$booked_slots = $pdo->query("
    SELECT b.tanggal, b.jam_mulai, b.jam_selesai, c.nama AS nama_lapangan
    FROM bookings b
    JOIN courts c ON b.court_id = c.id
    WHERE b.tanggal >= CURDATE()
      AND b.status NOT IN ('cancelled', 'expired')
    ORDER BY b.tanggal ASC, b.jam_mulai ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Lapangan | Padel Booking</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .price-preview {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.92rem;
            display: none;
        }
        .booked-box {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: left;
            font-size: 0.85rem;
        }
        .booked-box h3 {
            margin: 0 0 8px 0;
            font-size: 0.95rem;
        }
        .booked-item {
            background: #fef2f2;
            color: #991b1b;
            padding: 6px 10px;
            border-radius: 6px;
            margin-bottom: 6px;
        }
    </style>
</head>

<body>

<div class="auth-wrap">
    <div class="auth-card">

        <div class="logo">🎾</div>

        <h1>Booking Lapangan</h1>

        <p class="sub">
            Halo, <?= e($user['nama']) ?>!
            Silakan pilih jadwal bermain.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($sukses): ?>
            <div class="alert alert-sukses">
                <?= e($sukses) ?>
            </div>
        <?php endif; ?>

        <form method="post" id="formBooking">

            <div class="form-group">
                <label>Lapangan</label>
                <select name="court_id" required>
                    <option value="">-- Pilih Lapangan --</option>
                    <?php foreach ($courts as $court): ?>
                        <option value="<?= $court['id'] ?>" <?= (($_POST['court_id'] ?? '') == $court['id']) ? 'selected' : '' ?>>
                            <?= e($court['nama']) ?> - <?= e(ucfirst($court['tipe'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Tanggal</label>
                <input
                    type="date"
                    name="tanggal"
                    id="tanggal"
                    min="<?= date('Y-m-d') ?>"
                    value="<?= e($_POST['tanggal'] ?? date('Y-m-d')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Jam Mulai</label>
                <select name="jam_mulai" id="jam_mulai" required>
                    <option value="">-- Pilih Jam Mulai --</option>
                    <?php for ($jam = 6; $jam <= 21; $jam++): 
                        $val = sprintf('%02d:00', $jam); ?>
                        <option value="<?= $val ?>" <?= (($_POST['jam_mulai'] ?? '') == $val) ? 'selected' : '' ?>>
                            <?= $val ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Jam Selesai</label>
                <select name="jam_selesai" id="jam_selesai" required>
                    <option value="">-- Pilih Jam Selesai --</option>
                    <?php for ($jam = 7; $jam <= 22; $jam++): 
                        $val = sprintf('%02d:00', $jam); ?>
                        <option value="<?= $val ?>" <?= (($_POST['jam_selesai'] ?? '') == $val) ? 'selected' : '' ?>>
                            <?= $val ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <!-- Fitur Unggulan: Estimasi Harga Dynamic Pricing Real-Time -->
            <div id="pricePreview" class="price-preview"></div>

            <button type="submit" class="btn">
                Booking & Lanjut Bayar
            </button>

        </form>

        <!-- Info Jadwal Sudah Terisi -->
        <div class="booked-box">
            <h3>Jadwal Sudah Terisi (Terdekat):</h3>
            <?php if (empty($booked_slots)): ?>
                <p style="color: #6b7280; margin: 0;">Semua slot jadwal masih kosong.</p>
            <?php else: ?>
                <?php foreach ($booked_slots as $slot): ?>
                    <div class="booked-item">
                        <strong><?= e($slot['nama_lapangan']) ?></strong> •
                        <?= date('d M Y', strtotime($slot['tanggal'])) ?>
                        (<?= substr($slot['jam_mulai'], 0, 5) ?> - <?= substr($slot['jam_selesai'], 0, 5) ?>)
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <p class="bawah">
            <a href="pembayaran.php">Lihat Tagihan / Pembayaran</a> •
            <a href="logout.php">Logout</a>
        </p>

    </div>
</div>

<script>
const pricingRules = <?= json_encode($pricing_rules) ?>;

function hitungEstimasi() {
    const tanggal = document.getElementById('tanggal').value;
    const jamMulai = document.getElementById('jam_mulai').value;
    const jamSelesai = document.getElementById('jam_selesai').value;
    const preview = document.getElementById('pricePreview');

    if (!tanggal || !jamMulai || !jamSelesai || jamSelesai <= jamMulai) {
        preview.style.display = 'none';
        return;
    }

    const dateObj = new Date(tanggal + 'T00:00:00');
    const day = dateObj.getDay(); // 0 = Minggu, 6 = Sabtu
    const tipeHari = (day === 0 || day === 6) ? 'weekend' : 'weekday';

    let startHour = parseInt(jamMulai.split(':')[0], 10);
    let endHour = parseInt(jamSelesai.split(':')[0], 10);
    let total = 0;
    let valid = true;

    for (let h = startHour; h < endHour; h++) {
        const jamAwal = String(h).padStart(2, '0') + ':00:00';
        const jamAkhir = String(h + 1).padStart(2, '0') + ':00:00';

        const rule = pricingRules.find(r =>
            r.tipe_hari === tipeHari &&
            r.jam_mulai <= jamAwal &&
            r.jam_selesai >= jamAkhir
        );

        if (rule) {
            total += parseInt(rule.harga_per_jam, 10);
        } else {
            valid = false;
            break;
        }
    }

    if (valid && total > 0) {
        const durasi = endHour - startHour;
        const labelHari = tipeHari === 'weekend' ? 'Weekend' : 'Weekday';
        preview.innerHTML = `
            <strong>Estimasi Total (${durasi} Jam - ${labelHari}):</strong><br>
            <span style="font-size: 1.15rem; font-weight: bold;">Rp ${total.toLocaleString('id-ID')}</span>
        `;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

document.getElementById('tanggal').addEventListener('change', hitungEstimasi);
document.getElementById('jam_mulai').addEventListener('change', hitungEstimasi);
document.getElementById('jam_selesai').addEventListener('change', hitungEstimasi);
</script>

</body>
</html>