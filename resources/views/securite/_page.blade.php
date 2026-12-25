<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <x-favicons />
    <title>Sécurité · Stokito</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;background:#fafafa;color:#18181b;display:flex;justify-content:center;padding:32px 16px}
        main{width:100%;max-width:460px;background:#fff;border:1px solid #e4e4e7;border-top:6px solid #ffcc00;border-radius:12px;padding:24px;height:max-content}
        h1{margin:0 0 8px;font-size:22px}
        p,ol{margin:0 0 14px}
        ol{padding-inline-start:20px}
        input[type=text]{width:100%;height:52px;border:1px solid #a1a1aa;border-radius:10px;padding:0 14px;font:600 22px/1 ui-monospace,monospace;letter-spacing:4px;text-align:center}
        button,.btn{display:block;width:100%;height:48px;line-height:48px;border:0;border-radius:10px;background:#ffcc00;color:#18181b;font:700 16px/48px system-ui,sans-serif;text-align:center;text-decoration:none;cursor:pointer;margin-top:12px}
        .alt{background:#18181b;color:#fff}
        .key{display:block;background:#f4f4f5;border-radius:10px;padding:12px;font:700 17px/1.6 ui-monospace,monospace;text-align:center;word-spacing:6px;margin-bottom:14px}
        .err{color:#b91c1c;margin:8px 0 0}
        .ok{color:#15803d;font-weight:700}
        label{display:flex;gap:8px;align-items:center;margin-top:12px;font-size:15px}
        a.lien,button.lien{background:none;color:#52525b;font:400 14px/1 system-ui,sans-serif;height:auto;text-decoration:underline;margin-top:18px}
    </style>
</head>
<body>
    <main>@yield('contenu')</main>
</body>
</html>
