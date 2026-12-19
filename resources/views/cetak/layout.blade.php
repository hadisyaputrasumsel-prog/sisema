<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>@yield('title')</title>
<link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
<style>
    @page{size:A4;margin:15mm}
    body{margin:0;background:#eee;font-family:"Times New Roman",serif;color:#000;font-size:12pt}
    .kertas{width:210mm;min-height:297mm;margin:10px auto;background:#fff;padding:15mm;box-sizing:border-box}
    .kop{display:flex;align-items:center;gap:14px;border-bottom:3px double #000;padding-bottom:6px}
    .logo{min-width:70px;display:flex;gap:4px;align-items:flex-end;justify-content:center}
    .logo img{height:72px;width:auto;display:block}
    .logo i{display:block;width:9px;background:#4a90c8;border-radius:5px 5px 0 0}
    .kop .teks{flex:1;text-align:center;line-height:1.25;padding-right:70px}
    .kop .u{font-size:15pt;letter-spacing:.5px}.kop .f{font-size:14pt;font-weight:bold}.kop .a{font-size:9.5pt}
    .judul{text-align:center;font-weight:bold;text-decoration:underline;margin:16px 0 18px}
    table.data td{padding:3px 4px;vertical-align:top}
    table.garis{width:100%;border-collapse:collapse;margin-top:14px}
    table.garis th,table.garis td{border:1px solid #000;padding:5px 7px;font-size:11.5pt}
    td.c{text-align:center}
    .ttd{margin-top:36px;margin-left:auto;width:240px}
    .aksi{text-align:center;margin:10px;font-family:system-ui,sans-serif}
    .aksi button{padding:8px 18px;font-size:14px;cursor:pointer}
    @media print{body{background:#fff}.kertas{margin:0;padding:0;width:auto;min-height:0}.aksi{display:none}}
</style>
</head>
<body>
<div class="aksi">@yield('aksi_ekstra')<button onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="kertas">
    @include('cetak.kop')
    @yield('isi')
</div>
</body>
</html>
