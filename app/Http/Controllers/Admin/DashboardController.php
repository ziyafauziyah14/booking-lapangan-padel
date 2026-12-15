<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingPaymentService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, BookingPaymentService $service)
    {
        $data = $request->validate(['bulan' => 'nullable|date_format:Y-m']);
        $service->sync();
        $month = $data['bulan'] ?? now()->format('Y-m');
        $start = Carbon::createFromFormat('!Y-m', $month);
        $end = $start->copy()->addMonth();
        $summary = [
            'Pengguna' => User::where('role', 'user')->count(),
            'Mitra' => User::where('role', 'mitra')->count(),
            'Total booking' => Booking::count(),
            'Menunggu verifikasi' => Payment::where('status', 'pending')->whereHas('booking', fn ($q) => $q->where('status', 'pending'))->count(),
        ];
        $monthlyBookings = Booking::where('tanggal', '>=', $start->toDateString())->where('tanggal', '<', $end->toDateString());
        $monthlyCounts = $monthlyBookings->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $revenue = Payment::where('status', 'success')->where('paid_at', '>=', $start)->where('paid_at', '<', $end)->sum('jumlah');
        $trend = collect();
        for ($i = 5; $i >= 0; $i--) {
            $from = $start->copy()->subMonths($i);
            $trend->push(['label' => $from->format('M Y'), 'total' => Payment::where('status', 'success')->where('paid_at', '>=', $from)->where('paid_at', '<', $from->copy()->addMonth())->sum('jumlah')]);
        }
        $users = User::whereIn('role', ['user', 'mitra'])->latest()->paginate(10, ['*'], 'users_page')->withQueryString();
        $bookings = Booking::with(['user', 'court'])->latest()->paginate(10, ['*'], 'bookings_page')->withQueryString();
        $payments = Payment::with('booking.user')->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(10, ['*'], 'payments_page')->withQueryString();
        return view('admin.dashboard', compact('summary', 'month', 'monthlyCounts', 'revenue', 'trend', 'users', 'bookings', 'payments'));
    }

    public function verify(Request $request, Payment $payment, BookingPaymentService $service)
    {
        $data = $request->validate(['keputusan' => 'required|in:success,failed']);
        $error = $service->verify($payment, $data['keputusan']);
        $message = $data['keputusan'] === 'success' ? 'Pembayaran disetujui. Booking menjadi paid.' : 'Pembayaran ditolak. Booking dibatalkan.';
        return redirect()->route('admin.dashboard')->with($error ? 'error' : 'sukses', $error ?? $message);
    }

    public function activate(User $user)
    {
        $changed = User::whereKey($user->id)->where('role', 'mitra')->where('status', 'pending')->update(['status' => 'aktif']);
        return redirect()->route('admin.dashboard')->with($changed ? 'sukses' : 'error', $changed ? 'Mitra berhasil diaktifkan.' : 'Mitra tidak ditemukan atau sudah aktif.');
    }
}
