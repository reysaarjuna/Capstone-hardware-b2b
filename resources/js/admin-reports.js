const root = document.querySelector('[data-admin-reports]');

if (root) {
    const filterForm = document.querySelector('[data-filter-form]');
    const loading = document.querySelector('[data-loading]');
    const reportError = document.querySelector('[data-report-error]');
    const reportContent = document.querySelector('[data-report-content]');
    const refreshButton = document.querySelector('[data-refresh]');
    const notice = document.querySelector('[data-notice]');
    const transactionsValue = document.querySelector('[data-stat-transactions]');
    const revenueValue = document.querySelector('[data-stat-revenue]');
    const averageValue = document.querySelector('[data-stat-average]');
    const periodLabel = document.querySelector('[data-report-period]');
    const chart = document.querySelector('[data-chart]');
    const chartEmpty = document.querySelector('[data-chart-empty]');
    const productsEmpty = document.querySelector('[data-products-empty]');
    const productsTable = document.querySelector('[data-products-table]');
    const productsBody = document.querySelector('[data-products-body]');
    const ordersEmpty = document.querySelector('[data-orders-empty]');
    const ordersTable = document.querySelector('[data-orders-table]');
    const ordersBody = document.querySelector('[data-orders-body]');
    const ordersSummary = document.querySelector('[data-orders-summary]');
    const ordersFootnote = document.querySelector('[data-orders-footnote]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const numberFormat = new Intl.NumberFormat('id-ID');
    const currencyFormat = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 2,
    });
    const shortDateFormat = new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
    });

    let requestId = 0;

    async function readJsonResponse(response) {
        if (response.redirected) {
            window.location.assign(response.url);
            return null;
        }

        const contentType = response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error('Respons server tidak dapat dibaca. Silakan coba kembali.');
        }

        const payload = await response.json();

        if (response.status === 401 && payload.redirect) {
            window.location.assign(payload.redirect);
            return null;
        }

        if (!response.ok) {
            const validationErrors = payload.errors && typeof payload.errors === 'object'
                ? Object.values(payload.errors).flat().filter((message) => typeof message === 'string')
                : [];
            throw new Error(validationErrors.join(' ') || payload.message || 'Laporan belum dapat dimuat.');
        }

        return payload;
    }

    function formatCurrency(value) {
        if (value === null || value === undefined || value === '') {
            return 'Tidak tersedia';
        }

        const amount = Number(value);

        return Number.isFinite(amount)
            ? currencyFormat.format(amount)
            : 'Tidak tersedia';
    }

    function formatDate(value) {
        if (typeof value !== 'string' || value === '') {
            return 'Tanggal tidak tersedia';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? 'Tanggal tidak tersedia'
            : shortDateFormat.format(date);
    }

    function setError(message) {
        reportError.textContent = message;
        reportError.hidden = false;
        reportContent.hidden = true;
    }

    function renderChart(sales) {
        chart.replaceChildren();
        const hasPaidOrders = sales.some((sale) => Number(sale.total_transactions) > 0);

        if (!hasPaidOrders) {
            chartEmpty.hidden = false;
            chart.hidden = true;
            return;
        }

        chartEmpty.hidden = true;
        chart.hidden = false;
        const maximumRevenue = sales.reduce(
            (maximum, sale) => Math.max(maximum, Number(sale.total_revenue) || 0),
            0,
        );

        sales.forEach((sale) => {
            const column = document.createElement('div');
            const amount = document.createElement('span');
            const track = document.createElement('div');
            const bar = document.createElement('span');
            const label = document.createElement('small');
            const transactions = Number(sale.total_transactions) || 0;
            const revenue = Number(sale.total_revenue) || 0;
            const height = maximumRevenue > 0 && revenue > 0
                ? Math.max(5, (revenue / maximumRevenue) * 100)
                : 0;

            column.className = 'admin-report-bar-column';
            amount.className = 'admin-report-bar-value';
            amount.textContent = revenue > 0 ? formatCurrency(revenue) : '—';
            track.className = 'admin-report-bar-track';
            bar.className = 'admin-report-bar';
            bar.style.height = `${height}%`;
            bar.setAttribute('aria-hidden', 'true');
            track.setAttribute(
                'aria-label',
                `${formatDate(sale.date)}: ${transactions} transaksi, ${formatCurrency(revenue)}`,
            );
            track.append(bar);
            label.className = 'admin-report-bar-label';
            label.textContent = formatDate(sale.date);
            column.append(amount, track, label);
            chart.append(column);
        });
    }

    function createCell(value, className = '') {
        const cell = document.createElement('td');

        if (className) {
            cell.className = className;
        }

        cell.textContent = value;

        return cell;
    }

    function renderProducts(products) {
        productsBody.replaceChildren();

        if (products.length === 0) {
            productsEmpty.hidden = false;
            productsTable.hidden = true;
            return;
        }

        productsEmpty.hidden = true;
        productsTable.hidden = false;

        products.forEach((product) => {
            const row = document.createElement('tr');
            const nameCell = document.createElement('td');
            const name = document.createElement('strong');
            const sku = document.createElement('small');

            name.className = 'admin-report-product-name';
            name.textContent = typeof product.name === 'string' ? product.name : 'Produk tidak tersedia';
            sku.textContent = typeof product.sku === 'string' && product.sku !== ''
                ? `SKU: ${product.sku}`
                : '';
            nameCell.append(name, sku);
            row.append(
                nameCell,
                createCell(numberFormat.format(Number(product.quantity_sold) || 0), 'numeric-cell'),
                createCell(formatCurrency(product.item_revenue), 'numeric-cell'),
            );
            productsBody.append(row);
        });
    }

    function renderOrders(report) {
        ordersBody.replaceChildren();
        const orders = report.orders;

        ordersSummary.textContent = `${numberFormat.format(Number(report.orders_total) || 0)} transaksi lunas pada periode terpilih`;

        if (orders.length === 0) {
            ordersEmpty.hidden = false;
            ordersTable.hidden = true;
            ordersFootnote.textContent = '';
            return;
        }

        ordersEmpty.hidden = true;
        ordersTable.hidden = false;

        orders.forEach((order) => {
            const row = document.createElement('tr');
            const number = document.createElement('strong');
            const numberCell = document.createElement('td');
            const status = document.createElement('span');
            const statusCell = document.createElement('td');
            const statusLabels = {
                pending: 'Menunggu',
                processing: 'Diproses',
                shipped: 'Dikirim',
                delivered: 'Diterima',
                cancelled: 'Dibatalkan',
            };
            const statusLabel = Object.prototype.hasOwnProperty.call(statusLabels, order.status)
                ? statusLabels[order.status]
                : null;

            number.className = 'admin-order-number';
            number.textContent = order.order_number;
            numberCell.append(number);
            status.className = `admin-status${statusLabel ? ` is-${order.status}` : ''}`;
            status.textContent = statusLabel || 'Status tidak tersedia';
            statusCell.append(status);
            row.append(
                numberCell,
                createCell(formatDate(order.ordered_at)),
                statusCell,
                createCell(formatCurrency(order.total_amount), 'numeric-cell'),
            );
            ordersBody.append(row);
        });

        ordersFootnote.textContent = report.orders_total > orders.length
            ? `Menampilkan ${numberFormat.format(orders.length)} transaksi terbaru dari ${numberFormat.format(report.orders_total)} transaksi lunas.`
            : `Menampilkan seluruh ${numberFormat.format(report.orders_total)} transaksi lunas pada periode ini.`;
    }

    function renderReport(report) {
        if (
            !report
            || !report.summary
            || !Array.isArray(report.daily_sales)
            || !Array.isArray(report.top_products)
            || !Array.isArray(report.orders)
        ) {
            throw new Error('Data laporan tidak tersedia dalam format yang diharapkan.');
        }

        transactionsValue.textContent = numberFormat.format(Number(report.summary.total_transactions) || 0);
        revenueValue.textContent = formatCurrency(report.summary.total_revenue);
        averageValue.textContent = formatCurrency(report.summary.average_transaction);
        periodLabel.textContent = `${report.period.start_date} — ${report.period.end_date}`;
        renderChart(report.daily_sales);
        renderProducts(report.top_products);
        renderOrders(report);
    }

    async function loadReport() {
        const currentRequestId = ++requestId;
        const formData = new FormData(filterForm);
        const params = new URLSearchParams({
            start_date: String(formData.get('start_date') || ''),
            end_date: String(formData.get('end_date') || ''),
        });

        loading.hidden = false;
        reportError.hidden = true;
        reportContent.hidden = true;
        notice.hidden = true;
        refreshButton.disabled = true;

        try {
            const response = await fetch(`${root.dataset.endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await readJsonResponse(response);

            if (!payload || currentRequestId !== requestId) {
                return;
            }

            renderReport(payload.report);
            loading.hidden = true;
            reportContent.hidden = false;
            notice.textContent = 'Laporan berhasil diperbarui.';
            notice.classList.remove('is-error');
            notice.hidden = false;
        } catch (error) {
            if (currentRequestId !== requestId) {
                return;
            }

            loading.hidden = true;
            setError(error instanceof Error ? error.message : 'Laporan belum dapat dimuat.');
        } finally {
            if (currentRequestId === requestId) {
                refreshButton.disabled = false;
            }
        }
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        loadReport();
    });

    refreshButton.addEventListener('click', loadReport);

    menuToggle.addEventListener('click', () => {
        const isOpen = root.classList.toggle('admin-menu-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    loadReport();
}
