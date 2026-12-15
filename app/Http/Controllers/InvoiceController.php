<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingPaymentService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request, BookingPaymentService $service)
    {
        $data = $request->validate(['kode_booking' => 'nullable|string|max:30']);
        $service->sync((int) $request->user()->id);
        $query = Booking::query()->where('user_id', $request->user()->id)->with(['court', 'user', 'latestPayment']);
        if (!empty($data['kode_booking'])) {
            $booking = $query->where('kode_booking', $data['kode_booking'])->firstOrFail();
            return view('transactions.invoice-detail', compact('booking'));
        }
        $history = $query->latest()->paginate(15);
        return view('transactions.invoice', compact('history'));
    }
}
