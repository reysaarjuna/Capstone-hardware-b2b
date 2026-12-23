const root = document.querySelector('[data-admin-orders]');

if (root) {
    const filterForm = document.querySelector('[data-filter-form]');
    const refreshButton = document.querySelector('[data-refresh]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const loading = document.querySelector('[data-loading]');
    const emptyState = document.querySelector('[data-empty]');
    const emptyTitle = document.querySelector('[data-empty-title]');
    const emptyMessage = document.querySelector('[data-empty-message]');
    const listError = document.querySelector('[data-list-error]');
    const ordersTable = document.querySelector('[data-orders-table]');
    const ordersBody = document.querySelector('[data-orders-body]');
    const resultSummary = document.querySelector('[data-result-summary]');
    const pagination = document.querySelector('[data-pagination]');
    const pageSummary = document.querySelector('[data-page-summary]');
    const previousPageButton = document.querySelector('[data-page-previous]');
    const nextPageButton = document.querySelector('[data-page-next]');
    const notice = document.querySelector('[data-notice]');
    const detailDialog = document.querySelector('[data-detail-dialog]');
    const detailLoading = document.querySelector('[data-detail-loading]');
    const detailError = document.querySelector('[data-detail-error]');
    const detailContent = document.querySelector('[data-detail-content]');
    const detailItems = document.querySelector('[data-detail-items]');
    const numberFormat = new Intl.NumberFormat('id-ID');
    const currencyFormat = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 2,
    });
    const dateFormat = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

    const orderStatusLabels = {
        pending: 'Menunggu',
        processing: 'Diproses',
        shipped: 'Dikirim',
        delivered: 'Diterima',
        cancelled: 'Dibatalkan',
    };
    const paymentStatusLabels = {
        unpaid: 'Belum dibayar',
        paid: 'Lunas',
        rejected: 'Ditolak',
    };
    const paymentMethodLabels = {
        bank_transfer: 'Transfer bank',
        e_wallet: 'E-wallet',
        cod: 'Bayar di tempat',
    };

    let currentPage = 1;
    let lastPage = 1;
    let filters = { search: '', status: '', payment_status: '' };
    let listRequestId = 0;
    let detailRequestId = 0;

    function setNotice(message) {
        notice.textContent = message;
        notice.classList.remove('is-error');
        notice.hidden = false;
    }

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
            throw new Error(payload.message || 'Permintaan pesanan belum dapat diproses.');
        }

        return payload;
    }

    function formatDate(value) {
        if (typeof value !== 'string' || value === '') {
            return 'Tanggal tidak tersedia';
        }

        const date = new Date(value);

        return Number.isNaN(date.getTime())
            ? 'Tanggal tidak tersedia'
            : dateFormat.format(date);
    }

    function formatCurrency(value) {
        if (
            (typeof value !== 'number' && typeof value !== 'string')
            || String(value).trim() === ''
            || !Number.isFinite(Number(value))
        ) {
            return 'Tidak tersedia';
        }

        return currencyFormat.format(Number(value));
    }

    function createStatusBadge(type, value) {
        const badge = document.createElement('span');
        const labels = type === 'payment' ? paymentStatusLabels : orderStatusLabels;
        const normalized = typeof value === 'string' ? value : '';
        const label = labels[normalized];

        badge.className = `admin-status${label ? ` is-${normalized}` : ''}`;
        badge.textContent = label || 'Status tidak tersedia';

        return badge;
    }

    function createCell(value, className = '') {
        const cell = document.createElement('td');

        if (className) {
            cell.className = className;
        }

        cell.textContent = value;

        return cell;
    }

    function renderOrder(order) {
        const row = document.createElement('tr');
        const number = document.createElement('strong');
        const numberCell = document.createElement('td');
        const orderStatusCell = document.createElement('td');
        const paymentStatusCell = document.createElement('td');
        const detailCell = document.createElement('td');
        const detailButton = document.createElement('button');

        number.className = 'admin-order-number';
        number.textContent = order.order_number;
        numberCell.append(number);
        orderStatusCell.append(createStatusBadge('order', order.status));
        paymentStatusCell.append(createStatusBadge('payment', order.payment_status));
        detailButton.className = 'admin-product-action';
        detailButton.type = 'button';
        detailButton.dataset.orderNumber = order.order_number;
        detailButton.textContent = 'Lihat detail';
        detailCell.append(detailButton);

        row.append(
            numberCell,
            createCell(formatDate(order.ordered_at || order.created_at)),
            createCell(numberFormat.format(Number(order.items_count) || 0)),
            orderStatusCell,
            paymentStatusCell,
            createCell(formatCurrency(order.total_amount), 'numeric-cell'),
            detailCell,
        );

        return row;
    }

    function renderPagination(pageData) {
        currentPage = Number(pageData.current_page) || 1;
        lastPage = Number(pageData.last_page) || 1;
        const total = Number(pageData.total) || 0;

        pagination.hidden = total === 0;
        pageSummary.textContent = `Halaman ${currentPage} dari ${lastPage} · ${numberFormat.format(total)} pesanan`;
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= lastPage;
    }

    async function loadOrders(page = 1) {
        const requestId = ++listRequestId;
        const params = new URLSearchParams();

        Object.entries(filters).forEach(([key, value]) => {
            if (value) {
                params.set(key, value);
            }
        });
        params.set('page', String(page));

        loading.hidden = false;
        emptyState.hidden = true;
        listError.hidden = true;
        ordersTable.hidden = true;
        pagination.hidden = true;
        notice.hidden = true;
        refreshButton.disabled = true;
        resultSummary.textContent = 'Memuat daftar pesanan...';

        try {
            const response = await fetch(`${root.dataset.endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await readJsonResponse(response);

            if (!payload || requestId !== listRequestId) {
                return;
            }

            const pageData = payload.orders;

            if (!pageData || !Array.isArray(pageData.data)) {
                throw new Error('Daftar pesanan tidak tersedia dalam format yang diharapkan.');
            }

            const apiLastPage = Number(pageData.last_page) || 1;

            if (Number(page) > apiLastPage && Number(pageData.total) > 0) {
                await loadOrders(apiLastPage);
                return;
            }

            ordersBody.replaceChildren();
            pageData.data.forEach((order) => {
                if (order && typeof order.order_number === 'string') {
                    ordersBody.append(renderOrder(order));
                }
            });

            loading.hidden = true;
            resultSummary.textContent = `${numberFormat.format(Number(pageData.total) || 0)} pesanan ditemukan`;
            renderPagination(pageData);

            if (ordersBody.childElementCount === 0) {
                emptyTitle.textContent = filters.search || filters.status || filters.payment_status
                    ? 'Pesanan tidak ditemukan'
                    : 'Belum ada pesanan';
                emptyMessage.textContent = filters.search || filters.status || filters.payment_status
                    ? 'Coba ubah pencarian atau filter yang digunakan.'
                    : 'Pesanan akan muncul di sini setelah tersedia.';
                emptyState.hidden = false;
            } else {
                ordersTable.hidden = false;
            }

            setNotice('Data pesanan berhasil dimuat.');
        } catch (error) {
            if (requestId !== listRequestId) {
                return;
            }

            loading.hidden = true;
            resultSummary.textContent = 'Daftar pesanan gagal dimuat.';
            listError.textContent = error instanceof Error
                ? error.message
                : 'Daftar pesanan belum dapat dimuat.';
            listError.hidden = false;
        } finally {
            if (requestId === listRequestId) {
                refreshButton.disabled = false;
            }
        }
    }

    function setDetailValue(selector, value) {
        const target = detailDialog.querySelector(selector);
        target.textContent = value;
    }

    function renderOrderDetail(order) {
        const method = paymentMethodLabels[order.payment_method] || 'Tidak tersedia';

        setDetailValue('[data-detail-number]', order.order_number);
        setDetailValue('[data-detail-date]', formatDate(order.ordered_at || order.created_at));
        setDetailValue('[data-detail-method]', method);
        setDetailValue('[data-detail-courier]', order.shipping_courier || 'Tidak tersedia');
        setDetailValue('[data-detail-tracking]', order.tracking_number || 'Tidak tersedia');
        setDetailValue('[data-detail-shipped]', formatDate(order.shipped_at));
        setDetailValue('[data-detail-delivered]', formatDate(order.delivered_at));
        setDetailValue('[data-detail-subtotal]', formatCurrency(order.subtotal));
        setDetailValue('[data-detail-shipping]', formatCurrency(order.shipping_cost));
        setDetailValue('[data-detail-total]', formatCurrency(order.total_amount));

        const orderStatus = detailDialog.querySelector('[data-detail-order-status]');
        const paymentStatus = detailDialog.querySelector('[data-detail-payment-status]');
        orderStatus.replaceChildren(createStatusBadge('order', order.status));
        paymentStatus.replaceChildren(createStatusBadge('payment', order.payment_status));
        detailItems.replaceChildren();

        order.items.forEach((item) => {
            const row = document.createElement('tr');
            const product = document.createElement('td');
            const productName = document.createElement('strong');
            const sku = document.createElement('small');

            productName.textContent = typeof item.product_name === 'string'
                ? item.product_name
                : 'Produk tidak tersedia';
            sku.textContent = typeof item.sku === 'string' && item.sku !== ''
                ? `SKU: ${item.sku}`
                : '';
            product.append(productName, sku);
            row.append(
                product,
                createCell(numberFormat.format(Number(item.quantity) || 0), 'numeric-cell'),
                createCell(formatCurrency(item.price), 'numeric-cell'),
                createCell(formatCurrency(item.subtotal), 'numeric-cell'),
            );
            detailItems.append(row);
        });
    }

    async function openOrderDetail(orderNumber) {
        const requestId = ++detailRequestId;
        const endpoint = root.dataset.detailTemplate.replace(
            '__ORDER_NUMBER__',
            encodeURIComponent(orderNumber),
        );

        detailLoading.hidden = false;
        detailError.hidden = true;
        detailContent.hidden = true;
        detailError.textContent = '';

        if (!detailDialog.open) {
            detailDialog.showModal();
        }

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await readJsonResponse(response);

            if (!payload || requestId !== detailRequestId) {
                return;
            }

            if (!payload.order || !Array.isArray(payload.order.items)) {
                throw new Error('Detail pesanan tidak tersedia dalam format yang diharapkan.');
            }

            renderOrderDetail(payload.order);
            detailLoading.hidden = true;
            detailContent.hidden = false;
        } catch (error) {
            if (requestId !== detailRequestId) {
                return;
            }

            detailLoading.hidden = true;
            detailError.textContent = error instanceof Error
                ? error.message
                : 'Detail pesanan belum dapat dimuat.';
            detailError.hidden = false;
        }
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const formData = new FormData(filterForm);
        filters = {
            search: String(formData.get('search') || '').trim(),
            status: String(formData.get('status') || ''),
            payment_status: String(formData.get('payment_status') || ''),
        };
        loadOrders(1);
    });

    filterForm.addEventListener('reset', () => {
        filters = { search: '', status: '', payment_status: '' };
        loadOrders(1);
    });

    ordersBody.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-order-number]');

        if (button && button.dataset.orderNumber) {
            openOrderDetail(button.dataset.orderNumber);
        }
    });

    refreshButton.addEventListener('click', () => loadOrders(currentPage));
    previousPageButton.addEventListener('click', () => loadOrders(currentPage - 1));
    nextPageButton.addEventListener('click', () => loadOrders(currentPage + 1));

    detailDialog.querySelector('[data-close-detail]').addEventListener('click', () => {
        detailDialog.close();
    });

    menuToggle.addEventListener('click', () => {
        const isOpen = root.classList.toggle('admin-menu-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    loadOrders(1);
}
