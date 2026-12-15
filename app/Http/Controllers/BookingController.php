<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Models\PricingRule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['user', 'court', 'payments'])->latest();

        if (Auth::check() && Auth::user()->role === 'user') {
            $query->where('user_id', Auth::id());
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('kode_booking', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $bookings = $query->paginate(10)->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create()
    {
        $courts = Court::where('status', 'aktif')->get();
        $pricingRules = PricingRule::all();

        return view('bookings.create', compact('courts', 'pricingRules'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'court_id'    => ['required', 'exists:courts,id'],
            'tanggal'     => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai'   => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
        ]);

        $bentrok = Booking::where('court_id', $request->court_id)
            ->whereDate('tanggal', $request->tanggal)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->where(function ($q) use ($request) {
                $q->where('jam_mulai', '<', $request->jam_selesai)
                  ->where('jam_selesai', '>', $request->jam_mulai);
            })
            ->exists();

        if ($bentrok) {
            return back()
                ->withInput()
                ->withErrors(['jam_mulai' => 'Jadwal bentrok! Lapangan sudah dibooking pada tanggal dan rentang jam tersebut.']);
        }

        $totalHarga = $this->hitungDynamicPricing($request->tanggal, $request->jam_mulai, $request->jam_selesai);
        $kodeBooking = 'PDL-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        $booking = Booking::create([
            'kode_booking' => $kodeBooking,
            'user_id'      => Auth::id() ?? 1,
            'court_id'     => $request->court_id,
            'tanggal'      => $request->tanggal,
            'jam_mulai'    => $request->jam_mulai,
            'jam_selesai'  => $request->jam_selesai,
            'total_harga'  => $totalHarga,
            'status'       => 'pending',
            'expired_at'   => now()->addMinutes(30),
        ]);

        return redirect()->route('bookings.show', $booking->id)
            ->with('success', 'Booking berhasil dibuat! Silakan lakukan pembayaran sebelum batas waktu.');
    }

    public function show(Booking $booking)
    {
        $booking->load(['user', 'court', 'payments']);
        return view('bookings.show', compact('booking'));
    }

    public function edit(Booking $booking)
    {
        $courts = Court::where('status', 'aktif')->get();
        return view('bookings.edit', compact('booking', 'courts'));
    }

    public function update(Request $request, Booking $booking)
    {
        $request->validate([
            'court_id'    => ['required', 'exists:courts,id'],
            'tanggal'     => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai'   => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'status'      => ['nullable', 'in:pending,paid,cancelled,expired,completed'],
        ]);

        $bentrok = Booking::where('court_id', $request->court_id)
            ->where('id', '!=', $booking->id)
            ->whereDate('tanggal', $request->tanggal)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->where(function ($q) use ($request) {
                $q->where('jam_mulai', '<', $request->jam_selesai)
                  ->where('jam_selesai', '>', $request->jam_mulai);
            })
            ->exists();

        if ($bentrok) {
            return back()
                ->withInput()
                ->withErrors(['jam_mulai' => 'Jadwal reschedule bentrok dengan transaksi lain!']);
        }

        $isRescheduled = ($booking->tanggal != $request->tanggal or substr($booking->jam_mulai, 0, 5) != $request->jam_mulai);
        $totalHarga = $this->hitungDynamicPricing($request->tanggal, $request->jam_mulai, $request->jam_selesai);

        $booking->update([
            'court_id'          => $request->court_id,
            'tanggal_lama'      => $isRescheduled ? $booking->tanggal : $booking->tanggal_lama,
            'jam_mulai_lama'    => $isRescheduled ? $booking->jam_mulai : $booking->jam_mulai_lama,
            'jumlah_reschedule' => $isRescheduled ? $booking->jumlah_reschedule + 1 : $booking->jumlah_reschedule,
            'tanggal'           => $request->tanggal,
            'jam_mulai'         => $request->jam_mulai,
            'jam_selesai'       => $request->jam_selesai,
            'total_harga'       => $totalHarga,
            'status'            => $request->status ?? $booking->status,
        ]);

        return redirect()->route('bookings.index')->with('success', 'Data booking berhasil diperbarui!');
    }

    public function destroy(Booking $booking)
    {
        $booking->update(['status' => 'cancelled']);
        return redirect()->route('bookings.index')->with('success', 'Booking berhasil dibatalkan.');
    }

    public function processPayment(Request $request, Booking $booking)
    {
        $request->validate([
            'metode'    => ['required', 'string', 'max:30'],
            'bukti_url' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $pathBukti = null;
        if ($request->hasFile('bukti_url')) {
            $pathBukti = $request->file('bukti_url')->store('bukti-pembayaran', 'public');
        }

        Payment::create([
            'booking_id' => $booking->id,
            'jumlah'     => $booking->total_harga,
            'metode'     => $request->metode,
            'bukti_url'  => $pathBukti,
            'status'     => 'success',
            'paid_at'    => now(),
        ]);

        $booking->update(['status' => 'paid']);

        return redirect()->route('bookings.invoice', $booking->id)
            ->with('success', 'Pembayaran berhasil dicatat! Berikut invoice Anda.');
    }

    public function invoice(Booking $booking)
    {
        $booking->load(['user', 'court', 'payments']);
        return view('bookings.invoice', compact('booking'));
    }

    public function exportCsv()
    {
        $bookings = Booking::with(['user', 'court'])->latest()->get();
        $fileName = 'laporan-booking-padel-' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function () use ($bookings) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Kode Booking', 'Pemesan', 'Lapangan', 'Tanggal', 'Jam Mulai', 'Jam Selesai', 'Total Harga', 'Status']);

            foreach ($bookings as $b) {
                fputcsv($file, [
                    $b->kode_booking,
                    $b->user->name ?? '-',
                    $b->court->nama ?? '-',
                    $b->tanggal,
                    $b->jam_mulai,
                    $b->jam_selesai,
                    $b->total_harga,
                    $b->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function hitungDynamicPricing(string $tanggal, string $jamMulai, string $jamSelesai): int
    {
        $carbonDate = Carbon::parse($tanggal);
        $tipeHari = $carbonDate->isWeekend() ? 'weekend' : 'weekday';

        $start = Carbon::createFromFormat('H:i', substr($jamMulai, 0, 5));
        $end   = Carbon::createFromFormat('H:i', substr($jamSelesai, 0, 5));

        $totalHarga = 0;

        while ($start < $end) {
            $currentHour = $start->format('H:i:s');

            $rule = PricingRule::where('tipe_hari', $tipeHari)
                ->where('jam_mulai', '<=', $currentHour)
                ->where('jam_selesai', '>', $currentHour)
                ->first();

            $hargaPerJam = $rule ? $rule->harga_per_jam : 150000;
            $totalHarga += $hargaPerJam;

            $start->addHour();
        }

        return $totalHarga;
    }
}