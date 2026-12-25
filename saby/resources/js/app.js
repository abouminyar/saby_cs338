import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';

import { api } from './lib/api.js';
import { ticker } from './lib/ticker.js';
import { createAlarm } from './lib/alarm.js';
import { subscribeFeed } from './lib/feed.js';
import { deviceMatches, userMatches } from './lib/search.js';
import { confidencePercent, connectionText, isNewAlertableSeizure, monitoringState, statusView } from './lib/status.js';

/* -----------------------------------------------------------------------
 | Global stores
 * --------------------------------------------------------------------- */
const storage = {
    get(key, fallback = null) {
        try { return localStorage.getItem(key) ?? fallback; } catch { return fallback; }
    },
    set(key, value) {
        try { localStorage.setItem(key, value); } catch { /* private mode */ }
    },
};

document.addEventListener('alpine:init', () => {
    Alpine.store('theme', {
        mode: storage.get('saby-theme', 'system'),
        get dark() { return document.documentElement.classList.contains('dark'); },
        toggle() {
            this.mode = this.dark ? 'light' : 'dark';
            storage.set('saby-theme', this.mode);
            document.documentElement.classList.toggle('dark', this.mode === 'dark');
        },
    });

    Alpine.store('toasts', {
        items: [],
        push(message, type = 'info', timeout = 4500) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type, visible: true });
            if (timeout) setTimeout(() => this.dismiss(id), timeout);
        },
        dismiss(id) {
            const toast = this.items.find((item) => item.id === id);
            if (!toast) return;
            toast.visible = false;
            setTimeout(() => { this.items = this.items.filter((item) => item.id !== id); }, 250);
        },
    });

    Alpine.store('confirm', {
        open: false, title: '', description: '', confirmLabel: 'تأكيد', destructive: false, resolver: null,
        ask({ title, description = '', confirmLabel = 'تأكيد', destructive = false }) {
            Object.assign(this, { open: true, title, description, confirmLabel, destructive });
            return new Promise((resolve) => { this.resolver = resolve; });
        },
        accept() { this.open = false; this.resolver?.(true); },
        cancel() { if (!this.open) return; this.open = false; this.resolver?.(false); },
    });

    /*
     * FR-09 / FR-10: alerts are armed by an explicit click (which is also what
     * browsers require before audio may play) and only for this page view.
     */
    const alarm = createAlarm();
    const originalTitle = document.title;
    let titleTimer = null;

    Alpine.store('alerts', {
        enabled: false,
        ringing: false,
        denied: false,
        activeEvent: null,
        async enable() {
            const ok = await alarm.unlock();
            if (!ok) {
                this.denied = true;
                Alpine.store('toasts').push('رفض المتصفح تشغيل الصوت؛ التنبيهات غير مفعّلة.', 'error');
                return;
            }
            this.enabled = true;
            this.denied = false;
            Alpine.store('toasts').push('تم تفعيل التنبيهات: نافذة تنبيه + صوت.', 'success', 6000);
        },
        disable() {
            this.enabled = false;
            this.silence();
            Alpine.store('toasts').push('تم إيقاف التنبيهات.', 'info');
        },
        toggle() { this.enabled ? this.disable() : this.enable(); },
        /* FR-10: visual alert (banner + tab title) and a looping alarm, while this page is open */
        trigger(event) {
            if (!this.enabled) return false;
            this.activeEvent = event;
            this.ringing = true;
            alarm.start();
            const who = event.child?.name ?? 'الطفل';
            clearInterval(titleTimer);
            let flip = false;
            titleTimer = setInterval(() => {
                flip = !flip;
                document.title = flip ? `⚠️ نوبة — ${who}` : originalTitle;
            }, 900);
            return true;
        },
        silence() {
            this.ringing = false;
            alarm.stop();
            clearInterval(titleTimer);
            document.title = originalTitle;
        },
        /* lets the parent hear/see exactly what a real alert looks like */
        async test() {
            if (!this.enabled) await this.enable();
            if (!this.enabled) return;
            alarm.start();
            setTimeout(() => { if (!this.ringing) alarm.stop(); }, 3500);
        },
    });
});

/* -----------------------------------------------------------------------
 | Layout
 * --------------------------------------------------------------------- */
Alpine.data('sidebarShell', () => ({
    open: storage.get('saby-sidebar', 'open') !== 'closed',
    mobileOpen: false,
    toggle() {
        if (window.matchMedia('(max-width: 767px)').matches) {
            this.mobileOpen = !this.mobileOpen;
            return;
        }
        this.open = !this.open;
        storage.set('saby-sidebar', this.open ? 'open' : 'closed');
    },
}));

/* -----------------------------------------------------------------------
 | UC-USR-03/05: live status + seizure alert (polls <= 5 s)
 * --------------------------------------------------------------------- */
Alpine.data('liveStatus', ({ url, feedUrl, initial, recent, interval }) => ({
    status: initial,
    recent: recent ?? [],
    lastSeizureId: initial?.latest_seizure?.id ?? 0,
    stale: false,
    updatedAt: new Date(),
    flash: false,
    stop: null,

    init() {
        this.stop = ticker(interval, () => this.refresh());
        this.$watch('status.state', (now, before) => {
            if (now !== before) { this.flash = true; setTimeout(() => (this.flash = false), 900); }
        });
    },
    destroy() { this.stop?.(); },

    async refresh() {
        try {
            const next = await api(url);
            this.status = next;
            this.stale = false;
            this.updatedAt = new Date();
            const latest = next.latest_seizure;
            if (isNewAlertableSeizure(latest, this.lastSeizureId, next.threshold)) {
                this.lastSeizureId = latest.id;
                this.recent = await api(`${feedUrl}?limit=5`).catch(() => [latest, ...this.recent].slice(0, 5));
                Alpine.store('alerts').trigger(latest);
            }
        } catch {
            this.stale = true; // E1: keep the last state, retry next cycle
        }
    },

    get state() { return this.status?.state ?? 'unlinked'; },
    get alarmVisible() { return Alpine.store('alerts').ringing; },
    get view() { return statusView(this.status); },
    get confidencePct() { return confidencePercent(this.status?.confidence); },
    get connectionText() { return connectionText(this.stale); },
    get updatedText() {
        return this.updatedAt.toLocaleTimeString('ar-LY', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    },
}));

/* -----------------------------------------------------------------------
 | UC-USR-06/07: seizure log with inline notes
 * --------------------------------------------------------------------- */
Alpine.data('seizureLog', ({ events }) => ({
    events,
    editing: null,
    draft: '',
    error: '',
    saving: false,

    edit(event) {
        this.editing = event.id;
        this.draft = event.note ?? '';
        this.error = '';
        setTimeout(() => document.getElementById(`note-${event.id}`)?.focus(), 260); // after x-collapse
    },
    cancel() { this.editing = null; this.error = ''; },
    async save(event) {
        if (!this.draft.trim()) { this.error = 'اكتب نص الملاحظة قبل الحفظ.'; return; }
        this.saving = true;
        try {
            const updated = await api(event.note_url, { method: 'PATCH', body: { note: this.draft } });
            Object.assign(event, updated);
            this.editing = null;
            Alpine.store('toasts').push('تم حفظ الملاحظة.', 'success');
        } catch (e) {
            this.error = e.data?.errors?.note?.[0] ?? e.message;
        } finally {
            this.saving = false;
        }
    },
}));

/* -----------------------------------------------------------------------
 | Admin: users table (UC-ADM-01 / UC-ADM-04)
 * --------------------------------------------------------------------- */
Alpine.data('usersTable', ({ users }) => ({
    users,
    query: '',
    filter: 'all',
    expanded: {},
    busy: null,

    get filtered() {
        return this.users.filter((u) => (this.filter === 'all' || u.status === this.filter) && userMatches(u, this.query));
    },
    count(status) { return status === 'all' ? this.users.length : this.users.filter((u) => u.status === status).length; },
    async toggleStatus(user) {
        const suspend = user.status === 'active';
        const ok = await Alpine.store('confirm').ask({
            title: suspend ? `إيقاف حساب ${user.name}؟` : `إعادة تفعيل حساب ${user.name}؟`,
            description: suspend ? 'لن يتمكن المستخدم من تسجيل الدخول، وستُغلق جلساته المفتوحة فورًا.' : 'سيتمكن المستخدم من تسجيل الدخول مجددًا.',
            confirmLabel: suspend ? 'إيقاف الحساب' : 'إعادة التفعيل',
            destructive: suspend,
        });
        if (!ok) return;
        this.busy = user.id;
        try {
            const updated = await api(user.status_url, { method: 'PATCH', body: { status: suspend ? 'suspended' : 'active' } });
            Object.assign(user, updated);
            Alpine.store('toasts').push(suspend ? 'تم إيقاف الحساب.' : 'تمت إعادة تفعيل الحساب.', 'success');
        } catch (e) {
            Alpine.store('toasts').push(e.message, 'error');
        } finally {
            this.busy = null;
        }
    },
    async remove(user) {
        const ok = await Alpine.store('confirm').ask({
            title: `حذف حساب ${user.name}؟`,
            description: `سيُحذف الحساب وبيانات ${user.children.length} طفل وسجل نوباتهم نهائيًا، وتُفكّ الأجهزة المرتبطة. لا يمكن التراجع عن هذا الإجراء.`,
            confirmLabel: 'حذف نهائي',
            destructive: true,
        });
        if (!ok) return;
        this.busy = user.id;
        try {
            await api(user.delete_url, { method: 'DELETE' });
            this.users = this.users.filter((u) => u.id !== user.id);
            Alpine.store('toasts').push('تم حذف الحساب.', 'success');
        } catch (e) {
            Alpine.store('toasts').push(e.message, 'error');
        } finally {
            this.busy = null;
        }
    },
}));

/* -----------------------------------------------------------------------
 | Admin: devices table (UC-ADM-02), live connection state
 * --------------------------------------------------------------------- */
Alpine.data('devicesTable', ({ url, devices, interval, attachedCode = null }) => ({
    devices,
    filter: 'all',
    query: '',
    attachedCode,
    stop: null,
    init() { if (url) this.stop = ticker(interval, () => this.refresh()); },
    destroy() { this.stop?.(); },
    async refresh() {
        try { this.devices = await api(url); } catch { /* keep last */ }
    },
    get filtered() {
        return this.devices.filter((d) => {
            if (this.filter === 'online' && !d.online) return false;
            if (this.filter === 'offline' && d.online) return false;
            return deviceMatches(d, this.query);
        });
    },
    get onlineCount() { return this.devices.filter((d) => d.online).length; },
}));

/* -----------------------------------------------------------------------
 | Admin: live KPI cards (UC-ADM-03)
 * --------------------------------------------------------------------- */
Alpine.data('statsCards', ({ url, stats, interval }) => ({
    stats,
    stop: null,
    init() { this.stop = ticker(interval, async () => { try { this.stats = await api(url); } catch { /* keep */ } }); },
    destroy() { this.stop?.(); },
}));

/* -----------------------------------------------------------------------
 | Device mock-up bound to the real unit attached to this Mac
 * --------------------------------------------------------------------- */
Alpine.data('deviceMockup', ({ url, testUrl, stopUrl, wifiUrl, monitoringUrl, interval }) => ({
    wifi: { ssid: '', password: '', saving: false },
    data: null,
    fetchError: false,
    xray: false,
    labels: true,
    busy: false,
    message: 'يُلتقط الصوت من ميكروفون INMP441 عبر USB أو Wi-Fi ثم يُصنَّف بنموذج CNN14 على هذا الحاسوب.',
    feed: null,

    init() {
        this.feed = subscribeFeed(url, interval, ({ data, error }) => {
            this.data = data;
            this.fetchError = !!error;
        });
    },
    destroy() { this.feed?.unsubscribe(); },

    refresh() { return this.feed?.refresh(); },

    get live() { return this.data?.live ?? null; },
    get powered() { return !!(this.live && (this.live.usb || this.live.streaming)); },
    get verdict() { return this.live?.analysis ?? null; },
    get statusLed() {
        if (this.live?.streaming) return { on: true, blink: true, text: 'يومض: يبث عبر Wi-Fi' };
        if (this.live?.usb) return { on: true, blink: false, text: 'ثابت: متصل عبر USB' };
        return { on: false, blink: false, text: 'مطفأ' };
    },
    get glowColor() {
        if (!this.powered) return 'transparent';
        if (this.live?.recording) return 'var(--color-destructive)';
        if (this.verdict) {
            return this.verdict.abnormal ? 'var(--color-destructive)' : 'var(--color-success)';
        }
        return 'var(--color-info)';
    },
    get connection() {
        if (!this.data) return { key: 'loading', text: 'جارٍ الاتصال بالجهاز…', hint: '', ring: '', dot: 'bg-muted-foreground' };
        if (!this.data.bridge.reachable) {
            return { key: 'bridge-off', text: 'خدمة الجهاز على الحاسوب غير مشغّلة', hint: 'شغّل mvp_app.py على المنفذ 8080 لقراءة الجهاز', ring: 'text-muted-foreground', dot: 'bg-destructive' };
        }
        if (!this.live) {
            return { key: 'other', text: 'غير متصل بهذا الحاسوب', hint: 'آخر حالة معروفة من الخادم معروضة', ring: 'text-muted-foreground', dot: 'bg-muted-foreground' };
        }
        if (this.live.recording) return { key: this.live.streaming ? 'wifi' : 'usb', text: 'يسجّل الآن…', hint: 'التقاط مقطع 5 ثوانٍ من INMP441', ring: 'text-destructive border-destructive/40', dot: 'bg-destructive animate-pulse' };
        if (this.live.streaming) return { key: 'wifi', text: 'متصل ويبث عبر Wi-Fi', hint: `بث PCM 16 kHz من ${this.live.ip}`, ring: 'text-success border-success/40', dot: 'bg-success' };
        if (this.live.usb) return { key: 'usb', text: 'متصل عبر USB', hint: 'الجهاز موصول بكابل USB-C بهذا الحاسوب', ring: 'text-foreground', dot: 'bg-info' };
        return { key: 'idle', text: 'لا يوجد بث', hint: 'شغّل الجهاز أو وصّله عبر USB', ring: 'text-muted-foreground', dot: 'bg-muted-foreground' };
    },

    async startTest() {
        this.busy = true;
        this.message = 'جارٍ طلب التسجيل من الجهاز…';
        try {
            const res = await api(testUrl, { method: 'POST' });
            this.message = res.message;
            Alpine.store('toasts').push(res.message, 'success');
            await this.refresh();
        } catch (e) {
            this.message = e.message;
            Alpine.store('toasts').push(e.message, 'error');
        } finally {
            this.busy = false;
        }
    },
    async toggleMonitoring() {
        await setMonitoring(monitoringUrl, !this.live?.monitoring, () => this.refresh());
    },
    async saveWifi() {
        this.wifi.saving = true;
        try {
            const res = await api(wifiUrl, { method: 'POST', body: { ssid: this.wifi.ssid, password: this.wifi.password } });
            this.wifi.password = '';
            this.message = res.message;
            Alpine.store('toasts').push(res.message, 'success', 7000);
        } catch (e) {
            Alpine.store('toasts').push(e.message, 'error');
        } finally {
            this.wifi.saving = false;
        }
    },
    async stopTest() {
        try {
            const res = await api(stopUrl, { method: 'POST' });
            this.message = res.message;
            await this.refresh();
        } catch (e) {
            Alpine.store('toasts').push(e.message, 'error');
        }
    },
}));

/** Shared by the mock-up and the dashboard card: confirm before stopping, then report. */
async function setMonitoring(url, enabled, refresh) {
    if (!enabled) {
        const ok = await Alpine.store('confirm').ask({
            title: 'إيقاف المراقبة؟',
            description: 'سيتوقف الجهاز عن تسجيل المقاطع وتصنيفها، ولن تُكتشف أي نوبة حتى تعيد تشغيل المراقبة.',
            confirmLabel: 'إيقاف المراقبة',
            destructive: true,
        });
        if (!ok) return false;
    }
    try {
        const res = await api(url, { method: 'POST', body: { enabled } });
        Alpine.store('toasts').push(res.message, enabled ? 'success' : 'info');
        await refresh();
        return true;
    } catch (e) {
        Alpine.store('toasts').push(e.message, 'error');
        return false;
    }
}

/* -----------------------------------------------------------------------
 | Parent dashboard: start / stop monitoring (recording) of the real unit
 * --------------------------------------------------------------------- */
Alpine.data('monitorControl', ({ url, toggleUrl, interval }) => ({
    data: null,
    busy: false,
    feed: null,
    init() {
        // same URL as the device mock-up on this page: one shared poll
        this.feed = subscribeFeed(url, interval, ({ data }) => { this.data = data; });
    },
    destroy() { this.feed?.unsubscribe(); },
    refresh() { return this.feed?.refresh(); },
    get live() { return this.data?.live ?? null; },
    get available() { return !!this.live; },
    get monitoring() { return !!this.live?.monitoring; },
    get recording() { return !!this.live?.recording; },
    get state() { return monitoringState(this.data); },
    async toggle() {
        this.busy = true;
        try {
            await setMonitoring(toggleUrl, !this.monitoring, () => this.refresh());
        } finally {
            this.busy = false;
        }
    },
}));

/* -----------------------------------------------------------------------
 | Forms: submit spinner
 * --------------------------------------------------------------------- */
Alpine.data('submitting', () => ({
    loading: false,
    submit() { this.loading = true; },
}));

window.Alpine = Alpine;
Alpine.plugin(focus);
Alpine.plugin(collapse);
Alpine.start();
