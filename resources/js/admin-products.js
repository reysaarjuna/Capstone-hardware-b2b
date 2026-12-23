const root = document.querySelector('[data-admin-products]');

if (root) {
    const filterForm = document.querySelector('[data-filter-form]');
    const categoryFilter = document.querySelector('[data-category-filter]');
    const refreshButton = document.querySelector('[data-refresh]');
    const openFormButton = document.querySelector('[data-open-form]');
    const loading = document.querySelector('[data-loading]');
    const emptyState = document.querySelector('[data-empty]');
    const emptyTitle = document.querySelector('[data-empty-title]');
    const emptyMessage = document.querySelector('[data-empty-message]');
    const listError = document.querySelector('[data-list-error]');
    const productsTable = document.querySelector('[data-products-table]');
    const productsBody = document.querySelector('[data-products-body]');
    const resultSummary = document.querySelector('[data-result-summary]');
    const pagination = document.querySelector('[data-pagination]');
    const pageSummary = document.querySelector('[data-page-summary]');
    const previousPageButton = document.querySelector('[data-page-previous]');
    const nextPageButton = document.querySelector('[data-page-next]');
    const categoryWarning = document.querySelector('[data-category-warning]');
    const notice = document.querySelector('[data-notice]');
    const dialog = document.querySelector('[data-product-dialog]');
    const productForm = document.querySelector('[data-product-form]');
    const formTitle = document.querySelector('[data-form-title]');
    const formError = document.querySelector('[data-form-error]');
    const saveButton = document.querySelector('[data-save-product]');
    const saveLabel = document.querySelector('[data-save-label]');
    const activeCheckbox = document.querySelector('[data-active-checkbox]');
    const formCategory = document.querySelector('[data-form-category]');
    const imageInput = productForm.elements.namedItem('image');
    const imagePreview = document.querySelector('[data-image-preview]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const numberFormat = new Intl.NumberFormat('id-ID');
    const currencyFormat = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 2,
    });

    let currentPage = 1;
    let lastPage = 1;
    let productsById = new Map();
    let categories = [];
    let objectUrl = null;
    let filters = { search: '', category_id: '', status: '' };

    function imageUrl(path) {
        if (typeof path !== 'string' || path === '') {
            return null;
        }

        const segments = path.split('/');

        if (segments.some((segment) => segment === '' || segment === '.' || segment === '..')) {
            return null;
        }

        return `${root.dataset.imageBase}/${segments.map(encodeURIComponent).join('/')}`;
    }

    function setNotice(message, isError = false) {
        notice.textContent = message;
        notice.classList.toggle('is-error', isError);
        notice.hidden = false;
    }

    function showFormError(message, errors = null) {
        formError.replaceChildren();

        const summary = document.createElement('p');
        summary.textContent = message;
        formError.append(summary);

        if (errors && typeof errors === 'object') {
            const messages = Object.values(errors)
                .flat()
                .filter((value) => typeof value === 'string');

            if (messages.length > 0) {
                const list = document.createElement('ul');
                messages.forEach((value) => {
                    const item = document.createElement('li');
                    item.textContent = value;
                    list.append(item);
                });
                formError.append(list);
            }
        }

        formError.hidden = false;
    }

    function setCategoryOptions(select, selectedValue = '') {
        const placeholder = select === categoryFilter ? 'Semua kategori' : 'Pilih kategori';
        select.replaceChildren(new Option(placeholder, ''));

        categories.forEach((category) => {
            select.add(new Option(category.name, String(category.id)));
        });

        if (
            selectedValue
            && !categories.some((category) => String(category.id) === String(selectedValue))
        ) {
            select.add(new Option('Kategori produk saat ini', String(selectedValue)));
        }

        select.value = selectedValue ? String(selectedValue) : '';
    }

    function setCategoryState(message = '') {
        if (message) {
            categoryWarning.textContent = message;
            categoryWarning.hidden = false;
            openFormButton.disabled = categories.length === 0;
            return;
        }

        if (categories.length === 0) {
            categoryWarning.textContent = 'Belum ada kategori aktif yang tersedia untuk produk baru.';
            categoryWarning.hidden = false;
            openFormButton.disabled = true;
            return;
        }

        categoryWarning.hidden = true;
        openFormButton.disabled = false;
    }

    function formatPrice(value) {
        const amount = Number(value);
        return Number.isFinite(amount) ? currencyFormat.format(amount) : '—';
    }

    function renderProduct(product) {
        const row = document.createElement('tr');
        const productCell = document.createElement('td');
        const categoryCell = document.createElement('td');
        const priceCell = document.createElement('td');
        const stockCell = document.createElement('td');
        const statusCell = document.createElement('td');
        const actionsCell = document.createElement('td');
        const productInfo = document.createElement('div');
        const productCopy = document.createElement('span');
        const name = document.createElement('strong');
        const sku = document.createElement('small');
        const status = document.createElement('span');
        const actions = document.createElement('div');

        productInfo.className = 'admin-product-cell';
        productCopy.className = 'admin-product-cell-copy';
        name.textContent = String(product.name || 'Produk tanpa nama');
        sku.textContent = `SKU: ${String(product.sku || '—')}`;
        productCopy.append(name, sku);

        const src = imageUrl(product.image);

        if (src) {
            const image = document.createElement('img');
            image.className = 'admin-product-thumb';
            image.src = src;
            image.alt = '';
            image.loading = 'lazy';
            image.addEventListener('error', () => {
                const placeholder = document.createElement('span');
                placeholder.className = 'admin-product-thumb-placeholder';
                placeholder.setAttribute('aria-hidden', 'true');
                placeholder.textContent = '—';
                image.replaceWith(placeholder);
            }, { once: true });
            productInfo.append(image);
        } else {
            const placeholder = document.createElement('span');
            placeholder.className = 'admin-product-thumb-placeholder';
            placeholder.setAttribute('aria-hidden', 'true');
            placeholder.textContent = '—';
            productInfo.append(placeholder);
        }

        productInfo.append(productCopy);
        productCell.append(productInfo);
        categoryCell.textContent = product.category?.name || '—';
        priceCell.className = 'numeric-cell';
        priceCell.textContent = formatPrice(product.price);
        stockCell.className = 'numeric-cell';
        stockCell.textContent = numberFormat.format(Number(product.stock) || 0);

        const isActive = product.is_active === true || product.is_active === 1 || product.is_active === '1';
        status.className = `admin-status ${isActive ? 'is-active' : 'is-inactive'}`;
        status.textContent = isActive ? 'Aktif' : 'Nonaktif';
        statusCell.append(status);

        actions.className = 'admin-product-row-actions';
        const editButton = document.createElement('button');
        editButton.type = 'button';
        editButton.className = 'admin-product-action';
        editButton.dataset.productAction = 'edit';
        editButton.dataset.productId = String(product.id);
        editButton.textContent = 'Edit';
        actions.append(editButton);

        if (isActive) {
            const deactivateButton = document.createElement('button');
            deactivateButton.type = 'button';
            deactivateButton.className = 'admin-product-action is-danger';
            deactivateButton.dataset.productAction = 'deactivate';
            deactivateButton.dataset.productId = String(product.id);
            deactivateButton.textContent = 'Nonaktifkan';
            actions.append(deactivateButton);
        }

        actionsCell.append(actions);
        row.append(productCell, categoryCell, priceCell, stockCell, statusCell, actionsCell);

        return row;
    }

    function renderPagination(page) {
        currentPage = Number(page.current_page) || 1;
        lastPage = Number(page.last_page) || 1;
        const total = Number(page.total) || 0;
        const perPage = Number(page.per_page) || 10;
        const firstItem = total === 0 ? 0 : (currentPage - 1) * perPage + 1;
        const lastItem = Math.min(currentPage * perPage, total);

        resultSummary.textContent = `Menampilkan ${numberFormat.format(firstItem)}–${numberFormat.format(lastItem)} dari ${numberFormat.format(total)} produk`;
        pageSummary.textContent = `Halaman ${numberFormat.format(currentPage)} dari ${numberFormat.format(lastPage)}`;
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= lastPage;
        pagination.hidden = lastPage <= 1;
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
            const validationErrors = payload.errors && typeof payload.errors === 'object'
                ? Object.values(payload.errors).flat().filter((value) => typeof value === 'string')
                : [];
            const message = validationErrors.length > 0
                ? validationErrors.join(' ')
                : payload.message || 'Permintaan belum dapat diproses.';
            const error = new Error(message);
            error.payload = payload;
            throw error;
        }

        return payload;
    }

    async function loadProducts(page = currentPage) {
        loading.hidden = false;
        emptyState.hidden = true;
        listError.hidden = true;
        productsTable.hidden = true;
        pagination.hidden = true;
        refreshButton.disabled = true;
        resultSummary.textContent = 'Memuat daftar produk...';

        const params = new URLSearchParams();
        Object.entries(filters).forEach(([key, value]) => {
            if (value) {
                params.set(key, value);
            }
        });
        params.set('page', String(page));

        try {
            const response = await fetch(`${root.dataset.endpoint}?${params.toString()}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = await readJsonResponse(response);

            if (!payload) {
                return;
            }

            const pageData = payload.products;

            if (!pageData || !Array.isArray(pageData.data)) {
                throw new Error('Daftar produk tidak tersedia dalam format yang diharapkan.');
            }

            categories = Array.isArray(payload.categories)
                ? payload.categories.filter((category) =>
                    category
                    && Number.isInteger(Number(category.id))
                    && typeof category.name === 'string'
                )
                : [];

            setCategoryOptions(categoryFilter, filters.category_id);
            setCategoryOptions(formCategory);
            setCategoryState(payload.categories_error || '');

            productsById = new Map();
            productsBody.replaceChildren();

            pageData.data.forEach((product) => {
                if (!product || !Number.isInteger(Number(product.id))) {
                    return;
                }

                productsById.set(String(product.id), product);
                productsBody.append(renderProduct(product));
            });

            loading.hidden = true;
            renderPagination(pageData);

            if (productsById.size === 0) {
                emptyTitle.textContent = filters.search || filters.category_id || filters.status
                    ? 'Produk tidak ditemukan'
                    : 'Belum ada produk';
                emptyMessage.textContent = filters.search || filters.category_id || filters.status
                    ? 'Coba ubah kata pencarian atau filter yang digunakan.'
                    : 'Produk akan muncul di sini setelah tersedia.';
                emptyState.hidden = false;
            } else {
                productsTable.hidden = false;
            }
        } catch (error) {
            loading.hidden = true;
            resultSummary.textContent = 'Daftar produk gagal dimuat.';
            listError.textContent = error instanceof Error
                ? error.message
                : 'Daftar produk belum dapat dimuat.';
            listError.hidden = false;
        } finally {
            refreshButton.disabled = false;
        }
    }

    function addCurrentCategory(product) {
        const currentCategory = product?.category;

        if (
            currentCategory
            && currentCategory.id
            && !categories.some((category) => String(category.id) === String(currentCategory.id))
        ) {
            const option = new Option(
                `${currentCategory.name || 'Kategori'}${currentCategory.is_active ? '' : ' (nonaktif)'}`,
                String(currentCategory.id)
            );
            formCategory.add(option);
        }
    }

    function clearImagePreview() {
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

        imagePreview.removeAttribute('src');
        imagePreview.hidden = true;
    }

    function openProductForm(product = null) {
        productForm.reset();
        formError.hidden = true;
        formError.replaceChildren();
        clearImagePreview();
        setCategoryOptions(formCategory, '');
        addCurrentCategory(product);

        const fields = ['name', 'sku', 'brand', 'description', 'price', 'stock', 'weight', 'warranty'];
        fields.forEach((field) => {
            productForm.elements.namedItem(field).value = product?.[field] ?? '';
        });

        formCategory.value = product?.category_id ? String(product.category_id) : '';
        activeCheckbox.checked = product ? Boolean(
            product.is_active === true || product.is_active === 1 || product.is_active === '1'
        ) : true;

        if (product?.image) {
            const src = imageUrl(product.image);

            if (src) {
                imagePreview.src = src;
                imagePreview.hidden = false;
            }
        }

        const editing = Boolean(product);
        formTitle.textContent = editing ? 'Edit produk' : 'Tambah produk';
        saveLabel.textContent = editing ? 'Simpan perubahan' : 'Simpan produk';
        productForm.dataset.productId = editing ? String(product.id) : '';

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }

    function closeProductForm() {
        if (dialog.open) {
            dialog.close();
        }
        clearImagePreview();
    }

    async function saveProduct(event) {
        event.preventDefault();

        if (!productForm.reportValidity()) {
            return;
        }

        const productId = productForm.dataset.productId;
        const editing = Boolean(productId);
        const formData = new FormData(productForm);
        formData.delete('image');
        formData.set('is_active', activeCheckbox.checked ? '1' : '0');

        if (imageInput.files.length > 0) {
            formData.set('image', imageInput.files[0]);
        }

        if (editing) {
            formData.set('_method', 'PUT');
        }

        const endpoint = editing
            ? root.dataset.updateTemplate.replace('__PRODUCT_ID__', encodeURIComponent(productId))
            : root.dataset.storeEndpoint;

        saveButton.disabled = true;
        saveLabel.textContent = 'Menyimpan...';
        formError.hidden = true;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = await readJsonResponse(response);

            if (!payload) {
                return;
            }

            closeProductForm();
            setNotice(editing ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
            await loadProducts(editing ? currentPage : 1);
        } catch (error) {
            showFormError(
                error instanceof Error ? error.message : 'Produk belum dapat disimpan.',
                error?.payload?.errors
            );
        } finally {
            saveButton.disabled = false;
            saveLabel.textContent = editing ? 'Simpan perubahan' : 'Simpan produk';
        }
    }

    async function deactivateProduct(product) {
        const confirmed = window.confirm(
            `Nonaktifkan produk "${product.name}"? Produk tidak akan dihapus, tetapi tidak dapat dibeli dari katalog.`
        );

        if (!confirmed) {
            return;
        }

        const endpoint = root.dataset.deactivateTemplate.replace(
            '__PRODUCT_ID__',
            encodeURIComponent(String(product.id))
        );
        const formData = new FormData();
        formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = await readJsonResponse(response);

            if (!payload) {
                return;
            }

            setNotice('Produk dinonaktifkan. Data dan riwayat transaksinya tetap dipertahankan.');
            await loadProducts(currentPage);
        } catch (error) {
            setNotice(
                error instanceof Error ? error.message : 'Produk belum dapat dinonaktifkan.',
                true
            );
        }
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const formData = new FormData(filterForm);
        filters = {
            search: String(formData.get('search') || '').trim(),
            category_id: String(formData.get('category_id') || ''),
            status: String(formData.get('status') || ''),
        };
        loadProducts(1);
    });

    filterForm.addEventListener('reset', () => {
        window.setTimeout(() => {
            filters = { search: '', category_id: '', status: '' };
            loadProducts(1);
        }, 0);
    });

    refreshButton.addEventListener('click', () => loadProducts(currentPage));
    openFormButton.addEventListener('click', () => openProductForm());
    productForm.addEventListener('submit', saveProduct);

    document.querySelectorAll('[data-close-form]').forEach((button) => {
        button.addEventListener('click', closeProductForm);
    });

    productsBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-product-action]');

        if (!button) {
            return;
        }

        const product = productsById.get(button.dataset.productId);

        if (!product) {
            return;
        }

        if (button.dataset.productAction === 'edit') {
            openProductForm(product);
        } else if (button.dataset.productAction === 'deactivate') {
            deactivateProduct(product);
        }
    });

    imageInput.addEventListener('change', () => {
        clearImagePreview();

        if (imageInput.files.length > 0) {
            objectUrl = URL.createObjectURL(imageInput.files[0]);
            imagePreview.src = objectUrl;
            imagePreview.hidden = false;
        }
    });

    previousPageButton.addEventListener('click', () => {
        if (currentPage > 1) {
            loadProducts(currentPage - 1);
        }
    });

    nextPageButton.addEventListener('click', () => {
        if (currentPage < lastPage) {
            loadProducts(currentPage + 1);
        }
    });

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

    loadProducts(1);
}
