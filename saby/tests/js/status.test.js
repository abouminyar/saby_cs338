// FR-08 / FR-09 / FR-10 view logic. Run: node --test tests/js/
import test from 'node:test';
import assert from 'node:assert/strict';

import { STATUS_VIEWS, confidencePercent, connectionText, isNewAlertableSeizure, monitoringState, statusView } from '../../resources/js/lib/status.js';

test('status views follow the classification state', () => {
    assert.equal(statusView({ state: 'normal' }).title, 'طبيعي');
    assert.equal(statusView({ state: 'normal' }).tone, 'success');
    assert.equal(statusView({ state: 'abnormal', is_seizure: true }).tone, 'danger');
    assert.equal(statusView({ state: 'waiting' }).title, 'بانتظار أول مقطع');
    assert.equal(statusView(null).title, 'لا يوجد جهاز');
    assert.equal(statusView({ state: 'unknown' }).title, 'لا يوجد جهاز');
});

test('TC-29: abnormal below the threshold is a warning, not a seizure', () => {
    const view = statusView({ state: 'abnormal', is_seizure: false });
    assert.equal(view, STATUS_VIEWS.belowThreshold);
    assert.equal(view.tone, 'warning');
});

test('FR-08: the indicator only says normal or abnormal', () => {
    const titles = new Set(['normal', 'abnormal'].flatMap((state) => [true, false].map((is_seizure) => statusView({ state, is_seizure }).title)));
    assert.deepEqual([...titles].sort(), [STATUS_VIEWS.normal.title, STATUS_VIEWS.seizure.title].sort());
    assert.equal(STATUS_VIEWS.seizure.title, STATUS_VIEWS.belowThreshold.title);
    assert.equal(statusView({ state: 'noise' }), STATUS_VIEWS.unlinked, 'no noise state exists');
});

test('optional episode rule: an open episode stays a seizure after a normal clip', () => {
    assert.equal(statusView({ state: 'normal', is_seizure: true }), STATUS_VIEWS.seizure);
    assert.equal(statusView({ state: 'unlinked', is_seizure: true }), STATUS_VIEWS.unlinked);
});

test('confidence is shown as a whole percentage', () => {
    assert.equal(confidencePercent(0.876), 88);
    assert.equal(confidencePercent(0), 0);
    assert.equal(confidencePercent(null), null);
    assert.equal(confidencePercent(undefined), null);
});

test('TC-32/TC-33: only a new seizure at or above the threshold alerts', () => {
    const seizure = { id: 7, confidence: 0.8 };
    assert.equal(isNewAlertableSeizure(seizure, 6, 0.7), true);
    assert.equal(isNewAlertableSeizure({ id: 7, confidence: 0.7 }, 6, 0.7), true, 'threshold itself');
    assert.equal(isNewAlertableSeizure({ id: 7, confidence: 0.5 }, 6, 0.7), false);
    assert.equal(isNewAlertableSeizure(seizure, 7, 0.7), false, 'already seen');
    assert.equal(isNewAlertableSeizure(null, 0, 0.7), false);
    assert.equal(isNewAlertableSeizure({ id: 7, confidence: 0.5 }, 6, null), true, 'episode rule: no threshold');
});

test('TC-30: a failed refresh keeps the last state and says so', () => {
    assert.equal(connectionText(true), 'تعذّر التحديث — تُعرض آخر حالة معروفة');
    assert.equal(connectionText(false), 'متصل بالخادم');
});

test('monitoring card states', () => {
    assert.equal(monitoringState(null).badge, '…');
    assert.equal(monitoringState({ bridge: { reachable: false } }).text, 'خدمة الجهاز على الحاسوب غير مشغّلة.');
    assert.equal(monitoringState({ bridge: { reachable: true }, live: null }).text, 'الجهاز غير متصل بهذا الحاسوب.');
    assert.equal(monitoringState({ bridge: { reachable: true }, live: { streaming: false, usb: false } }).text, 'الجهاز لا يبث حاليًا.');
    assert.equal(monitoringState({ bridge: { reachable: true }, live: { streaming: true, monitoring: true, recording: true, progress: 40 } }).text, 'يسجّل الآن… 40%');
    assert.equal(monitoringState({ bridge: { reachable: true }, live: { streaming: true, monitoring: false } }).tone, 'off');
});
