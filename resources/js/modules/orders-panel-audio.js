function getOrdersAudioElements() {
    return {
        panel: document.querySelector('[data-orders-panel-audio]'),
        badge: document.getElementById('notification-badge'),
        toggleButton: document.getElementById('toggle-sound-btn'),
        status: document.getElementById('sound-status'),
    };
}

function updateSoundUI() {
    const { toggleButton, status } = getOrdersAudioElements();

    if (toggleButton) {
        if (window.soundEnabled) {
            toggleButton.textContent = '🔔 Activado';
            toggleButton.classList.remove('bg-red-100', 'text-red-700');
            toggleButton.classList.add('bg-blue-100', 'text-blue-700');
        } else {
            toggleButton.textContent = '🔕 Silenciado';
            toggleButton.classList.remove('bg-blue-100', 'text-blue-700');
            toggleButton.classList.add('bg-red-100', 'text-red-700');
        }
    }

    if (status) {
        if (window.soundEnabled) {
            status.textContent = 'activado';
            status.classList.remove('text-red-600');
            status.classList.add('text-green-600');
        } else {
            status.textContent = 'silenciado';
            status.classList.remove('text-green-600');
            status.classList.add('text-red-600');
        }
    }
}

function initAudio() {
    if (!window.audioContext) {
        try {
            window.audioContext = new (window.AudioContext || window.webkitAudioContext)();
        } catch (error) {
            console.error('Error al crear AudioContext:', error);
            return false;
        }
    }

    if (window.audioContext.state === 'suspended') {
        window.audioContext.resume().then(() => {
            window.audioInitialized = true;
        }).catch((error) => {
            console.error('Error al reanudar AudioContext:', error);
        });
    } else {
        window.audioInitialized = true;
    }

    return true;
}

function showNotificationBadge() {
    const { badge } = getOrdersAudioElements();

    if (!badge) {
        return;
    }

    badge.classList.remove('hidden');
    setTimeout(() => badge.classList.add('hidden'), 3000);
}

function playBeep() {
    const nowMs = Date.now();
    if (nowMs - window.lastNotificationTime < 2000) {
        return;
    }

    window.lastNotificationTime = nowMs;

    try {
        const oscillator = window.audioContext.createOscillator();
        const gainNode = window.audioContext.createGain();

        oscillator.connect(gainNode);
        gainNode.connect(window.audioContext.destination);
        oscillator.frequency.value = 800;
        oscillator.type = 'sine';

        const now = window.audioContext.currentTime;
        gainNode.gain.setValueAtTime(0, now);
        gainNode.gain.linearRampToValueAtTime(0.3, now + 0.01);
        gainNode.gain.exponentialRampToValueAtTime(0.01, now + 0.4);

        oscillator.start(now);
        oscillator.stop(now + 0.4);

        setTimeout(() => {
            const osc2 = window.audioContext.createOscillator();
            const gain2 = window.audioContext.createGain();
            osc2.connect(gain2);
            gain2.connect(window.audioContext.destination);
            osc2.frequency.value = 1000;
            osc2.type = 'sine';
            const now2 = window.audioContext.currentTime;
            gain2.gain.setValueAtTime(0, now2);
            gain2.gain.linearRampToValueAtTime(0.2, now2 + 0.01);
            gain2.gain.exponentialRampToValueAtTime(0.01, now2 + 0.2);
            osc2.start(now2);
            osc2.stop(now2 + 0.2);
        }, 150);

        showNotificationBadge();
    } catch (error) {
        console.error('Error al reproducir sonido:', error);
    }
}

function playNotificationSound() {
    if (!window.soundEnabled) {
        return;
    }

    if (!window.audioInitialized) {
        return;
    }

    if (window.audioContext && window.audioContext.state === 'suspended') {
        window.audioContext.resume().then(() => playBeep()).catch((error) => {
            console.error('Error al reanudar AudioContext:', error);
        });
        return;
    }

    playBeep();
}

function bindOrdersPanelLivewireNotifications() {
    if (!window.Livewire || window.ordersPanelLivewireNotifyBound) {
        return;
    }

    window.ordersPanelLivewireNotifyBound = true;
    window.Livewire.on('new-order-received', () => {
        playNotificationSound();
    });
}

function bindOrdersPanelLivewireHooks() {
    if (!window.Livewire || typeof window.Livewire.hook !== 'function' || window.ordersPanelHookBound) {
        return;
    }

    window.ordersPanelHookBound = true;
    window.Livewire.hook('message.processed', () => {
        window.soundEnabled = localStorage.getItem('orders_sound_enabled') !== 'false';
        updateSoundUI();
    });
}

export function initOrdersPanelAudio() {
    const { panel } = getOrdersAudioElements();

    if (!panel) {
        window.ordersPanelAudioPanel = null;
        return;
    }

    window.soundEnabled = localStorage.getItem('orders_sound_enabled') !== 'false';
    window.audioContext = window.audioContext || null;
    window.lastNotificationTime = window.lastNotificationTime || 0;
    window.audioInitialized = window.audioInitialized || false;

    function toggleSound() {
        window.soundEnabled = !window.soundEnabled;
        localStorage.setItem('orders_sound_enabled', window.soundEnabled);
        updateSoundUI();

        if (window.soundEnabled) {
            if (!window.audioInitialized) {
                initAudio();
            }
            playNotificationSound();
        }
    }

    function testNotification() {
        if (!window.audioInitialized) {
            initAudio();
        }
        playNotificationSound();
    }

    window.initAudio = initAudio;

    bindOrdersPanelLivewireNotifications();
    bindOrdersPanelLivewireHooks();

    if (!window.ordersPanelLivewireInitializedListenerBound) {
        window.ordersPanelLivewireInitializedListenerBound = true;
        document.addEventListener('livewire:initialized', () => {
            bindOrdersPanelLivewireNotifications();
            bindOrdersPanelLivewireHooks();
        });
    }

    if (!window.ordersPanelEventsRegistered) {
        window.ordersPanelEventsRegistered = true;
        const initOnInteraction = () => {
            if (!window.audioInitialized) {
                initAudio();
            }
        };

        ['click', 'touchstart', 'keydown'].forEach((eventName) => {
            document.addEventListener(eventName, initOnInteraction, { once: true });
        });
    }

    if (window.ordersPanelAudioPanel === panel) {
        updateSoundUI();
        return;
    }

    window.ordersPanelAudioPanel = panel;

    panel.addEventListener('click', (event) => {
        const target = event.target.closest('[data-audio-action]');

        if (!target) {
            return;
        }

        if (target.dataset.audioAction === 'toggle') {
            toggleSound();
        }

        if (target.dataset.audioAction === 'test') {
            testNotification();
        }
    });

    updateSoundUI();
}
