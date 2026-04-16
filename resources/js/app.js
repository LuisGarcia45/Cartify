import './bootstrap';
import 'iconify-icon';
import Chart from 'chart.js/auto';
import { initToastNotifications } from './modules/toast-notifications';
import { initErrorOverlay } from './modules/error-overlay';
import { initReportsPage } from './modules/reports-page';
import { initMenuIndexPage } from './modules/menu-index-page';
import { initMenuCategoryPage } from './modules/menu-category-page';
import { initPublicMenuPage } from './modules/public-menu-page';
import { initOrdersPanelAudio } from './modules/orders-panel-audio';
import { initOrdersPanelRealtime } from './modules/orders-panel-realtime';
import { initTablesRealtime } from './modules/tables-realtime';
import { initRestaurantEditPage } from './modules/restaurant-edit-page';
import { initDashboardPage } from './modules/dashboard-page';
import { initTablesQrPage } from './modules/tables-qr-page';
import { initWelcomePage } from './modules/welcome-page';

window.Chart = Chart;

function initPageModules() {
	initErrorOverlay();
	initToastNotifications();
	initReportsPage();
	initMenuIndexPage();
	initMenuCategoryPage();
	initPublicMenuPage();
	initOrdersPanelAudio();
	initOrdersPanelRealtime();
	initTablesRealtime();
	initRestaurantEditPage();
	initDashboardPage();
	initTablesQrPage();
	initWelcomePage();
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initPageModules, { once: true });
} else {
	initPageModules();
}

document.addEventListener('livewire:navigated', initPageModules);
