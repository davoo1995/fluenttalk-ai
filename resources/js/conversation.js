/**
 * Flujo de conversación por voz en el navegador. Graba audio con Web Audio API y lo
 * codifica a WAV PCM 16kHz mono en el propio navegador (mismo formato que ya usaba
 * Azure Speech en la app Flutter) porque el hosting compartido no tiene ffmpeg ni Node
 * para convertir audio en el servidor.
 */

function mergeFloat32(chunks, totalLength) {
    const result = new Float32Array(totalLength);
    let offset = 0;
    for (const chunk of chunks) {
        result.set(chunk, offset);
        offset += chunk.length;
    }
    return result;
}

function downsampleTo16k(buffer, inputSampleRate) {
    const outputSampleRate = 16000;
    if (inputSampleRate === outputSampleRate) return buffer;

    const ratio = inputSampleRate / outputSampleRate;
    const newLength = Math.round(buffer.length / ratio);
    const result = new Float32Array(newLength);

    for (let i = 0; i < newLength; i++) {
        const srcIndex = i * ratio;
        const i0 = Math.floor(srcIndex);
        const i1 = Math.min(i0 + 1, buffer.length - 1);
        const frac = srcIndex - i0;
        result[i] = buffer[i0] + (buffer[i1] - buffer[i0]) * frac;
    }

    return result;
}

function encodeWav(samples, sampleRate) {
    const buffer = new ArrayBuffer(44 + samples.length * 2);
    const view = new DataView(buffer);

    const writeString = (offset, str) => {
        for (let i = 0; i < str.length; i++) view.setUint8(offset + i, str.charCodeAt(i));
    };

    writeString(0, 'RIFF');
    view.setUint32(4, 36 + samples.length * 2, true);
    writeString(8, 'WAVE');
    writeString(12, 'fmt ');
    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true); // PCM
    view.setUint16(22, 1, true); // mono
    view.setUint32(24, sampleRate, true);
    view.setUint32(28, sampleRate * 2, true); // byte rate
    view.setUint16(32, 2, true); // block align
    view.setUint16(34, 16, true); // bits per sample
    writeString(36, 'data');
    view.setUint32(40, samples.length * 2, true);

    let offset = 44;
    for (let i = 0; i < samples.length; i++, offset += 2) {
        const s = Math.max(-1, Math.min(1, samples[i]));
        view.setInt16(offset, s < 0 ? s * 0x8000 : s * 0x7fff, true);
    }

    return new Blob([buffer], { type: 'audio/wav' });
}

class WavRecorder {
    async start() {
        this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
        this.input = this.audioContext.createMediaStreamSource(this.stream);
        this.processor = this.audioContext.createScriptProcessor(4096, 1, 1);
        this.chunks = [];
        this.totalLength = 0;

        this.processor.onaudioprocess = (e) => {
            const data = e.inputBuffer.getChannelData(0);
            this.chunks.push(new Float32Array(data));
            this.totalLength += data.length;
        };

        this.input.connect(this.processor);
        this.processor.connect(this.audioContext.destination);
    }

    stop() {
        this.processor.disconnect();
        this.input.disconnect();
        this.stream.getTracks().forEach((t) => t.stop());

        const merged = mergeFloat32(this.chunks, this.totalLength);
        const resampled = downsampleTo16k(merged, this.audioContext.sampleRate);
        const wavBlob = encodeWav(resampled, 16000);

        this.audioContext.close();

        return wavBlob;
    }
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

function showError(message) {
    const el = document.getElementById('chat-error');
    if (!el) return;
    el.textContent = message;
    el.classList.remove('hidden');
}

function clearError() {
    const el = document.getElementById('chat-error');
    if (!el) return;
    el.classList.add('hidden');
}

function pill(text, extraClass) {
    const span = document.createElement('span');
    span.className = `rounded-full px-2 py-0.5 ${extraClass}`;
    span.textContent = text;
    return span;
}

function renderMessage(message, opts) {
    const isInstructor = message.role === 'instructor';

    const wrapper = document.createElement('div');
    wrapper.className = `message-bubble flex ${isInstructor ? 'justify-start' : 'justify-end'}`;
    wrapper.dataset.messageId = message.id;

    const bubble = document.createElement('div');
    bubble.className = `max-w-[80%] rounded-2xl px-4 py-3 text-sm ${isInstructor ? 'bg-slate-200 text-slate-900' : 'bg-indigo-600 text-white'}`;

    const text = document.createElement('p');
    text.className = 'subtitle-text';
    text.textContent = message.text;
    text.style.display = opts.subtitlesOn ? '' : 'none';
    bubble.appendChild(text);

    if (message.translation) {
        const translation = document.createElement('p');
        translation.className = 'translation-text mt-1 text-xs italic opacity-75';
        translation.textContent = message.translation;
        translation.style.display = opts.translationOn ? '' : 'none';
        bubble.appendChild(translation);
    }

    if (message.correction) {
        const box = document.createElement('div');
        const ok = !message.correction.had_error;
        box.className = `mt-2 rounded-lg px-3 py-2 text-xs ${ok ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900'}`;
        if (ok) {
            box.innerHTML = '<p>✅ Correcto, buen trabajo.</p>';
        } else {
            const explanation = message.correction.explanation ? `<p class="mt-1">${message.correction.explanation}</p>` : '';
            box.innerHTML = `<p>❌ ${message.correction.original}</p><p class="font-semibold">✅ ${message.correction.corrected}</p>${explanation}`;
        }
        bubble.appendChild(box);
    }

    if (message.evaluation) {
        const row = document.createElement('div');
        row.className = 'mt-2 flex flex-wrap gap-1 text-xs';
        row.appendChild(pill(`Gramática: ${message.evaluation.grammar}/10`, 'bg-white/60'));
        row.appendChild(pill(`Pronunciación: ${message.evaluation.pronunciation}/10`, 'bg-white/60'));
        row.appendChild(pill(`Fluidez: ${message.evaluation.fluency}/10`, 'bg-white/60'));
        row.appendChild(pill(`Vocabulario: ${message.evaluation.vocabulary}/10`, 'bg-white/60'));
        bubble.appendChild(row);
    }

    if (message.pronunciation_words && message.pronunciation_words.length) {
        const row = document.createElement('div');
        row.className = 'mt-2 flex flex-wrap gap-1 text-xs';
        message.pronunciation_words.forEach((w) => {
            const score = w.user_score || 0;
            const cls = score >= 80 ? 'bg-emerald-100 text-emerald-900' : score >= 60 ? 'bg-amber-100 text-amber-900' : 'bg-red-100 text-red-900';
            const span = pill(w.word || '', `${cls} rounded px-1.5 py-0.5`);
            span.title = `${score}/100`;
            row.appendChild(span);
        });
        bubble.appendChild(row);
    }

    if (message.audio_url) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'play-audio mt-2 text-xs underline opacity-75';
        btn.dataset.audioUrl = message.audio_url;
        btn.textContent = '🔊 Escuchar';
        bubble.appendChild(btn);
    }

    wrapper.appendChild(bubble);
    return wrapper;
}

function upsertMessage(container, message, opts) {
    const existing = container.querySelector(`[data-message-id="${message.id}"]`);
    const rendered = renderMessage(message, opts);
    if (existing) {
        existing.replaceWith(rendered);
    } else {
        container.appendChild(rendered);
    }
}

function playAudio(url) {
    const player = document.getElementById('tts-player');
    if (!player || !url) return;
    player.src = url;
    player.play().catch(() => {});
}

document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('conversation-app');
    if (!app) return;

    const chatMessages = document.getElementById('chat-messages');
    const loadingEl = document.getElementById('chat-loading');
    const recordBtn = document.getElementById('record-btn');

    const state = {
        subtitlesOn: app.dataset.subtitlesOn === '1',
        translationOn: app.dataset.translationOn === '1',
        recording: false,
    };
    const opts = () => ({ subtitlesOn: state.subtitlesOn, translationOn: state.translationOn });

    document.querySelectorAll('[data-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.toggle === 'subtitles' ? 'subtitlesOn' : 'translationOn';
            state[key] = !state[key];
            const selector = btn.dataset.toggle === 'subtitles' ? '.subtitle-text' : '.translation-text';
            document.querySelectorAll(selector).forEach((el) => {
                el.style.display = state[key] ? '' : 'none';
            });
        });
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.play-audio');
        if (btn) playAudio(btn.dataset.audioUrl);
    });

    async function requestFirstTurn() {
        loadingEl.classList.remove('hidden');
        try {
            const res = await fetch(app.dataset.firstTurnUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            });
            const data = await res.json();
            if (!res.ok) {
                showError(data.error || 'No se pudo iniciar la conversación.');
                return;
            }
            upsertMessage(chatMessages, data.instructor_message, opts());
            playAudio(data.instructor_message.audio_url);
        } catch (err) {
            showError('No se pudo conectar con el servidor.');
        } finally {
            loadingEl.classList.add('hidden');
        }
    }

    async function sendTurn(wavBlob) {
        loadingEl.classList.remove('hidden');
        clearError();
        try {
            const formData = new FormData();
            formData.append('audio', wavBlob, 'turn.wav');

            const res = await fetch(app.dataset.turnUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok) {
                showError(data.error || 'No se pudo procesar el audio.');
                return;
            }
            upsertMessage(chatMessages, data.user_message, opts());
            upsertMessage(chatMessages, data.instructor_message, opts());
            playAudio(data.instructor_message.audio_url);
        } catch (err) {
            showError('No se pudo conectar con el servidor.');
        } finally {
            loadingEl.classList.add('hidden');
        }
    }

    let recorder = null;

    async function startRecording() {
        if (state.recording) return;
        try {
            recorder = new WavRecorder();
            await recorder.start();
            state.recording = true;
            recordBtn.classList.add('bg-red-600');
            recordBtn.classList.remove('bg-indigo-600');
        } catch (err) {
            showError('No se pudo acceder al micrófono. Revisa los permisos del navegador.');
        }
    }

    async function stopRecording() {
        if (!state.recording || !recorder) return;
        state.recording = false;
        recordBtn.classList.remove('bg-red-600');
        recordBtn.classList.add('bg-indigo-600');
        const wavBlob = recorder.stop();
        recorder = null;
        await sendTurn(wavBlob);
    }

    recordBtn.addEventListener('mousedown', startRecording);
    recordBtn.addEventListener('touchstart', (e) => { e.preventDefault(); startRecording(); });
    recordBtn.addEventListener('mouseup', stopRecording);
    recordBtn.addEventListener('mouseleave', stopRecording);
    recordBtn.addEventListener('touchend', (e) => { e.preventDefault(); stopRecording(); });

    if (app.dataset.empty === '1') {
        requestFirstTurn();
    }
});
