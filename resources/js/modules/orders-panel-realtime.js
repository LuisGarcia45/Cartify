import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const LOCAL_SUPPRESSION_WINDOW_MS = 5000;
const ORDERS_FALLBACK_POLL_MS = 15000;
const REALTIME_DIAGNOSTIC_EVENT = 'restaurant-realtime-diagnostic';

function emitRealtimeDiagnostic(scope, detail) {
    const payload = {
        scope,
        ...detail,
        reportedAt: new Date().toISOString(),
    };

    window.dispatchEvent(new CustomEvent(REALTIME_DIAGNOSTIC_EVENT, {
        detail: payload,
    }));

    if (payload.level === 'error') {
        console.error(`[${scope} realtime] ${payload.message}`, payload);
        return;
    }

    if (payload.level === 'warning') {
        console.warn(`[${scope} realtime] ${payload.message}`, payload);
    }
}

function bindEchoConnectionDiagnostics(echo) {
    const connection = echo?.connector?.pusher?.connection;

    if (!connection?.bind || window.restaurantEchoConnectionDiagnosticsBound) {
        return;
    }

    window.restaurantEchoConnectionDiagnosticsBound = true;

    connection.bind('state_change', ({ previous, current }) => {
        emitRealtimeDiagnostic('echo', {
            level: current === 'failed' ? 'error' : 'warning',
            message: `Estado de conexion cambiado: ${previous ?? 'desconocido'} -> ${current}`,
            previous,
            current,
        });
    });

    connection.bind('error', (error) => {
        emitRealtimeDiagnostic('echo', {
            level: 'error',
            message: 'La conexion realtime reporto un error.',
            error,
        });
    });
}

function stopOrdersFallbackPolling() {
    if (window.ordersRealtimePollingTimer) {
        window.clearInterval(window.ordersRealtimePollingTimer);
        window.ordersRealtimePollingTimer = null;
    }

    window.ordersRealtimePollingRestaurantId = null;
}

function startOrdersFallbackPolling(restaurantId) {
    const normalizedRestaurantId = String(restaurantId);

    if (
        window.ordersRealtimePollingTimer
        && window.ordersRealtimePollingRestaurantId === normalizedRestaurantId
    ) {
        return;
    }

    stopOrdersFallbackPolling();
    window.ordersRealtimePollingRestaurantId = normalizedRestaurantId;
    window.ordersRealtimeFallbackWarned = window.ordersRealtimeFallbackWarned || false;

    if (!window.ordersRealtimeFallbackWarned) {
        emitRealtimeDiagnostic('orders', {
            level: 'warning',
            message: 'Realtime de pedidos no disponible; activando polling de respaldo.',
            restaurantId: Number(normalizedRestaurantId),
            mode: 'polling-fallback',
        });
        window.ordersRealtimeFallbackWarned = true;
    }

    window.ordersRealtimePollingTimer = window.setInterval(() => {
        window.dispatchEvent(new CustomEvent('restaurant-orders-updated', {
            detail: {
                restaurant_id: Number(normalizedRestaurantId),
                action: 'poll',
            },
        }));
    }, ORDERS_FALLBACK_POLL_MS);
}

function getLocalSuppressionStore() {
    if (!Array.isArray(window.restaurantOrdersRealtimeSuppressions)) {
        window.restaurantOrdersRealtimeSuppressions = [];
    }

    return window.restaurantOrdersRealtimeSuppressions;
}

function pruneLocalSuppressions() {
    const suppressions = getLocalSuppressionStore();
    const now = Date.now();

    window.restaurantOrdersRealtimeSuppressions = suppressions.filter((entry) => entry.expiresAt > now);
}

function shouldSuppressLocalRealtime(payload) {
    pruneLocalSuppressions();

    const orderId = Number(payload?.order_id ?? 0);
    const action = String(payload?.action ?? '');
    const suppressions = getLocalSuppressionStore();
    const index = suppressions.findIndex((entry) => entry.orderId === orderId && entry.action === action);

    if (index === -1) {
        return false;
    }

    suppressions.splice(index, 1);

    return true;
}

window.markRestaurantOrdersRealtimeSuppression = ({ orderId, action }) => {
    if (!orderId || !action) {
        return;
    }

    pruneLocalSuppressions();
    getLocalSuppressionStore().push({
        orderId: Number(orderId),
        action: String(action),
        expiresAt: Date.now() + LOCAL_SUPPRESSION_WINDOW_MS,
    });
};

export function getOrCreateRestaurantEcho() {
    if (window.Echo) {
        return window.Echo;
    }

    if (!import.meta.env.VITE_REVERB_APP_KEY) {
        return null;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const configuredScheme = String(import.meta.env.VITE_REVERB_SCHEME ?? '')
        .replaceAll('"', '')
        .trim()
        .toLowerCase();
    const scheme = configuredScheme || (window.location.protocol === 'https:' ? 'https' : 'http');
    const useTls = scheme === 'https';
    const port = Number(import.meta.env.VITE_REVERB_PORT ?? (useTls ? 443 : 80));
    const enabledTransports = useTls ? ['wss'] : ['ws'];

    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: port,
        wssPort: port,
        forceTLS: useTls,
        enabledTransports,
        authEndpoint: '/broadcasting/auth',
        auth: csrfToken ? {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
            },
        } : undefined,
    });

    bindEchoConnectionDiagnostics(window.Echo);

    return window.Echo;
}

function bindOrdersConnectionFallback(echo, restaurantId) {
    const connection = echo?.connector?.pusher?.connection;

    if (!connection?.bind) {
        return;
    }

    const normalizedRestaurantId = String(restaurantId);

    if (window.ordersRealtimeConnectionBoundRestaurantId === normalizedRestaurantId) {
        return;
    }

    window.ordersRealtimeConnectionBoundRestaurantId = normalizedRestaurantId;

    connection.bind('connected', () => {
        stopOrdersFallbackPolling();
    });

    connection.bind('disconnected', () => {
        startOrdersFallbackPolling(normalizedRestaurantId);
    });

    connection.bind('failed', () => {
        startOrdersFallbackPolling(normalizedRestaurantId);
    });
}

export function initOrdersPanelRealtime() {
    const panel = document.querySelector('[data-restaurant-orders-realtime]');

    if (!panel) {
        stopOrdersFallbackPolling();

        if (window.ordersPanelRealtimeChannelName && window.Echo) {
            window.Echo.leave(window.ordersPanelRealtimeChannelName);
        }

        window.ordersPanelRealtimeChannelName = null;
        return;
    }

    const restaurantId = panel.dataset.restaurantId;

    if (!restaurantId) {
        stopOrdersFallbackPolling();
        return;
    }

    const echo = getOrCreateRestaurantEcho();

    if (!echo) {
        startOrdersFallbackPolling(restaurantId);
        return;
    }

    stopOrdersFallbackPolling();
    bindOrdersConnectionFallback(echo, restaurantId);

    const channelName = `restaurants.${restaurantId}.orders`;

    if (window.ordersPanelRealtimeChannelName === channelName) {
        return;
    }

    if (window.ordersPanelRealtimeChannelName) {
        echo.leave(window.ordersPanelRealtimeChannelName);
    }

    window.ordersPanelRealtimeChannelName = channelName;

    const channel = echo.private(channelName);

    channel.subscribed(() => {
        stopOrdersFallbackPolling();
        emitRealtimeDiagnostic('orders', {
            level: 'warning',
            message: 'Canal de pedidos suscrito correctamente.',
            restaurantId: Number(restaurantId),
            channelName,
        });
    });

    channel.error((error) => {
        emitRealtimeDiagnostic('orders', {
            level: 'error',
            message: 'No se pudo suscribir al canal realtime de pedidos.',
            restaurantId: Number(restaurantId),
            channelName,
            error,
        });
        startOrdersFallbackPolling(restaurantId);
    });

    channel.listen('.orders.updated', (payload) => {
        if (shouldSuppressLocalRealtime(payload)) {
            return;
        }

        window.dispatchEvent(new CustomEvent('restaurant-orders-updated', {
            detail: payload,
        }));
    });
}

export { emitRealtimeDiagnostic };