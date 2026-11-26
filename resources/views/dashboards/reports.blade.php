<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>التقارير</title>
    <style>
        body { margin:0; background:#f3f5f8; font-family:Tahoma,Arial; color:#202938; }
        header { background:#153b35; color:white; padding:22px; }
        main { max-width:800px; margin:auto; padding:20px; }
        .card { background:white; padding:20px; border-radius:12px; margin-bottom:15px; }
        label { display:block; margin:12px 0 5px; }
        input,select { width:100%; padding:12px; border:1px solid #ccd3dc; border-radius:7px; font-size:16px; }
        button { margin-top:15px; border:0; border-radius:7px; padding:12px 18px; background:#176b55; color:white; cursor:pointer; }
        pre { white-space:pre-wrap; overflow-wrap:anywhere; }
    </style>
</head>
<body>
<header>
    <h1>التقارير التشغيلية والمالية</h1>
    <p>استخراج تقارير المنظومة خلال فترة زمنية محددة</p>
</header>
<main>
    <div class="card">
        <form id="reportForm">
            <label for="from">من تاريخ</label>
            <input id="from" type="date" required>

            <label for="until">إلى تاريخ</label>
            <input id="until" type="date" required>

            <label for="currency">العملة</label>
            <select id="currency">
                <option value="ILS">ILS</option>
                <option value="USD">USD</option>
                <option value="JOD">JOD</option>
            </select>

            <button type="submit">عرض التقرير المالي</button>
            <button type="button" id="operational">عرض التقرير التشغيلي</button>
        </form>
    </div>

    <div class="card">
        <h3>تنزيل التقارير</h3>
        <button type="button" id="financialExport">تصدير التقرير المالي CSV</button>
        <button type="button" id="operationalExport">تصدير التقرير التشغيلي CSV</button>
    </div>

    <div class="card">
        <h3>النتيجة</h3>
        <pre id="result">اختر الفترة المطلوبة.</pre>
    </div>
</main>

<script>
(() => {
    const from = document.getElementById('from');
    const until = document.getElementById('until');
    const currency = document.getElementById('currency');
    const result = document.getElementById('result');

    function parameters() {
        if (!from.value || !until.value || from.value > until.value) {
            throw new Error('يرجى تحديد فترة زمنية صحيحة.');
        }

        return new URLSearchParams({
            from: from.value,
            until: until.value,
            currency: currency.value
        });
    }

    async function showReport(path) {
        try {
            const response = await fetch(path + '?' + parameters(), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });

            if (!response.ok) throw new Error('تعذر إنشاء التقرير.');

            result.textContent = JSON.stringify(await response.json(), null, 2);
        } catch (error) {
            result.textContent = error.message;
        }
    }

    function download(path) {
        try {
            window.location.href = path + '?' + parameters();
        } catch (error) {
            result.textContent = error.message;
        }
    }

    document.getElementById('reportForm').addEventListener('submit', event => {
        event.preventDefault();
        showReport('/dashboard/reports/financial');
    });

    document.getElementById('operational').addEventListener('click', () => {
        showReport('/dashboard/reports/operational');
    });

    document.getElementById('financialExport').addEventListener('click', () => {
        download('/dashboard/reports/financial/export');
    });

    document.getElementById('operationalExport').addEventListener('click', () => {
        download('/dashboard/reports/operational/export');
    });
})();
</script>
</body>
</html>
