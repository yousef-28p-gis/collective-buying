<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Tahoma, Arial, sans-serif;
            background: #f3f5f8;
            color: #202938;
        }
        header {
            background: #153b35;
            color: white;
            padding: 22px;
        }
        header h1 { margin: 0 0 8px; font-size: 23px; }
        header p { margin: 0; opacity: .8; }
        main { max-width: 1200px; margin: auto; padding: 22px; }
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }
        button, a.button {
            border: 0;
            border-radius: 8px;
            padding: 12px 17px;
            background: #176b55;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        button.secondary, a.secondary { background: #44536a; }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 15px;
        }
        .card {
            background: white;
            border-radius: 12px;
            padding: 19px;
            box-shadow: 0 2px 8px #1423330d;
            min-width: 0;
        }
        .card h3 { margin: 0 0 12px; font-size: 15px; color: #667085; }
        .value { font-size: 26px; font-weight: bold; overflow-wrap: anywhere; }
        .section { margin-top: 25px; }
        pre {
            background: white;
            padding: 18px;
            border-radius: 10px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            direction: ltr;
            text-align: left;
        }
        .status { margin: 15px 0; color: #667085; }
        .error { color: #b42318; }
        .success { color: #087443; }
        @media(max-width: 480px) {
            main { padding: 12px; }
            header { padding: 17px; }
        }
    </style>
</head>
<body>
<header>
    <h1>{{ $title }}</h1>
    <p>منظومة الشراء الجماعي — نظام الإدارة والمتابعة</p>
</header>

<main>
    <div class="toolbar">
        <button id="refresh">تحديث البيانات</button>
        <a class="button secondary" href="/dashboard/pages/reports">التقارير</a>
        <a class="button secondary" href="/dashboard/pages/management">إدارة العمليات</a>
    </div>

    <div id="status" class="status">جارٍ تحميل البيانات...</div>
    <div id="cards" class="grid"></div>

    <div class="section">
        <h2>تفاصيل البيانات</h2>
        <pre id="details">جارٍ التحميل...</pre>
    </div>
</main>

<script>
(() => {
    const endpoint = @json($endpoint);
    const cards = document.getElementById('cards');
    const details = document.getElementById('details');
    const status = document.getElementById('status');

    const labels = {
        members: 'الأعضاء',
        suppliers: 'الموردون',
        products: 'المنتجات',
        groups: 'مجموعات الشراء',
        orders: 'الطلبات',
        pending_orders: 'طلبات بانتظار الدفع',
        open_disputes: 'النزاعات المفتوحة',
        pending_documents: 'الوثائق المعلقة',
        payables: 'مستحقات الموردين',
        paid_payables: 'المدفوع للموردين',
        commissions: 'العمولات',
        pending_refunds: 'طلبات الاسترداد المعلقة',
        pending_withdrawals: 'طلبات السحب المعلقة',
        unsettled_invoices: 'الفواتير غير المسددة',
        audit_events: 'سجلات التدقيق',
        pending_reconciliations: 'التسويات المعلقة'
    };

    function addCard(name, value) {
        const card = document.createElement('div');
        card.className = 'card';

        const heading = document.createElement('h3');
        heading.textContent = labels[name] || name;

        const number = document.createElement('div');
        number.className = 'value';
        number.textContent = value === null || value === undefined
            ? '—'
            : typeof value === 'object'
                ? 'متوفر'
                : String(value);

        card.append(heading, number);
        cards.appendChild(card);
    }

    function render(value, prefix = '') {
        if (value === null || value === undefined) return;

        if (Array.isArray(value)) {
            value.forEach((item, index) => render(item, prefix + '[' + index + ']'));
            return;
        }

        if (typeof value === 'object') {
            Object.entries(value).forEach(([key, item]) => {
                if (item !== null && typeof item !== 'object') {
                    addCard(key, item);
                } else {
                    render(item, prefix ? prefix + '.' + key : key);
                }
            });
        }
    }

    async function load() {
        cards.replaceChildren();
        status.textContent = 'جارٍ تحميل البيانات...';
        status.className = 'status';

        try {
            const response = await fetch(endpoint, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            });

            if (!response.ok) {
                throw new Error('تعذر تحميل البيانات. رمز الاستجابة: ' + response.status);
            }

            const data = await response.json();
            render(data);
            details.textContent = JSON.stringify(data, null, 2);
            status.textContent = 'تم تحميل البيانات بنجاح.';
            status.className = 'status success';
        } catch (error) {
            status.textContent = error.message;
            status.className = 'status error';
            details.textContent = 'تعذر تحميل البيانات.';
        }
    }

    document.getElementById('refresh').addEventListener('click', load);
    load();
})();
</script>
</body>
</html>
