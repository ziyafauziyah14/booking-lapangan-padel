<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\User;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'max:50'],
            'tipe' => ['required', 'in:indoor,outdoor'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'mitra_id' => ['nullable', 'exists:users,id'],
        ];
    }

    public function index(Request $request)
    {
        $courts = Court::with('mitra')
            ->when($request->q, fn ($q, $cari) => $q->where('nama', 'like', "%$cari%"))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.courts.index', compact('courts'));
    }

    public function create()
    {
        $mitras = User::where('role', 'mitra')->where('status', 'aktif')->get();
        return view('admin.courts.form', ['court' => new Court(), 'mitras' => $mitras]);
    }

    public function store(Request $request)
    {
        Court::create($request->validate($this->aturan()));
        return redirect()->route('admin.courts.index')->with('sukses', 'Lapangan ditambahkan.');
    }

    public function edit(Court $court)
    {
        $mitras = User::where('role', 'mitra')->where('status', 'aktif')->get();
        return view('admin.courts.form', compact('court', 'mitras'));
    }

    public function update(Request $request, Court $court)
    {
        $court->update($request->validate($this->aturan()));
        return redirect()->route('admin.courts.index')->with('sukses', 'Lapangan diperbarui.');
    }

    public function destroy(Court $court)
    {
        if ($court->bookings()->exists()) {
            return back()->withErrors(['hapus' => 'Lapangan sudah punya booking, nonaktifkan saja.']);
        }
        $court->delete();
        return redirect()->route('admin.courts.index')->with('sukses', 'Lapangan dihapus.');
    }
}