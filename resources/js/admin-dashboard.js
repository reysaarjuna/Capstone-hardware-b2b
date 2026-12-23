const root = document.querySelector('[data-admin-dashboard]');

if (root) {
    const refreshButton = document.querySelector('[data-refresh]');
    const refreshLabel = document.querySelector('[data-refresh-label]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const dashboardError = document.querySelector('[data-dashboard-error]');
    const salesPanel = document.querySelector('[data-sales-panel]');
    const salesLoading = document.querySelector('[data-sales-loading]');
    const salesEmpty = document.querySelector('[data-sales-empty]');
    const salesError = document.querySelector('[data-sales-error]');
    const salesChart = document.querySelector('[data-sales-chart]');
    const ordersPanel = document.querySelector('[data-orders-panel]');
    const ordersLoading = document.querySelector('[data-orders-loading]');
    const ordersEmpty = document.querySelector('[data-orders-empty]');
    const ordersError = document.querySelector('[data-orders-error]');
    const ordersTable = document.querySelector('[data-orders-table]');
    const ordersBody = document.querySelector('[data-orders-body]');

    const numberFormat = new Intl.NumberFormat('id-ID');
    const currencyFormat = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    });

    const statusLabels = {
        pending: 'Menunggu',
        processing: 'Diproses',
        shipped: 'Dikirim',
        delivered: 'Selesai',
        cancelled: 'Dibatalkan',
    };

    function setStat(key, value, formatter = numberFormat) {
        const element = document.querySelector(`[data-stat="${key}"]`);
        if (element) {
            element.textContent = formatter.format(Number(value));
        }
    }

    function showSalesError(message) {
        salesLoading.hidden = true;
        salesEmpty.hidden = true;
        salesChart.hidden = true;
        salesError.textContent = message;
        salesError.hidden = false;
        salesPanel.setAttribute('aria-busy', 'false');

        ordersLoading.hidden = true;
        ordersEmpty.hidden = true;
        ordersTable.hidden = true;
        ordersError.textContent = message;
        ordersError.hidden = false;
        ordersPanel.setAttribute('aria-busy', 'false');
    }

    function formatDate(value, options) {
        const date = new Date(value);
        return Number.isNaN(date.getTime())
            ? value
            : date.toLocaleDateString('id-ID', options);
    }

    function renderSales(sales, errorMessage) {
        if (!sales || errorMessage) {
            showSalesError(errorMessage || 'Aktivitas penjualan belum tersedia.');
            return;
        }

        salesLoading.hidden = true;
        salesError.hidden = true;
        salesPanel.setAttribute('aria-busy', 'false');
        ordersLoading.hidden = true;
        ordersError.hidden = true;
        ordersPanel.setAttribute('aria-busy', 'false');

        if (!sales.has_sales) {
            salesEmpty.hidden = false;
        } else {
            salesEmpty.hidden = true;
            salesChart.replaceChildren();

            const maxRevenue = Math.max(...sales.daily_sales.map((sale) => Number(sale.total_revenue)), 0);

            sales.daily_sales.forEach((sale) => {
                const column = document.createElement('div');
                column.className = 'admin-chart-column';

                const track = document.createElement('div');
                track.className = 'admin-chart-bar-track';

                const bar = document.createElement('div');
                bar.className = 'admin-chart-bar';
                const revenue = Number(sale.total_revenue);
                const height = maxRevenue > 0 && revenue > 0
                    ? Math.max(4, (revenue / maxRevenue) * 100)
                    : 0;
                bar.style.height = `${height}%`;
                bar.setAttribute(
                    'aria-label',
                    `${formatDate(`${sale.date}T00:00:00`, { day: 'numeric', month: 'short' })}: ${currencyFormat.format(revenue)}`
                );
                track.append(bar);

                const label = document.createElement('span');
                label.className = 'admin-chart-label';
                label.textContent = formatDate(`${sale.date}T00:00:00`, { day: 'numeric', month: 'short' });

                column.append(track, label);
                salesChart.append(column);
            });

            salesChart.hidden = false;
        }

        ordersBody.replaceChildren();

        if (sales.orders.length === 0) {
            ordersEmpty.hidden = false;
            ordersTable.hidden = true;
            return;
        }

        ordersEmpty.hidden = true;

        sales.orders.forEach((order) => {
            const row = document.createElement('tr');
            const numberCell = document.createElement('td');
            const dateCell = document.createElement('td');
            const statusCell = document.createElement('td');
            const amountCell = document.createElement('td');
            const statusBadge = document.createElement('span');

            numberCell.className = 'admin-order-number';
            numberCell.textContent = order.order_number;
            dateCell.textContent = formatDate(order.ordered_at, {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
            });

            const hasStatusLabel = Object.prototype.hasOwnProperty.call(statusLabels, order.status);
            statusBadge.className = `admin-status is-${hasStatusLabel ? order.status : 'unknown'}`;
            statusBadge.textContent = hasStatusLabel ? statusLabels[order.status] : order.status;
            statusCell.append(statusBadge);

            amountCell.className = 'numeric-cell';
            amountCell.textContent = currencyFormat.format(Number(order.total_amount));

            row.append(numberCell, dateCell, statusCell, amountCell);
            ordersBody.append(row);
        });

        ordersTable.hidden = false;
    }

    function showDashboardError(message) {
        dashboardError.textContent = message;
        dashboardError.hidden = false;

        document.querySelectorAll('[data-stat]').forEach((element) => {
            element.textContent = '-';
        });

        showSalesError(message);
    }

    async function loadDashboard() {
        refreshButton.disabled = true;
        refreshLabel.textContent = 'Memuat...';
        dashboardError.hidden = true;
        salesLoading.hidden = false;
        salesEmpty.hidden = true;
        salesError.hidden = true;
        salesChart.hidden = true;
        salesPanel.setAttribute('aria-busy', 'true');
        ordersLoading.hidden = false;
        ordersEmpty.hidden = true;
        ordersError.hidden = true;
        ordersTable.hidden = true;
        ordersPanel.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(root.dataset.endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const contentType = response.headers.get('content-type') || '';

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!contentType.includes('application/json')) {
                throw new Error('Respons dashboard tidak dapat dibaca. Silakan coba kembali.');
            }

            const payload = await response.json();

            if (response.status === 401 && payload.redirect) {
                window.location.assign(payload.redirect);
                return;
            }

            if (!response.ok) {
                throw new Error(payload.message || 'Dashboard belum dapat dimuat.');
            }

            if (!payload.stats || !payload.stats.orders || !payload.stats.payments) {
                throw new Error('Data statistik tidak tersedia dalam format yang diharapkan.');
            }

            setStat('orders.total', payload.stats.orders.total);
            setStat('orders.pending', payload.stats.orders.pending);
            setStat('payments.paid', payload.stats.payments.paid);
            setStat('revenue', payload.stats.revenue, currencyFormat);
            renderSales(payload.sales, payload.sales_error);
        } catch (error) {
            showDashboardError(error instanceof Error ? error.message : 'Dashboard belum dapat dimuat.');
        } finally {
            refreshButton.disabled = false;
            refreshLabel.textContent = 'Perbarui data';
        }
    }

    menuToggle.addEventListener('click', () => {
        const isOpen = root.classList.toggle('admin-menu-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    document.querySelectorAll('.admin-nav-link[href^="#"]').forEach((link) => {
        link.addEventListener('click', () => {
            root.classList.remove('admin-menu-open');
            menuToggle.setAttribute('aria-expanded', 'false');
        });
    });

    refreshButton.addEventListener('click', loadDashboard);
    loadDashboard();
}
