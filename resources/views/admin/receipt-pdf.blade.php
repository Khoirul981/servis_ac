<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Kuitansi Herlink - {{ $order->order_number }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #111827;
            font-size: 11.5px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .receipt-card {
            border: 1px solid #D6D3C9;
            background-color: #ffffff;
        }

        .receipt-header {
            background-color: #164236;
            color: #ffffff;
            border-bottom: 3px solid #C68B2C;
            padding: 14px 18px;
        }

        .logo-badge {
            width: 42px;
            height: 42px;
            background-color: #ffffff;
            border: 2px solid #F2C96B;
            border-radius: 26px;
            text-align: center;
            vertical-align: middle;
            padding: 3px;
        }

        .logo-badge img {
            display: block;
            width: 42px;
            height: 42px;
            border-radius: 21px;
        }

        .header-divider {
            width: 2px;
            height: 42px;
            background-color: #F2C96B;
        }

        .eyebrow {
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #F2C96B;
            margin-bottom: 2px;
        }

        .brand-title {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #F2C96B;
            line-height: 1.1;
            margin: 0 0 2px 0;
        }

        .brand-subtitle {
            font-size: 10px;
            color: #D8E7DF;
            margin: 0;
        }

        .receipt-no-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #D8E7DF;
        }

        .receipt-no-value {
            font-size: 13px;
            font-weight: bold;
            color: #ffffff;
            margin-top: 2px;
        }

        .receipt-body {
            padding: 16px 18px 18px 18px;
        }

        .status-strip {
            background-color: #EBF2EE;
            border: 1.5px solid #B7CFC2;
            padding: 10px 13px;
        }

        .status-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #164236;
            line-height: 1.25;
        }

        .status-desc {
            font-size: 10.5px;
            color: #374151;
            margin-top: 2px;
            line-height: 1.3;
        }

        .lunas-badge {
            display: inline-block;
            padding: 5px 12px 7px 12px;
            background-color: #DCFCE7;
            color: #15803D;
            border: 1.5px dashed #15803D;
            border-radius: 6px;
            font-size: 10.5px;
            font-weight: bold;
            line-height: 1.1;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            vertical-align: middle;
            white-space: nowrap;
        }

        .info-grid {
            margin-top: 14px;
            border-top: 1px solid #E7E5DC;
            border-bottom: 1px solid #E7E5DC;
        }

        .info-left {
            width: 50%;
            padding: 11px 14px 11px 0;
            border-right: 1px solid #E7E5DC;
            vertical-align: top;
        }

        .info-right {
            width: 50%;
            padding: 11px 0 11px 14px;
            vertical-align: top;
        }

        .section-tag-green {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #164236;
            margin-bottom: 4px;
        }

        .section-tag-gold {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #925E12;
            margin-bottom: 5px;
        }

        .masjid-name {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 3px;
        }

        .muted-text {
            font-size: 10.5px;
            color: #374151;
            margin: 0 0 3px 0;
        }

        .meta-row td {
            padding: 2px 0;
            font-size: 10.5px;
            vertical-align: top;
        }

        .meta-label {
            color: #374151;
            width: 42%;
        }

        .meta-value {
            color: #111827;
            font-weight: bold;
            text-align: right;
            width: 58%;
        }

        .items-box {
            margin-top: 14px;
            border: 1px solid #D6D3C9;
        }

        .items-head th {
            background-color: #FAF9F6;
            border-bottom: 1px solid #D6D3C9;
            padding: 8px 12px 9px 12px;
            font-size: 9.5px;
            font-weight: bold;
            line-height: 1.15;
            vertical-align: middle;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #374151;
        }

        .item-row td {
            padding: 9px 12px;
            border-bottom: 1px solid #E7E5DC;
            vertical-align: top;
        }

        .item-row-sparepart td {
            background-color: #FFFDF7;
        }

        .item-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #111827;
        }

        .item-sub {
            font-size: 10px;
            color: #374151;
            margin-top: 2px;
        }

        .item-amount {
            font-size: 11.5px;
            font-weight: bold;
            color: #111827;
            text-align: right;
            white-space: nowrap;
        }

        .total-row td {
            background-color: #164236;
            color: #ffffff;
            padding: 10px 12px 11px 12px;
            line-height: 1.15;
            vertical-align: middle;
        }

        .total-label {
            font-size: 10.5px;
            font-weight: bold;
            line-height: 1.15;
            vertical-align: middle;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #F2C96B;
        }

        .total-value {
            font-size: 15px;
            font-weight: bold;
            line-height: 1.15;
            vertical-align: middle;
            color: #ffffff;
            text-align: right;
            white-space: nowrap;
        }

        .footer-section {
            margin-top: 15px;
            padding-top: 13px;
            border-top: 1px dashed #D6D3C9;
        }

        .thank-you-cell {
            width: 58%;
            vertical-align: bottom;
            padding-right: 16px;
            font-size: 10.5px;
            color: #374151;
            font-style: italic;
        }

        .signature-cell {
            width: 42%;
            vertical-align: bottom;
            text-align: right;
        }

        .signature-box {
            display: inline-block;
            text-align: center;
            min-width: 155px;
        }

        .signer-role {
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #374151;
            margin-bottom: 5px;
        }

        .signature-image {
            display: block;
            max-height: 56px;
            max-width: 150px;
            margin: 4px auto 6px auto;
        }

        .verified-pill {
            display: inline-block;
            padding: 4px 11px;
            border-radius: 999px;
            background-color: #EBF2EE;
            color: #164236;
            border: 1px solid #B7CFC2;
            font-size: 10px;
            font-weight: bold;
            margin: 8px 0;
        }

        .signer-name {
            font-size: 11px;
            font-weight: bold;
            color: #111827;
            border-top: 1px solid #A8A29E;
            padding: 5px 14px 0 14px;
            margin-top: 4px;
        }
    </style>
</head>
<body>
@php
    $signerRole = $signatureData['signer_role'] ?? 'Pengelola Servis AC';
    $signerName = $signatureData['signer_name'] ?? 'Admin Operasional';
    $checkBadgeSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28">'
        . '<circle cx="14" cy="14" r="14" fill="#164236"/>'
        . '<path d="M8.5 14.5l3.5 3.5 7.5-7.5" fill="none" stroke="#ffffff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
    $checkBadgeDataUri = 'data:image/svg+xml;base64,' . base64_encode($checkBadgeSvg);
@endphp

<div class="receipt-card">
    <div class="receipt-header">
        <table>
            <tr>
                <td style="vertical-align: middle;">
                    <table>
                        <tr>
                            @if(!empty($logoDataUri))
                                <td style="width: 52px; vertical-align: middle;">
                                    <div class="logo-badge">
                                        <img src="{{ $logoDataUri }}" alt="Logo Posyantek">
                                    </div>
                                </td>
                                <td style="width: 10px;"></td>
                            @endif
                            <td style="width: 10px; vertical-align: middle;">
                                <div class="header-divider"></div>
                            </td>
                            <td style="vertical-align: middle; padding-left: 6px;">
                                <div class="eyebrow">KUITANSI RESMI HERLINK</div>
                                <div class="brand-title">HERLINK</div>
                                <div class="brand-subtitle">Layanan Perawatan &amp; Perbaikan Pendingin Ruang Ibadah</div>
                            </td>
                        </tr>
                    </table>
                </td>
                <td style="text-align: right; vertical-align: middle; width: 170px;">
                    <div class="receipt-no-label">NO. KUITANSI</div>
                    <div class="receipt-no-value">{{ $order->order_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="receipt-body">
        <div class="status-strip">
            <table>
                <tr>
                    <td style="width: 38px; vertical-align: middle;">
                        <img src="{{ $checkBadgeDataUri }}" width="28" height="28" style="display: block;" alt="Lunas">
                    </td>
                    <td style="vertical-align: middle;">
                        <div class="status-title">STATUS: SUDAH DIBAYAR</div>
                        <div class="status-desc">Pembayaran servis telah diverifikasi lunas oleh admin.</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle; width: 135px;">
                        <span class="lunas-badge">LUNAS &amp; BERES</span>
                    </td>
                </tr>
            </table>
        </div>

        <table class="info-grid">
            <tr>
                <td class="info-left">
                    <div class="section-tag-green">Ditagihkan Kepada</div>
                    <div class="masjid-name">{{ $order->masjid->name }}</div>
                    <p class="muted-text">{{ $order->masjid->address }}</p>
                    <p style="font-size: 10.5px; color: #111827; margin: 4px 0 0 0;">
                        Kontak: <strong>{{ $order->masjid->pic_name }}</strong> ({{ $order->masjid->pic_phone }})
                    </p>
                </td>
                <td class="info-right">
                    <div class="section-tag-gold">Informasi Pembayaran</div>
                    <table>
                        <tr class="meta-row">
                            <td class="meta-label">Waktu Bayar</td>
                            <td class="meta-value">{{ $order->paid_at ? $order->paid_at->translatedFormat('d F Y, H:i') : '-' }} WIB</td>
                        </tr>
                        <tr class="meta-row">
                            <td class="meta-label">Metode</td>
                            <td class="meta-value">{{ $metodeText }}</td>
                        </tr>
                        <tr class="meta-row">
                            <td class="meta-label">Teknisi</td>
                            <td class="meta-value">{{ $order->technician->name ?? 'Tim Teknisi' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="items-box">
            <thead>
                <tr class="items-head">
                    <th style="text-align: left;">Rincian Pekerjaan Servis</th>
                    <th style="text-align: right; width: 135px;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @if($order->serviceItems->isNotEmpty())
                    @foreach($order->serviceItems as $sItem)
                        <tr class="item-row">
                            <td>
                                <div class="item-title">{{ $sItem->service_category }} ({{ $sItem->ac_type }})</div>
                                <div class="item-sub">
                                    @if($sItem->room_name)Lokasi: {{ $sItem->room_name }} &bull; @endif{{ $sItem->quantity }} Unit &times; Rp {{ number_format($sItem->price_per_unit, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="item-amount">Rp {{ number_format($sItem->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                @else
                    <tr class="item-row">
                        <td>
                            <div class="item-title">{{ $order->dkm_complaint }}</div>
                            <div class="item-sub">{{ $order->ac_count }} Unit &bull; Jasa perawatan pendingin ruang ibadah</div>
                        </td>
                        <td class="item-amount">Rp {{ number_format($order->base_amount, 0, ',', '.') }}</td>
                    </tr>
                @endif

                @if($order->spareparts->isNotEmpty())
                    @foreach($order->spareparts as $item)
                        <tr class="item-row item-row-sparepart">
                            <td>
                                <div class="item-title">{{ $item->item_name }}</div>
                                <div class="item-sub">{{ $item->quantity }}x &times; Rp {{ number_format($item->price, 0, ',', '.') }} / unit</div>
                            </td>
                            <td class="item-amount">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                @elseif($order->additional_amount > 0)
                    <tr class="item-row item-row-sparepart">
                        <td>
                            <div class="item-title">Suku Cadang / Tindakan Tambahan</div>
                            <div class="item-sub">{{ $order->additional_notes }}</div>
                        </td>
                        <td class="item-amount">Rp {{ number_format($order->additional_amount, 0, ',', '.') }}</td>
                    </tr>
                @endif

                <tr class="total-row">
                    <td class="total-label">TOTAL DIBAYARKAN</td>
                    <td class="total-value">Rp {{ number_format($order->grandTotal(), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <table class="footer-section">
            <tr>
                <td class="thank-you-cell">
                    Terima kasih atas kepercayaannya. Semoga AC masjid senantiasa sejuk dan memberikan kenyamanan bagi jamaah ibadah.
                </td>
                <td class="signature-cell">
                    <div class="signature-box">
                        <div class="signer-role">{{ $signerRole }}</div>
                        @if(!empty($signatureDataUri))
                            <img src="{{ $signatureDataUri }}" alt="Tanda Tangan Pengelola" class="signature-image">
                        @else
                            <div class="verified-pill">Terverifikasi Lunas</div>
                        @endif
                        <div class="signer-name">{{ $signerName }}</div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
