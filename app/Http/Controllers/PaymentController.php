<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\BookingPaymentService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request, BookingPaymentService $service)
    {
        $userId = (int) $request->user()->id;
        $service->sync($userId);
        $query = Booking::query()->where('user_id', $userId);
        $available = (clone $query)->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhere('expired_at', '>', now()))
            ->whereDoesntHave('payments', fn ($q) => $q->whereIn('status', ['pending', 'success']))
            ->with('court')->latest()->get();
        $active = (clone $query)->where('status', 'pending')->where('expired_at', '>', now())
            ->with(['court', 'latestPayment'])->orderBy('expired_at')->get();
        $history = $query->with(['court', 'latestPayment'])->latest()->paginate(15)->withQueryString();
        $selected = $request->validate(['booking_id' => 'nullable|integer|min:1'])['booking_id'] ?? null;
        $methods = BookingPaymentService::METHODS;
        return view('transactions.payment', compact('available', 'active', 'history', 'selected', 'methods'));
    }

    public function store(Request $request, BookingPaymentService $service)
    {
        $data = $request->validate(['booking_id' => 'required|integer|min:1', 'metode' => ['required', Rule::in(array_keys(BookingPaymentService::METHODS))]]);
        $error = $service->submit((int) $data['booking_id'], (int) $request->user()->id, $data['metode']);
        return redirect()->route('user.payment')->with($error ? 'error' : 'sukses', $error ?? 'Permintaan pembayaran dikirim. Selesaikan pembayaran dan tunggu verifikasi admin.');
    }

    public function expire(Request $request, Booking $booking, BookingPaymentService $service)
    {
        $expired = $service->expireForUser((int) $booking->id, (int) $request->user()->id);
        return redirect()->route('user.payment')->with($expired ? 'sukses' : 'error', $expired ? 'Waktu pembayaran telah berakhir.' : 'Booking belum kedaluwarsa atau sudah diproses.');
    }
}
