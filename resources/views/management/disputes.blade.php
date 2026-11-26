@extends('layouts.app')

@section('content')
<div class="container py-4" dir="rtl">
    <h2 class="mb-3">إدارة الشكاوى والنزاعات</h2>

    <div class="mb-3">
        <label for="disputeStatus" class="form-label">حالة الشكوى</label>
        <select id="disputeStatus" class="form-select">
            <option value="">جميع الحالات</option>
            <option value="open">مفتوحة</option>
            <option value="assigned">قيد المعالجة</option>
            <option value="resolved">تم حلها</option>
            <option value="rejected">مرفوضة</option>
        </select>
        <button id="loadDisputes" class="btn btn-primary mt-2">
            عرض الشكاوى
        </button>
    </div>

    <div id="disputeMessage" class="alert alert-info">
        جارٍ تحميل الشكاوى...
    </div>

    <div id="disputeList" class="list-group mb-4"></div>

    <section id="disputeDetails" class="border rounded p-3 d-none">
        <h4>تفاصيل الشكوى</h4>
        <pre id="disputeJson" class="text-wrap"></pre>
    </section>
</div>

<script>
(function () {
    const list = document.getElementById('disputeList');
    const message = document.getElementById('disputeMessage');
    const status = document.getElementById('disputeStatus');
    const details = document.getElementById('disputeDetails');
    const json = document.getElementById('disputeJson');

    function showError(text) {
        message.textContent = text;
        message.className = 'alert alert-danger';
    }

    async function loadDisputes() {
        list.replaceChildren();
        details.classList.add('d-none');
        message.textContent = 'جارٍ تحميل الشكاوى...';
        message.className = 'alert alert-info';

        try {
            const query = status.value
                ? '?status=' + encodeURIComponent(status.value)
                : '';

            const response = await fetch(
                '/management/disputes-control' + query,
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error('تعذر تحميل الشكاوى. رمز الاستجابة: ' + response.status);
            }

            const result = await response.json();

            if (!result.success || !Array.isArray(result.data)) {
                throw new Error('استجابة غير صحيحة من الخادم.');
            }

            if (result.data.length === 0) {
                message.textContent = 'لا توجد شكاوى لعرضها.';
                return;
            }

            message.textContent = 'عدد النتائج: ' + result.data.length;

            result.data.forEach(function (item) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'list-group-item list-group-item-action';

                const title = item.title || item.subject || ('شكوى رقم ' + item.id);
                const state = item.status || item.state || 'غير محددة';

                button.textContent = title + ' — ' + state;

                button.addEventListener('click', function () {
                    loadDetails(item.id);
                });

                list.appendChild(button);
            });
        } catch (error) {
            showError(error.message);
        }
    }

    async function loadDetails(id) {
        try {
            const response = await fetch(
                '/management/disputes-control/' + encodeURIComponent(id),
                {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                }
            );

            if (!response.ok) {
                throw new Error('لا يمكن عرض تفاصيل هذه الشكوى.');
            }

            const result = await response.json();

            json.textContent = JSON.stringify(result.data, null, 2);
            details.classList.remove('d-none');
        } catch (error) {
            showError(error.message);
        }
    }

    document.getElementById('loadDisputes')
        .addEventListener('click', loadDisputes);

    loadDisputes();
})();
</script>
@endsection
