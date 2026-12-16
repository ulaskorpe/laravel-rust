<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hesap Yasaklama Bildirimi</title>
</head>
<body>
    <h2>Hesap Yasaklama Bildirimi</h2>
    <p>Sayın {{ $name }},</p>
    <p>Hesabınız yasaklanmıştır.</p>
    @if($bannedUntil)
        <p><strong>Yasaklama Bitiş Tarihi:</strong> {{ \Carbon\Carbon::parse($bannedUntil)->format('d.m.Y H:i') }}</p>
        <p>Bu tarihe kadar sisteme giriş yapamazsınız.</p>
    @else
        <p>Hesabınız süresiz olarak yasaklanmıştır.</p>
    @endif
    <p>Daha fazla bilgi için lütfen destek ekibimizle iletişime geçin.</p>
</body>
</html>

