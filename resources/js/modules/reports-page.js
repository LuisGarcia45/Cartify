import DataTable from 'datatables.net-dt';
import 'datatables.net-dt/css/dataTables.dataTables.css';

function parseJsonAttribute(value) {
    if (!value) {
        return [];
    }

    try {
        return JSON.parse(value);
    } catch {
        return [];
    }
}

function destroyChart(canvas) {
    if (canvas && canvas._chartInstance) {
        canvas._chartInstance.destroy();
        delete canvas._chartInstance;
    }
}

function initPaidOrdersDataTable(root) {
    const table = document.getElementById('paid-orders-table');
    const ajaxUrl = root.dataset.reportsOrdersUrl;

    if (!table || !ajaxUrl) {
        return;
    }

    if (DataTable.isDataTable(table)) {
        return;
    }

    new DataTable(table, {
        ajax: {
            url: ajaxUrl,
            data(data) {
                data.table_search = data.search?.value ?? '';
            },
        },
        processing: true,
        serverSide: true,
        searchDelay: 350,
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[3, 'desc']],
        layout: {
            topStart: 'pageLength',
            topEnd: 'search',
            bottomStart: 'info',
            bottomEnd: 'paging',
        },
        language: {
            processing: 'Procesando...',
            search: 'Buscar:',
            lengthMenu: 'Mostrar _MENU_ cobros',
            info: 'Mostrando _START_ a _END_ de _TOTAL_ cobros',
            infoEmpty: 'Mostrando 0 a 0 de 0 cobros',
            infoFiltered: '(filtrado de _MAX_ cobros)',
            zeroRecords: 'No se encontraron cobros con esa búsqueda.',
            emptyTable: 'No hay cobros que coincidan con los filtros seleccionados.',
            paginate: {
                first: 'Primero',
                previous: 'Anterior',
                next: 'Siguiente',
                last: 'Último',
            },
        },
        columns: [
            { data: 'order_number', name: 'orders.order_number' },
            { data: 'table_number', name: 'table_number', defaultContent: 'Sin mesa' },
            { data: 'created_at', name: 'orders.created_at' },
            { data: 'paid_at', name: 'orders.paid_at' },
            { data: 'payment_method', name: 'payment_method' },
            { data: 'cashier_name', name: 'cashier_name', defaultContent: 'Sin cajero' },
            { data: 'total', name: 'orders.total' },
        ],
        columnDefs: [
            {
                targets: 6,
                className: 'dt-body-right dt-head-right',
            },
        ],
    });
}

export function initReportsPage() {
    const root = document.querySelector('[data-reports-page]');

    if (!root || typeof window.Chart === 'undefined') {
        return;
    }

    const salesByDay = parseJsonAttribute(root.dataset.salesByDay);
    const salesByHour = parseJsonAttribute(root.dataset.salesByHour);

    initPaidOrdersDataTable(root);

    const salesCanvas = document.getElementById('salesChart');
    if (salesCanvas && salesByDay.length > 0) {
        destroyChart(salesCanvas);
        const salesCtx = salesCanvas.getContext('2d');
        salesCanvas._chartInstance = new window.Chart(salesCtx, {
            type: 'line',
            data: {
                labels: salesByDay.map((item) => item.label),
                datasets: [{
                    label: 'Ventas (S/)',
                    data: salesByDay.map((item) => item.total),
                    borderColor: 'rgb(59, 130, 246)',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    tension: 0.3,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        reverse: false,
                        ticks: {
                            callback(value) {
                                return `S/ ${Number(value).toFixed(2)}`;
                            },
                        },
                    },
                },
            },
        });
    }

    const hourlyCanvas = document.getElementById('hourlyChart');
    if (hourlyCanvas && salesByHour.length > 0) {
        destroyChart(hourlyCanvas);
        const hourlyCtx = hourlyCanvas.getContext('2d');
        hourlyCanvas._chartInstance = new window.Chart(hourlyCtx, {
            type: 'bar',
            data: {
                labels: salesByHour.map((item) => item.label),
                datasets: [{
                    label: 'Órdenes',
                    data: salesByHour.map((item) => item.orders),
                    backgroundColor: 'rgba(59, 130, 246, 0.8)',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        reverse: false,
                        ticks: {
                            stepSize: 1,
                        },
                    },
                },
            },
        });
    }
}
