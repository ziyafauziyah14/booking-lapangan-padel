<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PricingRule;
use Illuminate\Http\Request;

class PricingRuleController extends Controller
{
    private function aturan(): array
    {
        return [
            'tipe_hari' => ['required', 'in:weekday,weekend'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'harga_per_jam' => ['required', 'integer', 'min:1000'],
        ];
    }

    public function index()
    {
        $rules = PricingRule::orderBy('tipe_hari')->orderBy('jam_mulai')->paginate(10);
        return view('admin.pricing.index', compact('rules'));
    }

    public function create()
    {
        return view('admin.pricing.form', ['rule' => new PricingRule()]);
    }

    public function store(Request $request)
    {
        PricingRule::create($request->validate($this->aturan()));
        return redirect()->route('admin.pricing.index')->with('sukses', 'Aturan harga ditambahkan.');
    }

    public function edit(PricingRule $pricing)
    {
        return view('admin.pricing.form', ['rule' => $pricing]);
    }

    public function update(Request $request, PricingRule $pricing)
    {
        $pricing->update($request->validate($this->aturan()));
        return redirect()->route('admin.pricing.index')->with('sukses', 'Aturan harga diperbarui.');
    }

    public function destroy(PricingRule $pricing)
    {
        $pricing->delete();
        return redirect()->route('admin.pricing.index')->with('sukses', 'Aturan harga dihapus.');
    }
}