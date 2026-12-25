/**
 * Interval that keeps firing in background tabs. Browsers throttle chained
 * timers on hidden pages (down to once a minute), which would break the
 * "<= 5 s" refresh of FR-08/FR-10; timers inside a Worker are not throttled.
 */
const WORKER_SOURCE = `
    const timers = new Map();
    onmessage = ({ data }) => {
        if (data.cmd === 'start') timers.set(data.id, setInterval(() => postMessage(data.id), data.ms));
        if (data.cmd === 'stop') { clearInterval(timers.get(data.id)); timers.delete(data.id); }
    };
`;

let worker = null;
const callbacks = new Map();
let nextId = 1;

function getWorker() {
    if (worker !== null) return worker;
    try {
        worker = new Worker(URL.createObjectURL(new Blob([WORKER_SOURCE], { type: 'text/javascript' })));
        worker.onmessage = ({ data }) => callbacks.get(data)?.();
    } catch {
        worker = false;
    }
    return worker;
}

export function ticker(ms, callback) {
    let running = false;
    const guarded = async () => {
        if (running) return; // never overlap slow requests
        running = true;
        try { await callback(); } finally { running = false; }
    };

    const w = getWorker();
    if (w) {
        const id = nextId++;
        callbacks.set(id, guarded);
        w.postMessage({ cmd: 'start', id, ms });
        return () => { w.postMessage({ cmd: 'stop', id }); callbacks.delete(id); };
    }
    const handle = setInterval(guarded, ms);
    return () => clearInterval(handle);
}
