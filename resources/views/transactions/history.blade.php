<div class="tx-scroll"><table>
<thead><tr><th>Kode booking</th><th>Tanggal / Lapangan</th><th>Total</th><th>Booking</th><th>Pembayaran</th><th>Invoice</th></tr></thead>
<tbody>
@forelse($history as $item)
<tr>
<td>{{ $item->kode_booking }}</td>
<td>{{ $item->tanggal }}<br>{{ $item->court->nama }}</td>
<td>Rp{{ number_format($item->total_harga,0,',','.') }}</td>
<td>@include('transactions.status',['status'=>$item->status])</td>
<td>@include('transactions.status',['status'=>$item->latestPayment?->status])<br>{{ $item->latestPayment?->metode ?? '-' }}</td>
<td><a href="{{ route('user.invoice',['kode_booking'=>$item->kode_booking]) }}">Lihat invoice</a></td>
</tr>
@empty <tr><td colspan="6">Belum ada booking.</td></tr> @endforelse
</tbody></table></div>
@include('transactions.pagination',['paginator'=>$history])
