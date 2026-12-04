import './bootstrap';
import 'flowbite';

import "@fortawesome/fontawesome-free/css/all.min.css";

window.announcementRecorder = (wire) => ({
    recorder: null,
    stream: null,
    chunks: [],
    state: 'idle',
    error: '',
    previewUrl: '',
    previewName: '',
    uploaded: false,

    clearPreview() {
        if (this.previewUrl) {
            URL.revokeObjectURL(this.previewUrl);
        }

        this.previewUrl = '';
        this.previewName = '';
        this.uploaded = false;
        this.error = '';
        this.state = 'idle';
    },

    async start() {
        this.error = '';

        if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
            this.error = 'Browser ini tidak mendukung perekaman audio.';
            return;
        }

        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ audio: true });

            const mimeTypes = [
                'audio/webm;codecs=opus',
                'audio/ogg;codecs=opus',
                'audio/mp4',
                'audio/webm',
                'audio/ogg',
            ];
            const mimeType = mimeTypes.find((type) => MediaRecorder.isTypeSupported(type));

            this.recorder = mimeType
                ? new MediaRecorder(this.stream, { mimeType })
                : new MediaRecorder(this.stream);
            this.chunks = [];

            this.recorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    this.chunks.push(event.data);
                }
            };

            this.recorder.onstop = () => {
                const blob = new Blob(this.chunks, {
                    type: this.recorder.mimeType || 'audio/webm',
                });

                this.stopStream();
                this.recorder = null;
                this.chunks = [];

                if (blob.size === 0) {
                    this.state = 'idle';
                    this.error = 'Rekaman kosong. Silakan coba rekam kembali.';
                    return;
                }

                const extension = blob.type.includes('ogg')
                    ? 'ogg'
                    : blob.type.includes('mp4')
                        ? 'm4a'
                        : 'webm';
                const file = new File([blob], `announcement-recording.${extension}`, {
                    type: blob.type,
                });

                if (this.previewUrl) {
                    URL.revokeObjectURL(this.previewUrl);
                }

                this.previewUrl = URL.createObjectURL(blob);
                this.previewName = file.name;
                this.uploaded = false;
                this.state = 'uploading';
                wire.upload(
                    'audio',
                    file,
                    () => {
                        this.state = 'idle';
                        this.uploaded = true;
                    },
                    () => {
                        this.state = 'idle';
                        this.error = 'Rekaman gagal diunggah. Silakan coba lagi.';
                    },
                );
            };

            this.recorder.start();
            this.state = 'recording';
        } catch (error) {
            this.stopStream();
            this.state = 'idle';
            this.error = error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError'
                ? 'Izin mikrofon ditolak. Izinkan akses mikrofon lalu coba lagi.'
                : error.name === 'NotFoundError'
                    ? 'Mikrofon tidak ditemukan.'
                    : 'Mikrofon tidak dapat digunakan. Pastikan situs memakai HTTPS dan coba lagi.';
        }
    },

    stop() {
        if (this.recorder?.state === 'recording') {
            this.recorder.stop();
        }
    },

    destroy() {
        if (this.recorder && this.recorder.state !== 'inactive') {
            this.recorder.ondataavailable = null;
            this.recorder.onstop = null;
            this.recorder.stop();
        }

        this.stopStream();
        if (this.previewUrl) {
            URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = '';
        }
    },

    stopStream() {
        this.stream?.getTracks().forEach((track) => track.stop());
        this.stream = null;
    },
});

const announcementAudio = new Audio();
announcementAudio.preload = 'auto';

window.addEventListener('announcement-audio-play', (event) => {
    const url = event.detail?.url;

    if (!url) {
        return;
    }

    const source = new URL(url, window.location.href).href;

    if (announcementAudio.src === source && !announcementAudio.paused) {
        return;
    }

    announcementAudio.pause();
    announcementAudio.src = source;
    announcementAudio.currentTime = 0;
    announcementAudio.play().catch((error) => {
        if (error.name !== 'NotAllowedError') {
            console.error('Audio pengumuman gagal diputar:', error);
        }
    });
});

window.addEventListener('announcement-audio-stop', () => {
    announcementAudio.pause();
    announcementAudio.removeAttribute('src');
    announcementAudio.load();
});

// Store global untuk theme
Alpine.store('theme', {
  dark: localStorage.getItem('dark') === 'true',
  toggle() {
    this.dark = !this.dark;
    localStorage.setItem('dark', this.dark);
    // sinkron ke <html class="dark">
    document.documentElement.classList.toggle('dark', this.dark);
  },
});

// Pastikan sinkron tiap kali Livewire SPA navigate
document.addEventListener('livewire:navigated', () => {
    window.initFlowbite(); // Init Flowbite SPA navigate

    // 🔑 re-apply dark mode setelah navigasi
    const dark = localStorage.getItem('dark') === 'true';
    document.documentElement.classList.toggle('dark', dark);

    // kalau pakai Alpine store
    if (Alpine.store('theme')) {
        Alpine.store('theme').dark = dark;
    }
});
