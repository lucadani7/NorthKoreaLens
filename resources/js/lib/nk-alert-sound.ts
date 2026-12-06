/**
 * The NK Alert sound: a rocket launch that is meant to be unpleasant. Built with the Web Audio API, so
 * there is no audio file. The sound repeats every 6 seconds until stopMissileAlert() is called, and stops
 * by itself after 5 minutes. The master volume never goes above half of full scale, and a limiter caps the peaks.
 */

const CYCLE_SECONDS = 6.2;
const REPEAT_MS = 6000;
const AUTO_STOP_MS = 5 * 60 * 1000;
const MAX_GAIN = 0.5;

type AudioWindow = Window & { webkitAudioContext?: typeof AudioContext };

let context: AudioContext | null = null;
let loopTimer: ReturnType<typeof setInterval> | null = null;
let safetyTimer: ReturnType<typeof setTimeout> | null = null;
const masters = new Set<GainNode>();
const listeners = new Set<() => void>();

function notify(): void {
    listeners.forEach((listener) => listener());
}

/** Calls the listener whenever the sound starts or stops; returns the function that unsubscribes. */
export function subscribeToAlertSound(listener: () => void): () => void {
    listeners.add(listener);

    return () => {
        listeners.delete(listener);
    };
}

export function isAlertSoundPlaying(): boolean {
    return loopTimer !== null;
}

/** Quiet hours: from 22:00 to 07:00 on the visitor's device. */
export function isQuietHour(date: Date): boolean {
    const hour = date.getHours();

    return hour >= 22 || hour < 7;
}

function noiseBuffer(audio: AudioContext, brown: boolean): AudioBuffer {
    const length = Math.floor(audio.sampleRate * CYCLE_SECONDS);
    const buffer = audio.createBuffer(1, length, audio.sampleRate);
    const data = buffer.getChannelData(0);
    let last = 0;

    for (let i = 0; i < length; i++) {
        const white = Math.random() * 2 - 1;

        if (brown) {
            last = (last + 0.02 * white) / 1.02;
            data[i] = last * 3.5;
        } else {
            data[i] = white;
        }
    }

    return buffer;
}

function curve(
    size: number,
    strength: number,
    scale: number,
): Float32Array<ArrayBuffer> {
    const values = new Float32Array(size);

    for (let i = 0; i < size; i++) {
        values[i] = Math.tanh((i / (size / 2) - 1) * strength) * scale;
    }

    return values;
}

function playCycle(audio: AudioContext, volume: number): void {
    const t0 = audio.currentTime + 0.05;
    const peak = Math.min(Math.max(volume, 0), 1) * MAX_GAIN;

    const master = audio.createGain();
    master.gain.setValueAtTime(0, t0);
    master.gain.linearRampToValueAtTime(peak, t0 + 0.01);
    master.gain.setValueAtTime(peak, t0 + CYCLE_SECONDS - 0.15);
    master.gain.linearRampToValueAtTime(0, t0 + CYCLE_SECONDS);

    const drive = audio.createWaveShaper();
    drive.curve = curve(2048, 4, 0.8);
    const limiter = audio.createDynamicsCompressor();
    limiter.threshold.value = -12;
    limiter.knee.value = 0;
    limiter.ratio.value = 20;
    limiter.attack.value = 0.003;
    limiter.release.value = 0.1;
    master.connect(drive).connect(limiter).connect(audio.destination);

    const brown = noiseBuffer(audio, true);
    const white = noiseBuffer(audio, false);
    const end = t0 + CYCLE_SECONDS;

    // The engine: a low rumble that swells fast, then fades.
    const rumble = audio.createBufferSource();
    rumble.buffer = brown;
    const low = audio.createBiquadFilter();
    low.type = 'lowpass';
    low.frequency.setValueAtTime(90, t0);
    low.frequency.exponentialRampToValueAtTime(700, t0 + 1.62);
    low.frequency.exponentialRampToValueAtTime(150, t0 + 5.76);
    const rumbleGain = audio.createGain();
    rumbleGain.gain.setValueAtTime(0, t0);
    rumbleGain.gain.linearRampToValueAtTime(4.5, t0 + 0.54);
    rumbleGain.gain.setValueAtTime(4.5, t0 + 2.88);
    rumbleGain.gain.linearRampToValueAtTime(0, t0 + 5.94);
    rumble.connect(low).connect(rumbleGain).connect(master);
    rumble.start(t0);
    rumble.stop(end);

    // The breath of the exhaust: rises like a burn, then falls like a Doppler shift.
    const breath = audio.createBufferSource();
    breath.buffer = white;
    const band = audio.createBiquadFilter();
    band.type = 'bandpass';
    band.Q.value = 1.2;
    band.frequency.setValueAtTime(500, t0);
    band.frequency.exponentialRampToValueAtTime(3200, t0 + 1.62);
    band.frequency.exponentialRampToValueAtTime(350, t0 + 5.04);
    const breathGain = audio.createGain();
    breathGain.gain.setValueAtTime(0, t0);
    breathGain.gain.linearRampToValueAtTime(1.6, t0 + 1.08);
    breathGain.gain.linearRampToValueAtTime(1.3, t0 + 2.52);
    breathGain.gain.linearRampToValueAtTime(0, t0 + 5.4);
    breath.connect(band).connect(breathGain).connect(master);
    breath.start(t0);
    breath.stop(end);

    // The ignition: a bass hit, 70 Hz falling to 35 Hz.
    const boom = audio.createOscillator();
    boom.type = 'sine';
    boom.frequency.setValueAtTime(70, t0);
    boom.frequency.exponentialRampToValueAtTime(35, t0 + 1.44);
    const boomGain = audio.createGain();
    boomGain.gain.setValueAtTime(1.6, t0);
    boomGain.gain.exponentialRampToValueAtTime(0.01, t0 + 1.8);
    boom.connect(boomGain).connect(master);
    boom.start(t0);
    boom.stop(t0 + 1.98);

    // Harsh tones go through a distortion stage.
    const shaper = audio.createWaveShaper();
    shaper.curve = curve(1024, 6, 1);
    const sweepGain = audio.createGain();
    sweepGain.gain.setValueAtTime(1.2, t0);
    sweepGain.gain.linearRampToValueAtTime(0, t0 + 3.24);
    shaper.connect(sweepGain).connect(master);

    // Two slightly detuned sweeps beat against each other: 2400 Hz falling to 650 Hz.
    for (const detune of [1, 1.045]) {
        const sweep = audio.createOscillator();
        sweep.type = 'sawtooth';
        sweep.frequency.setValueAtTime(2400 * detune, t0);
        sweep.frequency.exponentialRampToValueAtTime(650 * detune, t0 + 2.88);
        sweep.connect(shaper);
        sweep.start(t0);
        sweep.stop(t0 + 3.42);
    }

    // A wail that swings between 900 and 1700 Hz.
    const wail = audio.createOscillator();
    wail.type = 'square';
    wail.frequency.value = 1300;
    const wailLfo = audio.createOscillator();
    wailLfo.type = 'triangle';
    wailLfo.frequency.value = 6;
    const wailDepth = audio.createGain();
    wailDepth.gain.value = 400;
    wailLfo.connect(wailDepth).connect(wail.frequency);
    const wailGain = audio.createGain();
    wailGain.gain.setValueAtTime(0, t0 + 0.54);
    wailGain.gain.linearRampToValueAtTime(0.35, t0 + 1.08);
    wailGain.gain.setValueAtTime(0.35, t0 + 4.68);
    wailGain.gain.linearRampToValueAtTime(0, t0 + 5.4);
    wail.connect(wailGain).connect(master);
    wail.start(t0 + 0.72);
    wailLfo.start(t0 + 0.72);
    wail.stop(t0 + 5.58);
    wailLfo.stop(t0 + 5.58);

    // The whistle of the projectile: rises fast, falls like a Doppler shift, with a fast tremolo.
    const whistle = audio.createOscillator();
    whistle.type = 'sawtooth';
    whistle.frequency.setValueAtTime(900, t0);
    whistle.frequency.exponentialRampToValueAtTime(3300, t0 + 1.62);
    whistle.frequency.exponentialRampToValueAtTime(380, t0 + 4.5);
    const tremolo = audio.createGain();
    tremolo.gain.value = 0.6;
    const tremoloLfo = audio.createOscillator();
    tremoloLfo.type = 'square';
    tremoloLfo.frequency.value = 17;
    const tremoloDepth = audio.createGain();
    tremoloDepth.gain.value = 0.4;
    tremoloLfo.connect(tremoloDepth).connect(tremolo.gain);
    const whistleGain = audio.createGain();
    whistleGain.gain.setValueAtTime(0, t0);
    whistleGain.gain.linearRampToValueAtTime(0.9, t0 + 0.9);
    whistleGain.gain.setValueAtTime(0.9, t0 + 2.88);
    whistleGain.gain.linearRampToValueAtTime(0, t0 + 4.68);
    whistle.connect(shaper);
    whistle.connect(tremolo).connect(whistleGain).connect(master);
    whistle.start(t0);
    tremoloLfo.start(t0);
    whistle.stop(t0 + 4.86);
    tremoloLfo.stop(t0 + 4.86);

    // Noise through a very sharp filter that follows the whistle: the "scream".
    const hiss = audio.createBufferSource();
    hiss.buffer = white;
    const hissBand = audio.createBiquadFilter();
    hissBand.type = 'bandpass';
    hissBand.Q.value = 30;
    hissBand.frequency.setValueAtTime(900, t0);
    hissBand.frequency.exponentialRampToValueAtTime(3300, t0 + 1.62);
    hissBand.frequency.exponentialRampToValueAtTime(380, t0 + 4.5);
    const hissGain = audio.createGain();
    hissGain.gain.setValueAtTime(0, t0);
    hissGain.gain.linearRampToValueAtTime(5, t0 + 0.9);
    hissGain.gain.setValueAtTime(5, t0 + 2.88);
    hissGain.gain.linearRampToValueAtTime(0, t0 + 4.68);
    hiss.connect(hissBand).connect(hissGain).connect(master);
    hiss.start(t0);
    hiss.stop(t0 + 4.86);

    // An air-raid siren: two harsh tones that alternate, 960 and 770 Hz.
    const raid = audio.createOscillator();
    raid.type = 'sawtooth';
    const raidGain = audio.createGain();
    raidGain.gain.setValueAtTime(0, t0 + 0.18);
    raidGain.gain.linearRampToValueAtTime(0.3, t0 + 0.36);
    raidGain.gain.setValueAtTime(0.3, t0 + 4.86);
    raidGain.gain.linearRampToValueAtTime(0, t0 + 5.76);
    for (let k = 0; k < 14; k++) {
        raid.frequency.setValueAtTime(k % 2 ? 770 : 960, t0 + 0.18 + k * 0.4);
    }
    raid.connect(shaper);
    raid.connect(raidGain).connect(master);
    raid.start(t0 + 0.18);
    raid.stop(t0 + 5.76);

    // A growl in the chest: a distorted sawtooth at 55 Hz falling to 40 Hz.
    const growl = audio.createOscillator();
    growl.type = 'sawtooth';
    growl.frequency.setValueAtTime(55, t0);
    growl.frequency.exponentialRampToValueAtTime(40, t0 + 4.5);
    const growlGain = audio.createGain();
    growlGain.gain.setValueAtTime(0.9, t0);
    growlGain.gain.setValueAtTime(0.9, t0 + 3.6);
    growlGain.gain.linearRampToValueAtTime(0, t0 + 5.4);
    growl.connect(growlGain).connect(master);
    growl.start(t0);
    growl.stop(t0 + 5.58);

    // Nine radar beeps, 3100 and 3350 Hz.
    for (let i = 0; i < 9; i++) {
        const start = t0 + 2.7 + i * 0.36;
        const beep = audio.createOscillator();
        beep.type = 'square';
        beep.frequency.value = i % 2 ? 3350 : 3100;
        const beepGain = audio.createGain();
        beepGain.gain.setValueAtTime(0, start);
        beepGain.gain.linearRampToValueAtTime(0.5, start + 0.01);
        beepGain.gain.setValueAtTime(0.5, start + 0.13);
        beepGain.gain.linearRampToValueAtTime(0, start + 0.16);
        beep.connect(beepGain).connect(master);
        beep.start(start);
        beep.stop(start + 0.2);
    }

    masters.add(master);
    rumble.onended = () => {
        masters.delete(master);
    };
}

/** Whether the browser lets the sound start now: it needs a click or a key press on the page first. */
export function canPlayAlertSound(): boolean {
    return context !== null && context.state === 'running';
}

/** Call it from the first click or key press on the page: the browser then lets the alert sound start by itself later. */
export function unlockAlertSound(): void {
    const AudioContextClass =
        window.AudioContext ?? (window as AudioWindow).webkitAudioContext;

    if (!AudioContextClass) {
        return;
    }

    context = context ?? new AudioContextClass();
    void context.resume();
}

/** Starts the alert sound; it repeats until stopMissileAlert(). `volume` goes from 0 to 1. Call it from a click or a key press, or the browser keeps it silent. */
export function startMissileAlert(volume: number): void {
    stopMissileAlert();

    const AudioContextClass =
        window.AudioContext ?? (window as AudioWindow).webkitAudioContext;

    if (!AudioContextClass) {
        return;
    }

    context = context ?? new AudioContextClass();
    const audio = context;

    void audio.resume();
    playCycle(audio, volume);
    loopTimer = setInterval(() => playCycle(audio, volume), REPEAT_MS);
    safetyTimer = setTimeout(stopMissileAlert, AUTO_STOP_MS);
    notify();
}

export function stopMissileAlert(): void {
    const wasPlaying = loopTimer !== null;

    if (loopTimer !== null) {
        clearInterval(loopTimer);
        loopTimer = null;
    }

    if (safetyTimer !== null) {
        clearTimeout(safetyTimer);
        safetyTimer = null;
    }

    if (context) {
        for (const master of masters) {
            master.gain.cancelScheduledValues(0);
            master.gain.setValueAtTime(0, context.currentTime);
        }
    }

    masters.clear();

    if (wasPlaying) {
        notify();
    }
}
