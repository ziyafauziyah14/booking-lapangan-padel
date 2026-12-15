<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class BookingPaymentService
{
    public const METHODS = ['transfer_bank' => 'Transfer Bank', 'e_wallet' => 'E-Wallet'];

    // Semua perubahan transaksi mengunci booking terlebih dahulu.
    private function lock(int $id): Booking
    {
        return Booking::query()->lockForUpdate()->findOrFail($id);
    }

    private function closePending(Booking $booking, string $status): void
    {
        $booking->payments()->where('status', 'pending')->update(['status' => 'failed']);
        $booking->status = $status;
        $booking->save();
    }

    private function expireLocked(Booking $booking): bool
    {
        if ($booking->status !== 'pending') {
            return false;
        }
        // Kompatibilitas dengan transaksi lama yang belum punya batas waktu.
        if ($booking->expired_at === null && $booking->payments()->where('status', 'pending')->exists()) {
            $booking->expired_at = now()->addMinutes(15);
            $booking->save();
        }
        if ($booking->expired_at !== null && $booking->expired_at->lte(now())) {
            $this->closePending($booking, 'expired');
            return true;
        }
        return false;
    }

    public function sync(?int $userId = null): int
    {
        $count = 0;
        Booking::query()->where('status', 'pending')
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->where(fn ($q) => $q->where('expired_at', '<=', now())
                ->orWhere(fn ($q) => $q->whereNull('expired_at')->whereHas('payments', fn ($p) => $p->where('status', 'pending'))))
            ->select('id')->chunkById(100, function ($rows) use (&$count, $userId) {
                foreach ($rows as $row) {
                    $count += (int) DB::transaction(function () use ($row, $userId) {
                        $booking = Booking::query()->lockForUpdate()->find($row->id);
                        return $booking && ($userId === null || (int) $booking->user_id === $userId)
                            && $this->expireLocked($booking);
                    }, 3);
                }
            });
        return $count;
    }

    public function expireForUser(int $id, int $userId): bool
    {
        return DB::transaction(function () use ($id, $userId) {
            $booking = $this->lock($id);
            abort_unless((int) $booking->user_id === $userId, 404);
            return $this->expireLocked($booking) || $booking->status === 'expired';
        }, 3);
    }

    // null berarti berhasil; pesan string berarti tindakan ditolak.
    public function submit(int $id, int $userId, string $method): ?string
    {
        abort_unless(isset(self::METHODS[$method]), 422);
        return DB::transaction(function () use ($id, $userId, $method) {
            $booking = $this->lock($id);
            abort_unless((int) $booking->user_id === $userId, 404);
            if ($this->expireLocked($booking)) {
                return 'Waktu pembayaran sudah habis.';
            }
            if ($booking->status !== 'pending' || $booking->payments()->whereIn('status', ['pending', 'success'])->exists()) {
                return 'Booking sudah diproses atau pembayaran telah dikirim.';
            }
            if ($booking->expired_at === null) {
                $booking->expired_at = now()->addMinutes(15);
                $booking->save();
            }
            if ($this->expireLocked($booking)) {
                return 'Waktu pembayaran sudah habis.';
            }
            $booking->payments()->create([
                'jumlah' => $booking->total_harga,
                'metode' => self::METHODS[$method],
                'status' => 'pending',
            ]);
            return null;
        }, 3);
    }

    public function verify(Payment $payment, string $decision): ?string
    {
        abort_unless(in_array($decision, ['success', 'failed'], true), 422);
        return DB::transaction(function () use ($payment, $decision) {
            $booking = $this->lock((int) $payment->booking_id);
            $payment = $booking->payments()->lockForUpdate()->findOrFail($payment->id);
            if ($this->expireLocked($booking)) {
                return 'Waktu pembayaran habis. Booking menjadi expired.';
            }
            if ($payment->status !== 'pending' || $booking->status !== 'pending') {
                return 'Pembayaran sudah diproses atau booking tidak aktif.';
            }
            if ($booking->payments()->where('status', 'success')->exists()) {
                return 'Sudah ada pembayaran berhasil untuk booking ini.';
            }
            if ($decision === 'failed') {
                $this->closePending($booking, 'cancelled');
                return null;
            }
            if ($payment->jumlah !== $booking->total_harga) {
                return 'Jumlah pembayaran tidak sesuai dengan total booking.';
            }
            $payment->update(['status' => 'success', 'paid_at' => now()]);
            $booking->payments()->where('id', '!=', $payment->id)->where('status', 'pending')->update(['status' => 'failed']);
            $booking->status = 'paid';
            $booking->save();
            return null;
        }, 3);
    }
}
