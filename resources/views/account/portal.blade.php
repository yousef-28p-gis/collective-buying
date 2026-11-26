@extends('layouts.storefront')

@section('content')
<div class="jb-page jb-account" dir="rtl"
     id="jbAccount"
     data-page="{{ $page }}"
     data-endpoint="{{ $endpoint }}">

    <div class="jb-container">

        <section class="jb-subhero jb-account-hero">
            <div>
                <span class="jb-eyebrow">JAMMIBUY ACCOUNT CENTER</span>
                <h1>{{ $title }}</h1>
                <p>{{ $description }}</p>
            </div>
            <div class="jb-account-badge">
                <span>●</span>
                حسابك في JAMMIBUY
            </div>
        </section>

        <div class="jb-account-layout">

            <aside class="jb-account-sidebar">
                <div class="jb-account-menu-title">إدارة الحساب</div>

                <a href="{{ route('account.pages.profile') }}"
                   class="{{ $page === 'profile' ? 'active' : '' }}">
                    <span>👤</span> الملف الشخصي
                </a>

                <a href="{{ route('account.pages.notifications') }}"
                   class="{{ $page === 'notifications' ? 'active' : '' }}">
                    <span>🔔</span> الإشعارات
                </a>

                <a href="{{ route('account.pages.preferences') }}"
                   class="{{ $page === 'preferences' ? 'active' : '' }}">
                    <span>⚙️</span> تفضيلات الإشعارات
                </a>

                <a href="{{ route('account.pages.sessions') }}"
                   class="{{ $page === 'sessions' ? 'active' : '' }}">
                    <span>💻</span> الجلسات والأجهزة
                </a>

                <a href="{{ route('account.pages.notification-health') }}"
                   class="{{ $page === 'health' ? 'active' : '' }}">
                    <span>🛡️</span> صحة الإشعارات
                </a>

                <a href="{{ route('account.pages.password') }}"
                   class="{{ $page === 'password' ? 'active' : '' }}">
                    <span>🔐</span> تغيير كلمة المرور
                </a>
            </aside>

            <section class="jb-account-content">

                <div class="jb-account-toolbar">
                    <div>
                        <h2>{{ $title }}</h2>
                        <p>إدارة معلوماتك ومتابعة نشاط حسابك.</p>
                    </div>

                    @if($page !== 'password')
                        <button type="button" id="jbRefresh"
                                class="jb-btn-primary">
                            تحديث البيانات
                        </button>
                    @endif
                </div>

                <div id="jbMessage"
                     class="jb-message"
                     role="status"
                     aria-live="polite">
                    جارٍ تجهيز الصفحة...
                </div>

                <div id="jbSummary" class="jb-summary"></div>

                <div id="jbContent" class="jb-data-content"></div>

                {{-- PROFILE FORM --}}
                @if($page === 'profile')
                    <form id="jbProfileForm" class="jb-form" hidden>
                        <h3>تعديل البيانات الشخصية</h3>

                        <label for="jbName">الاسم</label>
                        <input id="jbName" name="name"
                               type="text" minlength="2"
                               maxlength="120" required>

                        <label for="jbPhone">رقم الهاتف</label>
                        <input id="jbPhone" name="phone"
                               type="tel" minlength="7"
                               maxlength="25">

                        <button type="submit" class="jb-btn-primary">
                            حفظ التغييرات
                        </button>
                    </form>
                @endif

                {{-- NOTIFICATION PREFERENCES --}}
                @if($page === 'preferences')
                    <form id="jbPreferencesForm" class="jb-form" hidden>
                        <h3>إعدادات استقبال الإشعارات</h3>
                        <p class="jb-form-description">
                            اختر القنوات التي ترغب باستخدامها لكل نوع من الإشعارات.
                        </p>

                        @php
                            $preferenceGroups = [
                                'order_updates' => 'تحديثات الطلبات',
                                'payment_updates' => 'تحديثات المدفوعات',
                                'security_alerts' => 'التنبيهات الأمنية',
                                'marketing' => 'العروض والتسويق',
                            ];
                        @endphp

                        @foreach($preferenceGroups as $key => $label)
                            <div class="jb-preference-group">
                                <h4>{{ $label }}</h4>

                                <label class="jb-check-row">
                                    <input type="checkbox"
                                           name="{{ $key }}_email">
                                    <span>البريد الإلكتروني</span>
                                </label>

                                <label class="jb-check-row">
                                    <input type="checkbox"
                                           name="{{ $key }}_in_app">
                                    <span>الإشعارات داخل المنصة</span>
                                </label>
                            </div>
                        @endforeach

                        <button type="submit" class="jb-btn-primary">
                            حفظ التفضيلات
                        </button>
                    </form>
                @endif

                {{-- PASSWORD --}}
                @if($page === 'password')
                    <form id="jbPasswordForm" class="jb-form">
                        <h3>تحديث كلمة المرور</h3>

                        <label for="current_password">
                            كلمة المرور الحالية
                        </label>
                        <input id="current_password"
                               name="current_password"
                               type="password"
                               autocomplete="current-password"
                               required>

                        <label for="password">كلمة المرور الجديدة</label>
                        <input id="password"
                               name="password"
                               type="password"
                               autocomplete="new-password"
                               minlength="8" required>

                        <label for="password_confirmation">
                            تأكيد كلمة المرور الجديدة
                        </label>
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               autocomplete="new-password"
                               minlength="8" required>

                        <button type="submit" class="jb-btn-primary">
                            تحديث كلمة المرور
                        </button>
                    </form>
                @endif

            </section>
        </div>
    </div>
</div>

<style>
.jb-account {
    padding:35px 0 70px;
    color:var(--viz-text,#202c32);
}
.jb-account-layout {
    display:grid;
    grid-template-columns:260px minmax(0,1fr);
    gap:22px;
    align-items:start;
    margin-top:25px;
}
.jb-account-sidebar,.jb-account-content {
    background:var(--viz-card,#fff);
    border:1px solid var(--viz-border,#e5e9e8);
    border-radius:18px;
    padding:22px;
    min-width:0;
}
.jb-account-menu-title {
    font-weight:800;
    margin-bottom:18px;
}
.jb-account-sidebar a {
    display:flex;
    align-items:center;
    gap:12px;
    padding:13px 12px;
    margin:5px 0;
    border-radius:10px;
    color:inherit;
    text-decoration:none;
    transition:background .2s;
}
.jb-account-sidebar a:hover,
.jb-account-sidebar a.active {
    background:var(--viz-accent-bg,#e8f4ef);
    font-weight:800;
}
.jb-account-sidebar a span {font-size:19px}
.jb-account-toolbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    flex-wrap:wrap;
    margin-bottom:20px;
}
.jb-account-toolbar h2 {margin:0 0 7px}
.jb-account-toolbar p,.jb-form-description {
    margin:0;
    color:var(--viz-muted,#74817f);
    font-size:14px;
}
.jb-account-badge {
    display:inline-flex;
    align-items:center;
    gap:9px;
    padding:12px 17px;
    border-radius:30px;
    background:var(--viz-accent-bg,#e8f4ef);
    font-size:13px;
    font-weight:700;
}
.jb-account-badge span {color:#16865d}
.jb-message {
    padding:13px 16px;
    border-radius:10px;
    margin:15px 0;
    background:#f1f5f4;
    color:#43524f;
    overflow-wrap:anywhere;
}
.jb-message.error {background:#fff0ef;color:#a52c25}
.jb-message.success {background:#eaf8f0;color:#176c43}
.jb-summary {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
    gap:12px;
    margin:20px 0;
}
.jb-summary-card {
    border:1px solid var(--viz-border,#e5e9e8);
    border-radius:13px;
    padding:16px;
    min-width:0;
}
.jb-summary-card span {
    display:block;
    color:var(--viz-muted,#74817f);
    font-size:13px;
    margin-bottom:8px;
}
.jb-summary-card strong {
    display:block;
    font-size:23px;
    overflow-wrap:anywhere;
}
.jb-data-content {min-width:0}
.jb-data-card {
    border:1px solid var(--viz-border,#e5e9e8);
    border-radius:13px;
    padding:17px;
    margin-bottom:12px;
    overflow-wrap:anywhere;
}
.jb-data-card h3 {font-size:16px;margin:0 0 12px}
.jb-data-row {
    display:grid;
    grid-template-columns:minmax(110px,.7fr) minmax(0,1.3fr);
    gap:12px;
    padding:11px 0;
    border-bottom:1px solid var(--viz-border,#e5e9e8);
}
.jb-data-row:last-child {border-bottom:0}
.jb-data-label {
    color:var(--viz-muted,#74817f);
    font-size:13px;
}
.jb-data-value {overflow-wrap:anywhere;font-weight:600}
.jb-empty {
    padding:35px 15px;
    text-align:center;
    border:1px dashed var(--viz-border,#ccd5d2);
    border-radius:13px;
    color:var(--viz-muted,#74817f);
}
.jb-action-button {
    border:0;
    padding:10px 14px;
    min-height:42px;
    border-radius:8px;
    cursor:pointer;
    background:var(--viz-accent-bg,#e8f4ef);
    color:var(--viz-text,#153b35);
    font-weight:700;
    margin:5px;
}
.jb-action-button.danger {
    background:#fff0ef;
    color:#a52c25;
}
.jb-form {
    max-width:600px;
    border:1px solid var(--viz-border,#e5e9e8);
    padding:22px;
    border-radius:15px;
    margin-top:20px;
}
.jb-form h3 {margin-top:0}
.jb-form label {
    display:block;
    margin:17px 0 7px;
    font-size:14px;
    font-weight:700;
}
.jb-form input:not([type=checkbox]) {
    width:100%;
    min-width:0;
    min-height:47px;
    padding:12px;
    border:1px solid var(--viz-border,#ccd5d2);
    border-radius:9px;
    font-size:16px;
    background:transparent;
    color:inherit;
}
.jb-form [hidden] {display:none!important}
.jb-btn-primary {
    border:0;
    border-radius:9px;
    padding:12px 18px;
    min-height:44px;
    background:var(--viz-accent,#176b55);
    color:white;
    cursor:pointer;
    font-weight:800;
}
.jb-form .jb-btn-primary {margin-top:20px}
.jb-btn-primary:disabled,.jb-action-button:disabled {
    opacity:.55;
    cursor:not-allowed;
}
.jb-preference-group {
    padding:15px 0;
    border-bottom:1px solid var(--viz-border,#e5e9e8);
}
.jb-preference-group h4 {margin:0 0 12px}
.jb-check-row {
    display:flex!important;
    align-items:center;
    gap:10px;
    margin:10px 0!important;
    cursor:pointer;
}
.jb-check-row input {
    width:19px;
    height:19px;
    accent-color:var(--viz-accent,#176b55);
}
@media(max-width:800px) {
    .jb-account-layout {grid-template-columns:1fr}
    .jb-account-sidebar {
        display:grid;
        grid-template-columns:repeat(2,minmax(0,1fr));
        gap:4px;
    }
    .jb-account-menu-title {grid-column:1/-1}
}
@media(max-width:480px) {
    .jb-account {padding-top:20px}
    .jb-account-sidebar,.jb-account-content {padding:14px}
    .jb-account-sidebar {grid-template-columns:1fr 1fr}
    .jb-data-row {grid-template-columns:1fr;gap:5px}
    .jb-account-toolbar {align-items:stretch}
}
</style>

<script>
(() => {
    'use strict';

    const root = document.getElementById('jbAccount');
    if (!root || root.dataset.initialized === '1') return;
    root.dataset.initialized = '1';

    const page = root.dataset.page;
    const endpoint = root.dataset.endpoint;
    const content = document.getElementById('jbContent');
    const summary = document.getElementById('jbSummary');
    const message = document.getElementById('jbMessage');
    const csrf = @json(csrf_token());

    const labels = {
        id:'رقم السجل',
        name:'الاسم',
        email:'البريد الإلكتروني',
        phone:'رقم الهاتف',
        status:'الحالة',
        created_at:'تاريخ الإنشاء',
        updated_at:'آخر تحديث',
        unread_count:'الإشعارات غير المقروءة',
        current_device:'الجهاز الحالي',
        device:'الجهاز',
        ip_address:'عنوان الاتصال',
        last_activity:'آخر نشاط',
        read_at:'تاريخ القراءة',
        title:'العنوان',
        message:'التفاصيل',
        type:'النوع',
        order_updates:'تحديثات الطلبات',
        payment_updates:'تحديثات المدفوعات',
        security_alerts:'التنبيهات الأمنية',
        marketing:'العروض والتسويق',
        email_enabled:'البريد الإلكتروني',
        in_app_enabled:'داخل المنصة'
    };

    const preferenceGroups = [
        'order_updates',
        'payment_updates',
        'security_alerts',
        'marketing'
    ];

    function setMessage(text, type = '') {
        message.textContent = text;
        message.className = 'jb-message ' + type;
    }

    function getLabel(key) {
        return labels[key] || String(key).replaceAll('_',' ');
    }

    function unwrap(result) {
        let value = result;
        for (let i=0; i<3; i++) {
            if (!value || typeof value !== 'object' || Array.isArray(value)) break;
            if (value.data !== undefined) value = value.data;
            else break;
        }
        return value;
    }

    async function request(url, options = {}) {
        const headers = {
            Accept:'application/json',
            'X-Requested-With':'XMLHttpRequest',
            'X-CSRF-TOKEN':csrf,
            ...(options.headers || {})
        };

        if (options.body) headers['Content-Type'] = 'application/json';

        const response = await fetch(url, {
            credentials:'same-origin',
            ...options,
            headers
        });

        const text = await response.text();
        let result = {};

        try {
            result = text ? JSON.parse(text) : {};
        } catch {
            result = {message:'استجابة غير مفهومة من الخادم.'};
        }

        if (!response.ok) {
            const errors = result.errors
                ? Object.values(result.errors).flat().join(' ')
                : '';

            throw new Error(
                errors ||
                result.message ||
                'تعذر تنفيذ الطلب. رمز الاستجابة: ' + response.status
            );
        }

        return result;
    }

    function makeRow(key, value) {
        const row = document.createElement('div');
        row.className = 'jb-data-row';

        const title = document.createElement('div');
        title.className = 'jb-data-label';
        title.textContent = getLabel(key);

        const val = document.createElement('div');
        val.className = 'jb-data-value';

        if (value === null || value === undefined || value === '') {
            val.textContent = '—';
        } else if (typeof value === 'boolean') {
            val.textContent = value ? 'نعم' : 'لا';
        } else if (typeof value === 'object') {
            val.textContent = JSON.stringify(value);
        } else {
            val.textContent = String(value);
        }

        row.append(title,val);
        return row;
    }

    function renderObject(obj, heading = '') {
        const card = document.createElement('div');
        card.className = 'jb-data-card';

        if (heading) {
            const h = document.createElement('h3');
            h.textContent = heading;
            card.appendChild(h);
        }

        Object.entries(obj).forEach(([key,value]) => {
            if (value !== null && typeof value === 'object') {
                const nested = document.createElement('div');
                nested.className = 'jb-data-card';

                const h = document.createElement('h3');
                h.textContent = getLabel(key);
                nested.appendChild(h);

                if (Array.isArray(value)) {
                    value.forEach((item,index) => {
                        if (item && typeof item === 'object') {
                            nested.appendChild(
                                renderObject(item,'عنصر ' + (index+1))
                            );
                        } else {
                            nested.appendChild(makeRow(index+1,item));
                        }
                    });
                } else {
                    Object.entries(value).forEach(([k,v]) => {
                        nested.appendChild(makeRow(k,v));
                    });
                }

                card.appendChild(nested);
            } else {
                card.appendChild(makeRow(key,value));
            }
        });

        return card;
    }

    function normalizeList(data) {
        if (Array.isArray(data)) return data;

        if (data && typeof data === 'object') {
            if (Array.isArray(data.data)) return data.data;
            if (Array.isArray(data.notifications)) return data.notifications;
            if (Array.isArray(data.sessions)) return data.sessions;
            if (Array.isArray(data.items)) return data.items;
        }

        return [];
    }

    function renderData(data) {
        content.replaceChildren();

        if (data === null || data === undefined) {
            content.textContent = 'لا توجد بيانات متاحة.';
            return;
        }

        if (Array.isArray(data)) {
            if (!data.length) {
                const empty = document.createElement('div');
                empty.className = 'jb-empty';
                empty.textContent = 'لا توجد سجلات حالياً.';
                content.appendChild(empty);
                return;
            }

            data.forEach((item,index) => {
                if (item && typeof item === 'object') {
                    content.appendChild(
                        renderObject(item,'السجل ' + (index+1))
                    );
                } else {
                    content.appendChild(makeRow(index+1,item));
                }
            });

            return;
        }

        if (typeof data === 'object') {
            content.appendChild(renderObject(data));
            return;
        }

        content.appendChild(makeRow('البيانات',data));
    }

    function setSummary(labelText,value) {
        const card = document.createElement('div');
        card.className = 'jb-summary-card';

        const label = document.createElement('span');
        label.textContent = labelText;

        const strong = document.createElement('strong');
        strong.textContent = String(value);

        card.append(label,strong);
        summary.appendChild(card);
    }

    function renderNotificationActions(data) {
        const items = normalizeList(data);

        items.forEach(item => {
            if (!item || typeof item !== 'object' || !item.id) return;
            if (item.read_at) return;

            const card = [...content.children].find(el =>
                el.textContent.includes(String(item.title || ''))
            );

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'jb-action-button';
            button.textContent = 'تحديد كمقروء';

            button.addEventListener('click',async () => {
                button.disabled = true;

                try {
                    await request(
                        '/account/notifications/' +
                        encodeURIComponent(item.id) + '/read',
                        {method:'PATCH'}
                    );

                    setMessage('تم تحديث حالة الإشعار.','success');
                    await load();
                } catch(error) {
                    button.disabled = false;
                    setMessage(error.message,'error');
                }
            });

            if (card) card.appendChild(button);
            else content.appendChild(button);
        });
    }

    async function markAllRead() {
        try {
            await request('/account/notifications/read-all',{
                method:'PATCH'
            });

            setMessage('تم تحديد الإشعارات كمقروءة.','success');
            await load();
        } catch(error) {
            setMessage(error.message,'error');
        }
    }

    function fillProfile(data) {
        const form = document.getElementById('jbProfileForm');
        if (!form || !data || typeof data !== 'object') return;

        const user = data.user || data.profile || data;

        form.elements.name.value = user.name || '';
        form.elements.phone.value = user.phone || '';
        form.hidden = false;
    }

    function fillPreferences(data) {
        const form = document.getElementById('jbPreferencesForm');
        if (!form || !data || typeof data !== 'object') return;

        const preferences = data.preferences || data;

        preferenceGroups.forEach(group => {
            const settings = preferences[group] || {};

            form.elements[group + '_email'].checked =
                settings.email === true || settings.email === 1;

            form.elements[group + '_in_app'].checked =
                settings.in_app === true || settings.in_app === 1;
        });

        form.hidden = false;
    }

    async function load() {
        content.replaceChildren();
        summary.replaceChildren();

        setMessage('جارٍ تحميل البيانات...');

        try {
            const result = await request(endpoint);
            const data = unwrap(result);

            if (page === 'profile') {
                fillProfile(data);
            }

            if (page === 'preferences') {
                fillPreferences(data);
            }

            if (page === 'notifications') {
                const unread = result.unread_count ??
                    data?.unread_count ?? 0;

                setSummary('الإشعارات غير المقروءة',unread);

                const allButton = document.createElement('button');
                allButton.type = 'button';
                allButton.className = 'jb-action-button';
                allButton.textContent = 'تحديد الكل كمقروء';
                allButton.addEventListener('click',markAllRead);
                summary.appendChild(allButton);
            }

            if (page === 'sessions') {
                const revoke = document.createElement('button');
                revoke.type = 'button';
                revoke.className = 'jb-action-button danger';
                revoke.textContent = 'إنهاء الجلسات الأخرى';

                revoke.addEventListener('click',async () => {
                    if (!confirm('هل تريد إنهاء جميع الجلسات الأخرى؟')) {
                        return;
                    }

                    revoke.disabled = true;

                    try {
                        const response = await request(
                            '/account/sessions',
                            {method:'DELETE'}
                        );

                        setMessage(
                            response.message || 'تم تنفيذ الطلب.',
                            'success'
                        );

                        await load();
                    } catch(error) {
                        setMessage(error.message,'error');
                    } finally {
                        revoke.disabled = false;
                    }
                });

                summary.appendChild(revoke);
            }

            renderData(data);

            if (page === 'notifications') {
                renderNotificationActions(data);
            }

            setMessage('تم تحميل البيانات بنجاح.','success');

        } catch(error) {
            setMessage(error.message,'error');
        }
    }

    const profileForm = document.getElementById('jbProfileForm');

    if (profileForm) {
        profileForm.addEventListener('submit',async event => {
            event.preventDefault();

            const button = profileForm.querySelector('button[type=submit]');
            button.disabled = true;

            try {
                const payload = {
                    name:profileForm.elements.name.value.trim(),
                    phone:profileForm.elements.phone.value.trim() || null
                };

                const result = await request('/account/profile',{
                    method:'PATCH',
                    body:JSON.stringify(payload)
                });

                setMessage(
                    result.message || 'تم حفظ بيانات الملف الشخصي.',
                    'success'
                );

                await load();

            } catch(error) {
                setMessage(error.message,'error');
            } finally {
                button.disabled = false;
            }
        });
    }

    const preferencesForm =
        document.getElementById('jbPreferencesForm');

    if (preferencesForm) {
        preferencesForm.addEventListener('submit',async event => {
            event.preventDefault();

            const button =
                preferencesForm.querySelector('button[type=submit]');

            button.disabled = true;

            const preferences = {};

            preferenceGroups.forEach(group => {
                preferences[group] = {
                    email:preferencesForm.elements[group + '_email'].checked,
                    in_app:preferencesForm.elements[group + '_in_app'].checked
                };
            });

            try {
                const result = await request(
                    '/account/notification-preferences',
                    {
                        method:'PATCH',
                        body:JSON.stringify({preferences})
                    }
                );

                setMessage(
                    result.message || 'تم حفظ تفضيلات الإشعارات.',
                    'success'
                );

                await load();

            } catch(error) {
                setMessage(error.message,'error');
            } finally {
                button.disabled = false;
            }
        });
    }

    const passwordForm = document.getElementById('jbPasswordForm');

    if (passwordForm) {
        passwordForm.addEventListener('submit',async event => {
            event.preventDefault();

            const button =
                passwordForm.querySelector('button[type=submit]');

            const password = passwordForm.elements.password.value;
            const confirmation =
                passwordForm.elements.password_confirmation.value;

            if (password !== confirmation) {
                setMessage('كلمتا المرور غير متطابقتين.','error');
                return;
            }

            button.disabled = true;
            setMessage('جارٍ تحديث كلمة المرور...');

            try {
                const result = await request('/account/password',{
                    method:'PUT',
                    body:JSON.stringify({
                        current_password:
                            passwordForm.elements.current_password.value,
                        password,
                        password_confirmation:confirmation
                    })
                });

                passwordForm.reset();

                setMessage(
                    result.message || 'تم تحديث كلمة المرور بنجاح.',
                    'success'
                );

            } catch(error) {
                setMessage(error.message,'error');
            } finally {
                button.disabled = false;
            }
        });
    }

    const refresh = document.getElementById('jbRefresh');
    if (refresh) refresh.addEventListener('click',load);

    if (page !== 'password') load();

})();
</script>
@endsection
