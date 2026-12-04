import './bootstrap';
import 'flowbite';

import "@fortawesome/fontawesome-free/css/all.min.css";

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
