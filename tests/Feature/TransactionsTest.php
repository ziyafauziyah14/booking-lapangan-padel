<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionsTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role = 'user', string $status = 'aktif'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'status' => $status])->save();
        return $user;
    }

    private function booking(User $user, array $overrides = []): Booking
    {
        $court = Court::create(['nama' => 'Test court', 'tipe' => 'indoor', 'status' => 'aktif']);
        return Booking::create(array_merge([
            'kode_booking' => 'TEST-'.\Illuminate\Support\Str::random(12), 'user_id' => $user->id,
            'court_id' => $court->id, 'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00', 'total_harga' => 150000,
            'status' => 'pending', 'expired_at' => now()->addMinutes(15),
        ], $overrides));
    }

    public function test_user_submits_payment_and_admin_approves(): void
    {
        $user = $this->account();
        $booking = $this->booking($user);
        $this->actingAs($user)->get(route('user.payment'))->assertOk()->assertSee($booking->kode_booking);
        $this->post(route('user.payment.store'), ['booking_id' => $booking->id, 'metode' => 'transfer_bank', 'jumlah' => 1])->assertSessionHas('sukses');
        $payment = $booking->payments()->sole();
        $this->assertEquals(150000, $payment->jumlah);
        $this->assertEquals('pending', $booking->fresh()->status);
        $this->post(route('user.payment.store'), ['booking_id' => $booking->id, 'metode' => 'e_wallet'])->assertSessionHas('error');
        $this->assertEquals(1, $booking->payments()->count());
        $this->actingAs($this->account('admin'))->get(route('admin.dashboard'))->assertOk();
        $this->post(route('admin.payments.verify', $payment), ['keputusan' => 'success'])->assertSessionHas('sukses');
        $this->assertEquals('paid', $booking->fresh()->status);
        $this->assertEquals('success', $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->post(route('admin.payments.verify', $payment), ['keputusan' => 'success'])->assertSessionHas('error');
        $this->actingAs($user)->get(route('user.invoice', ['kode_booking' => $booking->kode_booking]))->assertOk()->assertSee('Cetak / Simpan PDF')->assertDontSee('bukan bukti pembayaran lunas');
    }

    public function test_other_user_cannot_access_booking_or_invoice_or_admin(): void
    {
        $booking = $this->booking($this->account());
        $this->actingAs($this->account())->post(route('user.payment.store'), ['booking_id' => $booking->id, 'metode' => 'e_wallet'])->assertNotFound();
        $this->post(route('user.payment.expire', $booking))->assertNotFound();
        $this->get(route('user.invoice', ['kode_booking' => $booking->kode_booking]))->assertNotFound();
        $this->get(route('admin.dashboard'))->assertRedirect(route('user.booking'));
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_expired_payment_cannot_be_approved(): void
    {
        $booking = $this->booking($this->account(), ['expired_at' => now()->subSecond()]);
        $payment = $booking->payments()->create(['jumlah' => 150000, 'metode' => 'E-Wallet', 'status' => 'pending']);
        $this->actingAs($this->account('admin'))->post(route('admin.payments.verify', $payment), ['keputusan' => 'success'])->assertSessionHas('error');
        $this->assertEquals('expired', $booking->fresh()->status);
        $this->assertEquals('failed', $payment->fresh()->status);
    }

    public function test_rejection_cancels_booking_and_mitra_activation(): void
    {
        $booking = $this->booking($this->account());
        $payment = $booking->payments()->create(['jumlah' => 150000, 'metode' => 'E-Wallet', 'status' => 'pending']);
        $mitra = $this->account('mitra', 'pending');
        $this->actingAs($this->account('admin'))->post(route('admin.payments.verify', $payment), ['keputusan' => 'failed'])->assertSessionHas('sukses');
        $this->assertEquals('cancelled', $booking->fresh()->status);
        $this->assertEquals('failed', $payment->fresh()->status);
        $this->post(route('admin.mitra.activate', $mitra))->assertSessionHas('sukses');
        $this->assertEquals('aktif', $mitra->fresh()->status);
    }

    public function test_scheduler_expires_bookings_and_preserves_existing_deadline(): void
    {
        $user = $this->account();
        $expired = $this->booking($user, ['expired_at' => now()->subMinute()]);
        $active = $this->booking($user, ['expired_at' => now()->addMinutes(3)]);
        $deadline = $active->expired_at->toDateTimeString();
        $this->actingAs($user)->post(route('user.payment.store'), ['booking_id' => $active->id, 'metode' => 'e_wallet'])->assertSessionHas('sukses');
        $this->assertEquals($deadline, $active->fresh()->expired_at->toDateTimeString());
        $this->artisan('bookings:expire')->assertExitCode(0);
        $this->assertEquals('expired', $expired->fresh()->status);
        $this->assertEquals('pending', $active->fresh()->status);
    }

    public function test_wrong_amount_is_not_approved(): void
    {
        $booking = $this->booking($this->account());
        $payment = $booking->payments()->create(['jumlah' => 1, 'metode' => 'Transfer Bank', 'status' => 'pending']);
        $this->actingAs($this->account('admin'))->post(route('admin.payments.verify', $payment), ['keputusan' => 'success'])->assertSessionHas('error');
        $this->assertEquals('pending', $booking->fresh()->status);
        $this->assertEquals('pending', $payment->fresh()->status);
    }
}
