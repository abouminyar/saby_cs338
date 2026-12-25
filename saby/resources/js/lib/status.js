/**
 * Pure view logic for the live status (FR-08) and alert rule (FR-09/FR-10),
 * kept free of Alpine/DOM so it can be unit-tested with node:test.
 */
export const STATUS_VIEWS = {
    normal: { title: 'طبيعي', text: 'آخر مقطع صوتي صُنّف طبيعيًا.', icon: 'check', tone: 'success' },
    seizure: { title: 'غير طبيعي', text: 'آخر مقطع صوتي صُنّف غير طبيعي.', icon: 'alert', tone: 'danger' },
    belowThreshold: { title: 'غير طبيعي', text: 'صُنّف غير طبيعي دون أن يبلغ شرط النوبة؛ لا يُعدّ نوبة.', icon: 'alert', tone: 'warning' },
    waiting: { title: 'بانتظار أول مقطع', text: 'الجهاز مرتبط ولم يصل منه تصنيف بعد.', icon: 'wave', tone: 'muted' },
    unlinked: { title: 'لا يوجد جهاز', text: 'اربط جهاز الاستشعار بالطفل لبدء المراقبة.', icon: 'link', tone: 'muted' },
};

export function statusView(status) {
    const state = status?.state ?? 'unlinked';
    if (state === 'abnormal') return status.is_seizure ? STATUS_VIEWS.seizure : STATUS_VIEWS.belowThreshold;
    // optional episode rule: an open episode stays a seizure after a normal clip
    if (status?.is_seizure && state === 'normal') return STATUS_VIEWS.seizure;
    return STATUS_VIEWS[state] ?? STATUS_VIEWS.unlinked;
}

export function confidencePercent(confidence) {
    return confidence == null ? null : Math.round(confidence * 100);
}

/** A new seizure (id never seen) raises the alarm; under the threshold rule it must reach the threshold. */
export function isNewAlertableSeizure(latest, lastSeenId, threshold = null) {
    return !!latest && latest.id > lastSeenId && (threshold == null || latest.confidence >= threshold);
}

/** FR-08 E1: label of the connection footer. */
export function connectionText(stale) {
    return stale ? 'تعذّر التحديث — تُعرض آخر حالة معروفة' : 'متصل بالخادم';
}

/** Monitoring card state for the device attached to this Mac. */
export function monitoringState(data) {
    if (!data) return { tone: 'muted', badge: '…', text: 'جارٍ التحقق من الجهاز…' };
    if (!data.bridge?.reachable) return { tone: 'muted', badge: 'غير متاحة', text: 'خدمة الجهاز على الحاسوب غير مشغّلة.' };
    const live = data.live;
    if (!live) return { tone: 'muted', badge: 'غير متاحة', text: 'الجهاز غير متصل بهذا الحاسوب.' };
    if (!live.streaming && !live.usb) return { tone: 'muted', badge: 'غير متاحة', text: 'الجهاز لا يبث حاليًا.' };
    if (live.monitoring) {
        return live.recording
            ? { tone: 'live', badge: 'تعمل', text: `يسجّل الآن… ${live.progress || 0}%` }
            : { tone: 'live', badge: 'تعمل', text: 'مقطع 5 ثوانٍ كل 15 ثانية، يُصنَّف ويُحذف الصوت.' };
    }
    return { tone: 'off', badge: 'متوقفة', text: 'لا يُسجَّل أي صوت ولن تُكتشف النوبات.' };
}
