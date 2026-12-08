/**
 * SKZ Online Notification Sound Engine (Web Audio API + Web Speech API + Custom Audio)
 * Menghasilkan suara notifikasi ekstrem & lucu saat ada permohonan SKZ baru masuk.
 */
(function (window) {
    'use strict';

    var audioCtx = null;
    var isUnlocked = false;

    function getAudioCtx() {
        var Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) {
            audioCtx = new Ctx();
        }
        return audioCtx;
    }

    // Buka kunci AudioContext secara permanen pada interaksi pertama user di tab ini
    function unlockAudio() {
        var ctx = getAudioCtx();
        if (!ctx) return;
        var doUnlock = function () {
            try {
                var buf = ctx.createBuffer(1, 1, 22050);
                var src = ctx.createBufferSource();
                src.buffer = buf;
                src.connect(ctx.destination);
                src.start(0);
                isUnlocked = (ctx.state === 'running');
            } catch (e) {}
        };
        if (ctx.state === 'suspended') {
            ctx.resume().then(doUnlock).catch(function () {});
        } else {
            doUnlock();
        }
    }

    ['click', 'keydown', 'touchstart'].forEach(function (evt) {
        document.addEventListener(evt, unlockAudio, { passive: true });
    });

    function playBoingAlarm(ctx) {
        var now = ctx.currentTime;

        // 1. Boing karet ekstrem
        var osc1 = ctx.createOscillator();
        var gain1 = ctx.createGain();
        osc1.type = 'triangle';
        osc1.frequency.setValueAtTime(160, now);
        osc1.frequency.exponentialRampToValueAtTime(980, now + 0.16);
        osc1.frequency.exponentialRampToValueAtTime(280, now + 0.34);
        osc1.frequency.exponentialRampToValueAtTime(840, now + 0.50);
        gain1.gain.setValueAtTime(0.01, now);
        gain1.gain.linearRampToValueAtTime(0.55, now + 0.03);
        gain1.gain.exponentialRampToValueAtTime(0.01, now + 0.55);
        osc1.connect(gain1);
        gain1.connect(ctx.destination);
        osc1.start(now);
        osc1.stop(now + 0.56);

        // 2. Sirine kartun cepat
        var osc2 = ctx.createOscillator();
        var gain2 = ctx.createGain();
        osc2.type = 'sawtooth';
        osc2.frequency.setValueAtTime(520, now + 0.56);
        osc2.frequency.linearRampToValueAtTime(1150, now + 0.72);
        osc2.frequency.linearRampToValueAtTime(520, now + 0.88);
        osc2.frequency.linearRampToValueAtTime(1280, now + 1.04);
        gain2.gain.setValueAtTime(0.28, now + 0.56);
        gain2.gain.exponentialRampToValueAtTime(0.01, now + 1.08);
        osc2.connect(gain2);
        gain2.connect(ctx.destination);
        osc2.start(now + 0.56);
        osc2.stop(now + 1.10);

        // 3. Koin ding-ding!
        [1318.5, 1760].forEach(function (freq, idx) {
            var t = now + 1.12 + idx * 0.12;
            var bell = ctx.createOscillator();
            var bgain = ctx.createGain();
            bell.type = 'sine';
            bell.frequency.setValueAtTime(freq, t);
            bgain.gain.setValueAtTime(0.4, t);
            bgain.gain.exponentialRampToValueAtTime(0.001, t + 0.35);
            bell.connect(bgain);
            bgain.connect(ctx.destination);
            bell.start(t);
            bell.stop(t + 0.36);
        });
    }

    function playDuckQuack(ctx) {
        var now = ctx.currentTime;
        [0, 0.22, 0.44, 0.72].forEach(function (offset, i) {
            var t = now + offset;
            var dur = (i === 3) ? 0.32 : 0.16;
            var osc = ctx.createOscillator();
            var filter = ctx.createBiquadFilter();
            var gain = ctx.createGain();

            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(380, t);
            osc.frequency.exponentialRampToValueAtTime(220, t + dur);

            filter.type = 'bandpass';
            filter.frequency.setValueAtTime(1100, t);
            filter.frequency.exponentialRampToValueAtTime(650, t + dur);
            filter.Q.value = 4.5;

            gain.gain.setValueAtTime(0.01, t);
            gain.gain.linearRampToValueAtTime(0.65, t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.01, t + dur);

            osc.connect(filter);
            filter.connect(gain);
            gain.connect(ctx.destination);
            osc.start(t);
            osc.stop(t + dur + 0.02);
        });

        var b = ctx.createOscillator();
        var bg = ctx.createGain();
        b.type = 'sine';
        b.frequency.setValueAtTime(2093, now + 1.1);
        bg.gain.setValueAtTime(0.35, now + 1.1);
        bg.gain.exponentialRampToValueAtTime(0.001, now + 1.55);
        b.connect(bg);
        bg.connect(ctx.destination);
        b.start(now + 1.1);
        b.stop(now + 1.56);
    }

    function playChickenSqueak(ctx) {
        var now = ctx.currentTime;
        var osc = ctx.createOscillator();
        var lfo = ctx.createOscillator();
        var lfoGain = ctx.createGain();
        var gain = ctx.createGain();

        osc.type = 'sawtooth';
        osc.frequency.setValueAtTime(760, now);
        osc.frequency.linearRampToValueAtTime(920, now + 0.12);
        osc.frequency.exponentialRampToValueAtTime(240, now + 0.95);

        lfo.type = 'sine';
        lfo.frequency.value = 28;
        lfoGain.gain.value = 45;
        lfo.connect(lfoGain);
        lfoGain.connect(osc.frequency);

        gain.gain.setValueAtTime(0.01, now);
        gain.gain.linearRampToValueAtTime(0.4, now + 0.05);
        gain.gain.setValueAtTime(0.4, now + 0.70);
        gain.gain.exponentialRampToValueAtTime(0.005, now + 1.02);

        osc.connect(gain);
        gain.connect(ctx.destination);
        lfo.start(now);
        osc.start(now);
        lfo.stop(now + 1.03);
        osc.stop(now + 1.03);

        var pop = ctx.createOscillator();
        var pg = ctx.createGain();
        pop.type = 'sine';
        pop.frequency.setValueAtTime(420, now + 1.06);
        pop.frequency.exponentialRampToValueAtTime(1100, now + 1.14);
        pg.gain.setValueAtTime(0.4, now + 1.06);
        pg.gain.exponentialRampToValueAtTime(0.001, now + 1.16);
        pop.connect(pg);
        pg.connect(ctx.destination);
        pop.start(now + 1.06);
        pop.stop(now + 1.17);
    }

    function playFanfareExtreme(ctx) {
        var now = ctx.currentTime;
        var notes = [
            { f: 523.25, t: 0.00, d: 0.14 },
            { f: 659.25, t: 0.15, d: 0.14 },
            { f: 783.99, t: 0.30, d: 0.14 },
            { f: 1046.50, t: 0.46, d: 0.45 },
            { f: 1567.98, t: 0.96, d: 0.38 }
        ];
        notes.forEach(function (n) {
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(n.f, now + n.t);
            gain.gain.setValueAtTime(0.01, now + n.t);
            gain.gain.linearRampToValueAtTime(0.45, now + n.t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.008, now + n.t + n.d);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + n.t);
            osc.stop(now + n.t + n.d + 0.02);
        });
    }

    function speakFunny(text) {
        if (!('speechSynthesis' in window) || !text) return;
        try {
            window.speechSynthesis.cancel();
            var utter = new SpeechSynthesisUtterance(text);
            utter.lang = 'id-ID';
            utter.rate = 1.12;
            utter.pitch = 1.35;
            utter.volume = 1.0;
            window.speechSynthesis.speak(utter);
        } catch (e) {}
    }

    function runSynth(preset) {
        var ctx = getAudioCtx();
        if (!ctx) return false;
        var trigger = function () {
            isUnlocked = true;
            switch (preset) {
                case 'duck_quack':
                    playDuckQuack(ctx);
                    break;
                case 'chicken_squeak':
                    playChickenSqueak(ctx);
                    break;
                case 'fanfare_extreme':
                    playFanfareExtreme(ctx);
                    break;
                case 'boing_alarm':
                default:
                    playBoingAlarm(ctx);
                    break;
            }
        };
        if (ctx.state === 'suspended') {
            ctx.resume().then(trigger).catch(function () {});
            return false;
        }
        trigger();
        return true;
    }

    window.SkzNotifPlayer = {
        isReady: function () {
            var ctx = getAudioCtx();
            return isUnlocked || (ctx && ctx.state === 'running');
        },
        play: function (preset, customUrl, announceText) {
            if (preset === 'custom' && customUrl) {
                try {
                    var audio = new Audio(customUrl);
                    audio.volume = 1.0;
                    var p = audio.play();
                    if (p && typeof p.catch === 'function') {
                        p.catch(function () {
                            runSynth('boing_alarm');
                        });
                    }
                    if (announceText) {
                        setTimeout(function () { speakFunny(announceText); }, 1200);
                    }
                    return true;
                } catch (e) {
                    return runSynth('boing_alarm');
                }
            }
            var ok = runSynth(preset || 'boing_alarm');
            if (announceText) {
                setTimeout(function () { speakFunny(announceText); }, 1200);
            }
            return ok;
        }
    };
})(window);
