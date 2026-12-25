/** FR-10 audible alarm, synthesised with Web Audio (no audio file needed). */
export function createAlarm() {
    let ctx = null;
    let timer = null;

    function beep(at, freq, duration) {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'square';
        osc.frequency.setValueAtTime(freq, at);
        gain.gain.setValueAtTime(0.0001, at);
        gain.gain.exponentialRampToValueAtTime(0.25, at + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, at + duration);
        osc.connect(gain).connect(ctx.destination);
        osc.start(at);
        osc.stop(at + duration + 0.02);
    }

    function pattern() {
        const t = ctx.currentTime + 0.02;
        beep(t, 880, 0.18);
        beep(t + 0.24, 660, 0.18);
        beep(t + 0.48, 880, 0.18);
        beep(t + 0.72, 660, 0.3);
    }

    return {
        async unlock() {
            try {
                ctx = ctx ?? new (window.AudioContext || window.webkitAudioContext)();
                if (ctx.state === 'suspended') await ctx.resume();
                // a near-silent blip proves playback is allowed
                beep(ctx.currentTime + 0.01, 440, 0.05);
                return ctx.state === 'running';
            } catch {
                return false;
            }
        },
        start() {
            if (!ctx || timer) return;
            pattern();
            timer = setInterval(pattern, 1600);
        },
        stop() {
            clearInterval(timer);
            timer = null;
        },
    };
}
