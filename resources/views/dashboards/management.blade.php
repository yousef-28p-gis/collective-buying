<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إدارة العمليات</title>
    <style>
        body { margin:0; background:#f3f5f8; color:#202938; font-family:Tahoma,Arial; }
        header { background:#153b35; color:white; padding:22px; }
        main { max-width:1100px; margin:auto; padding:20px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:15px; }
        .card { background:white; padding:20px; border-radius:12px; }
        a { display:block; padding:12px; margin-top:8px; background:#176b55; color:white; text-decoration:none; border-radius:7px; }
    </style>
</head>
<body>
<header>
    <h1>إدارة العمليات</h1>
    <p>إدارة الطلبات والمنتجات والوثائق والنزاعات</p>
</header>
<main>
    <div class="grid">
        <div class="card">
            <h3>الطلبات</h3>
            <a href="/management/orders">عرض الطلبات</a>
        </div>
        <div class="card">
            <h3>مجموعات الشراء</h3>
            <a href="/management/groups">عرض المجموعات</a>
        </div>
        <div class="card">
            <h3>الوثائق</h3>
            <a href="/management/documents">عرض الوثائق</a>
        </div>
        <div class="card">
            <h3>النزاعات</h3>
            <a href="/management/disputes">عرض النزاعات</a>
        </div>
        <div class="card">
            <h3>لوحة الإدارة</h3>
            <a href="/dashboard/pages/general">العودة للوحة الإدارة</a>
        </div>
    </div>
</main>
</body>
</html>
