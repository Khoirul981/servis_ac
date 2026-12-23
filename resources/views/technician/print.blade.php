<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lembar Kerja Teknisi - {{ $order->order_number }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            margin: 0;
            background: #F6F5F0;
            font-size: 11px;
            line-height: 1.45;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            padding: 10px 16px;
            background: #164236;
        }
        .toolbar button, .toolbar a {
            display: inline-block;
            min-height: 38px;
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #C68B2C;
            background: #FEF7E6;
            color: #164236;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
        }
        .sheet {
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            padding: 14mm;
            background: #fff;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .12);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            border-bottom: 3px solid #164236;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .brand-title { font-size: 17px; font-weight: 800; color: #164236; }
        .brand-sub { font-size: 10px; color: #374151; }
        .doc-title { text-align: right; }
        .doc-title strong { display: block; font-size: 14px; letter-spacing: .5px; }
        .doc-title span { font-size: 11px; font-family: Consolas, monospace; font-weight: 700; }
        .section { margin-top: 10px; }
        .section-title {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .6px;
            color: #164236;
            background: #EBF2EE;
            border-left: 4px solid #C68B2C;
            padding: 4px 8px;
            margin-bottom: 5px;
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; }
        .info-box {
            border: 1px solid #A8A29E;
            border-radius: 6px;
            padding: 6px 8px;
        }
        .label { display: block; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #374151; }
        .value { display: block; font-size: 12px; font-weight: 700; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #A8A29E; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #F6F5F0; font-size: 10px; font-weight: 700; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .muted { color: #374151; font-weight: 400; }
        .empty-row td { height: 18px; }
        .check-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 14px; margin-top: 4px; }
        .check-line { display: flex; align-items: flex-end; gap: 6px; font-size: 11px; }
        .check-line .dots { flex: 1; border-bottom: 1px dotted #6B7280; min-height: 14px; }
        .notes-box { border: 1px solid #A8A29E; border-radius: 6px; min-height: 52px; padding: 6px 8px; white-space: pre-line; }
        .signature { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 26px; text-align: center; }
        .signature-box { border-top: 1px solid #111827; padding-top: 4px; font-size: 10px; }
        .signature-space { height: 56px; }
        .footer { margin-top: 12px; font-size: 9px; color: #374151; text-align: right; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
@php
    $totalUnits = $order->serviceItems->isNotEmpty() ? $order->serviceItems->sum('quantity') : $order->ac_count;
    $grandTotal = (float) $order->base_amount + (float) $order->additional_amount;
@endphp

<div class="toolbar">
    <a href="{{ route('technician.order.show', $order->id) }}">Kembali</a>
    <button type="button" onclick="window.print()">Cetak Sekarang</button>
</div>

<div class="sheet">
    <div class="header">
        <div>
            <div class="brand-title">Service AC Herlink</div>
            <div class="brand-sub">Perawatan Pendingin Ruang Ibadah &bull; Forum Posyantek Kota Bekasi</div>
        </div>
        <div class="doc-title">
            <strong>LEMBAR KERJA TEKNISI</strong>
            <span>{{ $order->order_number }}</span>
        </div>
    </div>

    <div class="grid-3">
        <div class="info-box">
            <span class="label">Tanggal Kedatangan</span>
            <span class="value">{{ $order->service_date ? $order->service_date->locale('id')->translatedFormat('l, d F Y') : 'Belum ditentukan' }}</span>
        </div>
        <div class="info-box">
            <span class="label">Sesi Jam</span>
            <span class="value">{{ $order->service_time ?? 'Fleksibel' }}</span>
        </div>
        <div class="info-box">
            <span class="label">Status Pesanan</span>
            <span class="value">{{ $order->statusLabel() }}</span>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Informasi Lokasi &amp; Pengurus DKM</div>
        <div class="grid-2">
            <div class="info-box">
                <span class="label">Nama Masjid / Musholla</span>
                <span class="value">{{ $order->masjid->name }}</span>
                <span class="muted">{{ $order->masjid->address }}</span>
            </div>
            <div class="info-box">
                <span class="label">Pengurus DKM (PIC)</span>
                <span class="value">{{ $order->masjid->pic_name ?? '-' }}</span>
                <span class="muted">{{ $order->masjid->pic_phone ?? '-' }}</span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Teknisi Pelaksana</div>
        <div class="grid-2">
            <div class="info-box">
                <span class="label">Nama Teknisi</span>
                <span class="value">{{ Auth::user()->name }}</span>
                <span class="muted">{{ Auth::user()->phone ?? Auth::user()->email }}</span>
            </div>
            <div class="info-box">
                <span class="label">Total Pekerjaan</span>
                <span class="value">{{ $totalUnits }} Unit AC</span>
                <span class="muted">Estimasi {{ (int) $order->ac_count * 40 }} menit kerja</span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Rincian Pekerjaan / SOP Servis</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Unit / Ruang</th>
                    <th>Kapasitas</th>
                    <th>Kategori Layanan</th>
                    <th class="num" style="width: 45px;">Qty</th>
                    <th style="width: 120px;">Catatan / Hasil Kerja</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->serviceItems as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->room_name ?: 'Seluruh ruangan' }}</td>
                        <td>{{ $item->ac_type }}</td>
                        <td>{{ $item->service_category }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td></td>
                    </tr>
                @empty
                    @for($i = 1; $i <= max(1, (int) $order->ac_count); $i++)
                        <tr class="empty-row">
                            <td>{{ $i }}</td>
                            <td></td>
                            <td></td>
                            <td>{{ $order->dkm_complaint }}</td>
                            <td class="num">1</td>
                            <td></td>
                        </tr>
                    @endfor
                @endforelse
            </tbody>
        </table>
        @if($order->service_time || $order->dkm_complaint)
            <div style="margin-top: 5px;" class="info-box">
                <span class="label">Keluhan / Permintaan DKM</span>
                <span class="muted">{{ $order->dkm_complaint ?: '-' }}</span>
            </div>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Daftar Unit AC Terpasang di Lokasi</div>
        @if($order->masjid->acUnits->isNotEmpty())
            <table>
                <thead>
                    <tr>
                        <th style="width: 24px;">No</th>
                        <th>Ruang</th>
                        <th>Kapasitas PK</th>
                        <th class="num">Jumlah Unit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->masjid->acUnits as $unit)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $unit->room_name }}</td>
                            <td>{{ $unit->ac_type }}</td>
                            <td class="num">{{ $unit->quantity ?? 1 }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="info-box muted">Belum ada data unit AC terdaftar untuk masjid ini.</div>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Lembar Pemeriksaan Lapangan (Diisi Teknisi)</div>
        <div class="check-grid">
            <div class="check-line"><span>Arus / Ampere</span><span class="dots"></span><span>A</span></div>
            <div class="check-line"><span>Suhu Evaporator</span><span class="dots"></span><span>&deg;C</span></div>
            <div class="check-line"><span>Suhu Kondensor / Kompresor</span><span class="dots"></span><span>&deg;C</span></div>
            <div class="check-line"><span>Tekanan Refrigeran</span><span class="dots"></span><span>psi</span></div>
            <div class="check-line"><span>Kondisi Filter / Sirip</span><span class="dots"></span></div>
            <div class="check-line"><span>Kondisi Drainase / Pipa</span><span class="dots"></span></div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Sparepart &amp; Biaya Tambahan</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 24px;">No</th>
                    <th>Nama Sparepart / Jasa</th>
                    <th class="num" style="width: 50px;">Qty</th>
                    <th class="num" style="width: 90px;">Harga</th>
                    <th class="num" style="width: 100px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @forelse($order->spareparts as $part)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $part->item_name }}</td>
                        <td class="num">{{ $part->quantity }}</td>
                        <td class="num">Rp {{ number_format((float) $part->price, 0, ',', '.') }}</td>
                        <td class="num">Rp {{ number_format((float) $part->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Tidak ada sparepart / biaya tambahan.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" class="num">Total Tagihan</th>
                    <th class="num">Rp {{ number_format($grandTotal, 0, ',', '.') }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Catatan Teknisi</div>
        <div class="notes-box">{{ $order->additional_notes ?: '' }}</div>
    </div>

    <div class="signature">
        <div>
            <div class="signature-space"></div>
            <div class="signature-box">Teknisi Pelaksana<br>{{ Auth::user()->name }}</div>
        </div>
        <div>
            <div class="signature-space"></div>
            <div class="signature-box">Pengurus DKM / Penerima<br>{{ $order->masjid->pic_name ?? '................................' }}</div>
        </div>
    </div>

    <div class="footer">
        Dicetak {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WIB &bull; {{ $order->order_number }}
    </div>
</div>
</body>
</html>
