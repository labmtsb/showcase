let notificationAudio = null;
let notificationAudioUnlocked = false;

// Persiapkan audio.
function prepareNotificationAudio() {
    if (notificationAudio) return;

    notificationAudio = new Audio("/sounds/notification.mp3");
    notificationAudio.preload = "auto";
    notificationAudio.volume = 0.5;
}

// Browser membatasi pemutaran audio otomatis.
// Audio perlu diaktifkan melalui interaksi pengguna terlebih dahulu.
async function unlockNotificationAudio() {
    if (notificationAudioUnlocked) return;

    prepareNotificationAudio();

    try {
        notificationAudio.muted = true;

        await notificationAudio.play();

        notificationAudio.pause();
        notificationAudio.currentTime = 0;
        notificationAudio.muted = false;

        notificationAudioUnlocked = true;
    } catch (error) {
        notificationAudio.muted = false;

        console.warn("Audio notification belum diaktifkan:", error);
    }
}

// Aktifkan audio setelah interaksi pertama pengguna.
window.addEventListener("pointerdown", unlockNotificationAudio, {
    once: true,
});

window.addEventListener("keydown", unlockNotificationAudio, {
    once: true,
});

// Dengarkan event dari Livewire.
document.addEventListener("livewire:init", () => {
    Livewire.on("play-notification-sound", async () => {
        if (!notificationAudioUnlocked) return;

        try {
            notificationAudio.currentTime = 0;

            await notificationAudio.play();
        } catch (error) {
            console.warn("Gagal memutar suara notifikasi:", error);
        }
    });
});
