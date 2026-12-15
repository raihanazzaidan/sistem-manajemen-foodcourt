<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaksi->kode_transaksi }}</title>
</head>
<body style="margin:0;padding:20px;background-color:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#111111;">
    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:460px;margin:0 auto;background-color:#ffffff;border:1px solid #d4d4d8;">
        <tr>
            <td style="padding:20px 22px 14px;border-bottom:1px solid #e4e4e7;text-align:center;">
                <div style="font-size:15px;font-weight:bold;color:#111111;letter-spacing:0.04em;">FOODCOURT UNESA</div>
                <div style="margin-top:4px;font-size:12px;color:#52525b;">Struk Pembayaran</div>
            </td>
        </tr>
        <tr>
            <td style="padding:16px 22px;">
                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:12px;line-height:1.7;color:#111111;">
                    <tr>
                        <td style="color:#52525b;">No. Transaksi</td>
                        <td align="right" style="font-weight:bold;">{{ $transaksi->kode_transaksi }}</td>
                    </tr>
                    <tr>
                        <td style="color:#52525b;">Tanggal</td>
                        <td align="right">{{ $transaksi->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') ?? '-' }} WIB</td>
                    </tr>
                    <tr>
                        <td style="color:#52525b;">Pembeli</td>
                        <td align="right">{{ $transaksi->pembeli?->name ?? 'Mahasiswa' }}</td>
                    </tr>
                    @if ($transaksi->pembeli?->mahasiswa?->nim)
                        <tr>
                            <td style="color:#52525b;">NIM</td>
                            <td align="right">{{ $transaksi->pembeli->mahasiswa->nim }}</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="color:#52525b;">Pembayaran</td>
                        <td align="right">{{ strtoupper((string) ($transaksi->metode_pembayaran ?? 'QRIS')) }} · {{ strtoupper((string) $transaksi->status_pembayaran) }}</td>
                    </tr>
                </table>

                @foreach ($transaksi->pesanans as $pesanan)
                    <div style="border-top:1px dashed #a1a1aa;margin:12px 0;"></div>

                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:12px;margin-bottom:6px;">
                        <tr>
                            <td style="font-weight:bold;color:#111111;">{{ $pesanan->stan?->nama_stan ?? 'Tenant' }} · {{ $pesanan->nomor_antrean }}</td>
                            <td align="right" style="color:#52525b;">{{ $pesanan->lokasi_pengantaran }}</td>
                        </tr>
                    </table>

                    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:12px;">
                        @foreach ($pesanan->menuPesanans as $item)
                            <tr>
                                <td style="padding:3px 0;color:#111111;vertical-align:top;">
                                    {{ $item->jumlah }}x {{ $item->nama_menu }}
                                    @if (! empty($item->addons))
                                        @foreach ($item->addons as $addon)
                                            <div style="font-size:11px;color:#52525b;">+ {{ ! empty($addon['nama_grup']) ? $addon['nama_grup'] . ': ' : '' }}{{ $addon['nama_opsi'] ?? '' }}@if ((int) ($addon['harga_tambahan'] ?? 0) > 0) (+Rp {{ number_format((int) $addon['harga_tambahan'], 0, ',', '.') }})@endif</div>
                                        @endforeach
                                    @endif
                                    @if ($item->catatan)
                                        <div style="font-size:11px;color:#52525b;">Catatan: {{ $item->catatan }}</div>
                                    @endif
                                </td>
                                <td align="right" style="padding:3px 0;color:#111111;vertical-align:top;white-space:nowrap;">
                                    Rp {{ number_format((int) $item->harga * (int) $item->jumlah, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </table>
                @endforeach

                <div style="border-top:1px dashed #a1a1aa;margin:12px 0;"></div>

                <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="font-size:14px;font-weight:bold;color:#111111;">
                    <tr>
                        <td>Total</td>
                        <td align="right">Rp {{ number_format((int) $transaksi->total_bayar, 0, ',', '.') }}</td>
                    </tr>
                </table>

                <div style="margin-top:18px;text-align:center;">
                    <a href="{{ url('/mahasiswa/struk/' . urlencode($transaksi->kode_transaksi) . '?print=1') }}" style="display:inline-block;background-color:#111111;color:#ffffff;text-decoration:none;font-size:12px;font-weight:bold;padding:9px 22px;border-radius:4px;">
                        Cetak
                    </a>
                </div>
            </td>
        </tr>
        <tr>
            <td style="padding:12px 22px;border-top:1px solid #e4e4e7;font-size:11px;color:#71717a;text-align:center;">
                Foodcourt Universitas Negeri Surabaya
            </td>
        </tr>
    </table>
</body>
</html>
