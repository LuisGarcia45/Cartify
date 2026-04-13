import { emitRealtimeDiagnostic, getOrCreateRestaurantEcho } from './orders-panel-realtime';

const LOCAL_TABLES_SUPPRESSION_WINDOW_MS = 5000;
const TABLES_FALLBACK_POLL_MS = 15000;

function stopTablesFallbackPolling() {
    if (window.tablesRealtimePollingTimer) {
        window.clearInterval(window.tablesRealtimePollingTimer);
        window.tablesRealtimePollingTimer = null;
    }

    window.tablesRealtimePollingRestaurantId = null;
}

function startTablesFallbackPolling(restaurantId) {
    const normalizedRestaurantId = String(restaurantId);

    if (
        window.tablesRealtimePollingTimer
        && window.tablesRealtimePollingRestaurantId === normalizedRestaurantId
    ) {
        return;
    }

    stopTablesFallbackPolling();
    window.tablesRealtimePollingRestaurantId = normalizedRestaurantId;
    window.tablesRealtimeFallbackWarned = window.tablesRealtimeFallbackWarned || false;

    if (!window.tablesRealtimeFallbackWarned) {
        emitRealtimeDiagnostic('tables', {
            level: 'warning',
            message: 'Realtime de mesas no disponible; activando polling de respaldo.',
            restaurantId: Number(normalizedRestaurantId),
            mode: 'polling-fallback',
        });
        window.tablesRealtimeFallbackWarned = true;
    }

    window.tablesRealtimePollingTimer = window.setInterval(() => {
        window.dispatchEvent(new CustomEvent('restaurant-tables-updated', {
            detail: {
                restaurant_id: Number(normalizedRestaurantId),
                status: 'poll',
            },
        }));
    }, TABLES_FALLBACK_POLL_MS);
}

function getLocalTableSuppressionStore() {
    if (!Array.isArray(window.restaurantTablesRealtimeSuppressions)) {
        window.restaurantTablesRealtimeSuppressions = [];
    }

    return window.restaurantTablesRealtimeSuppressions;
}

function pruneLocalTableSuppressions() {
    const suppressions = getLocalTableSuppressionStore();
    const now = Date.now();

    window.restaurantTablesRealtimeSuppressions = suppressions.filter((entry) => entry.expiresAt > now);
}

function shouldSuppressLocalTableRealtime(payload) {
    pruneLocalTableSuppressions();

    const tableId = Number(payload?.table_id ?? 0);
    const status = String(payload?.status ?? '');
    const suppressions = getLocalTableSuppressionStore();
    const index = suppressions.findIndex((entry) => entry.tableId === tableId && entry.status === status);

    if (index === -1) {
        return false;
    }

    suppressions.splice(index, 1);

    return true;
}

window.markRestaurantTablesRealtimeSuppression = ({ tableId, status }) => {
    if (!tableId || !status) {
        return;
    }

    pruneLocalTableSuppressions();
    getLocalTableSuppressionStore().push({
        tableId: Number(tableId),
        status: String(status),
        expiresAt: Date.now() + LOCAL_TABLES_SUPPRESSION_WINDOW_MS,
    });
};

export function initTablesRealtime() {
    const panel = document.querySelector('[data-restaurant-tables-realtime]');

    if (!panel) {
        stopTablesFallbackPolling();

        if (window.restaurantTablesRealtimeChannelName && window.Echo) {
            window.Echo.leave(window.restaurantTablesRealtimeChannelName);
        }

        window.restaurantTablesRealtimeChannelName = null;
        return;
    }

    const restaurantId = panel.dataset.restaurantId;

    if (!restaurantId) {
        stopTablesFallbackPolling();
        return;
    }

    const echo = getOrCreateRestaurantEcho();

    if (!echo) {
        startTablesFallbackPolling(restaurantId);
        return;
    }

    stopTablesFallbackPolling();

    const channelName = `restaurants.${restaurantId}.tables`;

    if (window.restaurantTablesRealtimeChannelName === channelName) {
        return;
    }

    if (window.restaurantTablesRealtimeChannelName) {
        echo.leave(window.restaurantTablesRealtimeChannelName);
    }

    window.restaurantTablesRealtimeChannelName = channelName;

    const channel = echo.private(channelName);

    channel.subscribed(() => {
        stopTablesFallbackPolling();
        emitRealtimeDiagnostic('tables', {
            level: 'warning',
            message: 'Canal de mesas suscrito correctamente.',
            restaurantId: Number(restaurantId),
            channelName,
        });
    });

    channel.error((error) => {
        emitRealtimeDiagnostic('tables', {
            level: 'error',
            message: 'No se pudo suscribir al canal realtime de mesas.',
            restaurantId: Number(restaurantId),
            channelName,
            error,
        });
        startTablesFallbackPolling(restaurantId);
    });

    channel.listen('.tables.updated', (payload) => {
        if (shouldSuppressLocalTableRealtime(payload)) {
            return;
        }

        window.dispatchEvent(new CustomEvent('restaurant-tables-updated', {
            detail: payload,
        }));
    });
}