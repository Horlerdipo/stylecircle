<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · Style Circle</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|playfair-display:600" rel="stylesheet">
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#faf7f3;color:#16131c;font-family:Inter,system-ui,sans-serif;padding:24px}
        .blob{position:fixed;border-radius:999px;filter:blur(60px);opacity:.7}
        .a{width:260px;height:260px;background:#e3dcfb;top:-80px;right:-60px}
        .b{width:220px;height:220px;background:rgba(230,195,74,.25);bottom:-60px;left:-40px}
        .card{position:relative;width:100%;max-width:460px;background:#fff;border:1px solid #e8e2da;border-radius:28px;padding:32px;text-align:center;box-shadow:0 30px 60px -32px rgba(46,26,107,.45)}
        .mark{display:inline-grid;place-items:center;width:40px;height:40px;border-radius:999px;background:#5b21e8;color:#fff;font-size:18px}
        .eyebrow{margin:16px 0 0;font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#8b8598;font-weight:600}
        h1{margin:8px 0 0;font-family:"Playfair Display",Georgia,serif;font-size:30px;line-height:1.15;color:#16131c}
        p{margin:10px 0 0;font-size:14px;line-height:1.6;color:#6e6878}
        a{display:inline-flex;align-items:center;justify-content:center;margin-top:24px;height:44px;padding:0 22px;border-radius:999px;background:#16131c;color:#fff;text-decoration:none;font-size:14px;font-weight:600}
        .brand{margin-top:14px;font-size:12px;color:#8b8598}
    </style>
</head>
<body>
    <span class="blob a"></span><span class="blob b"></span>
    <main class="card">
        <span class="mark">✦</span>
        <p class="eyebrow">{{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $body }}</p>
        <a href="/">Back to Style Circle</a>
        <p class="brand">decide together</p>
    </main>
</body>
</html>
