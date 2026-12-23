const root = document.querySelector('[data-admin-categories]');

if (root) {
    const filterForm = document.querySelector('[data-filter-form]');
    const refreshButton = document.querySelector('[data-refresh]');
    const openFormButton = document.querySelector('[data-open-form]');
    const loading = document.querySelector('[data-loading]');
    const emptyState = document.querySelector('[data-empty]');
    const emptyTitle = document.querySelector('[data-empty-title]');
    const emptyMessage = document.querySelector('[data-empty-message]');
    const listError = document.querySelector('[data-list-error]');
    const categoriesTable = document.querySelector('[data-categories-table]');
    const categoriesBody = document.querySelector('[data-categories-body]');
    const resultSummary = document.querySelector('[data-result-summary]');
    const pagination = document.querySelector('[data-pagination]');
    const pageSummary = document.querySelector('[data-page-summary]');
    const previousPageButton = document.querySelector('[data-page-previous]');
    const nextPageButton = document.querySelector('[data-page-next]');
    const notice = document.querySelector('[data-notice]');
    const dialog = document.querySelector('[data-category-dialog]');
    const categoryForm = document.querySelector('[data-category-form]');
    const formTitle = document.querySelector('[data-form-title]');
    const formError = document.querySelector('[data-form-error]');
    const saveButton = document.querySelector('[data-save-category]');
    const saveLabel = document.querySelector('[data-save-label]');
    const activeCheckbox = document.querySelector('[data-active-checkbox]');
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const numberFormat = new Intl.NumberFormat('id-ID');

    let currentPage = 1;
    let lastPage = 1;
    let categoriesById = new Map();
    let filters = { search: '', status: '' };

    function isActive(category) {
        return category.is_active === true
            || category.is_active === 1
            || category.is_active === '1';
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
            const error = new Error(
                validationErrors.length > 0
                    ? validationErrors.join(' ')
                    : payload.message || 'Permintaan kategori belum dapat diproses.'
            );
            error.payload = payload;
            throw error;
        }

        return payload;
    }

    function renderCategory(category) {
        const row = document.createElement('tr');
        const categoryCell = document.createElement('td');
        const countCell = document.createElement('td');
        const statusCell = document.createElement('td');
        const actionsCell = document.createElement('td');
        const categoryInfo = document.createElement('div');
        const name = document.createElement('strong');
        const slug = document.createElement('code');
        const description = document.createElement('span');
        const status = document.createElement('span');
        const actions = document.createElement('div');
        const active = isActive(category);
        const rawProductCount = Number(category.products_count);
        const hasProductCount = Number.isInteger(rawProductCount) && rawProductCount >= 0;
        const canDelete = hasProductCount && rawProductCount === 0;

        categoryInfo.className = 'admin-category-cell';
        name.textContent = String(category.name || 'Kategori tanpa nama');
        slug.textContent = String(category.slug || 'Slug tidak tersedia');
        categoryInfo.append(name, slug);

        if (category.description) {
            description.className = 'admin-category-description';
            description.textContent = String(category.description);
            categoryInfo.append(description);
        }

        categoryCell.append(categoryInfo);
        countCell.textContent = hasProductCount
            ? numberFormat.format(rawProductCount)
            : 'Tidak diketahui';

        status.className = `admin-status ${active ? 'is-active' : 'is-inactive'}`;
        status.textContent = active ? 'Aktif' : 'Nonaktif';
        statusCell.append(status);

        actions.className = 'admin-product-row-actions';

        const editButton = document.createElement('button');
        editButton.type = 'button';
        editButton.className = 'admin-product-action';
        editButton.dataset.categoryAction = 'edit';
        editButton.dataset.categoryId = String(category.id);
        editButton.textContent = 'Edit';
        actions.append(editButton);

        const statusButton = document.createElement('button');
        statusButton.type = 'button';
        statusButton.className = `admin-product-action${active ? ' is-danger' : ''}`;
        statusButton.dataset.categoryAction = active ? 'deactivate' : 'activate';
        statusButton.dataset.categoryId = String(category.id);
        statusButton.textContent = active ? 'Nonaktifkan' : 'Aktifkan';
        actions.append(statusButton);

        const deleteButton = document.createElement('button');
        deleteButton.type = 'button';
        deleteButton.className = 'admin-product-action is-danger';
        deleteButton.dataset.categoryAction = 'delete';
        deleteButton.dataset.categoryId = String(category.id);
        deleteButton.textContent = 'Hapus';
        deleteButton.disabled = !canDelete;
        deleteButton.title = canDelete
            ? 'Hapus kategori yang tidak memiliki produk'
            : hasProductCount
                ? `Tidak dapat dihapus: masih digunakan oleh ${numberFormat.format(rawProductCount)} produk`
                : 'Tidak dapat dihapus karena relasi produk belum dapat diverifikasi';
        actions.append(deleteButton);

        actionsCell.append(actions);

        if (!canDelete) {
            const reason = document.createElement('small');
            reason.className = 'admin-category-delete-reason';
            reason.textContent = hasProductCount
                ? `Masih digunakan oleh ${numberFormat.format(rawProductCount)} produk; nonaktifkan jika perlu.`
                : 'Relasi produk belum terverifikasi; penghapusan dinonaktifkan.';
            actionsCell.append(reason);
        }

        row.append(categoryCell, countCell, statusCell, actionsCell);
        return row;
    }

    function renderPagination(page) {
        currentPage = Number(page.current_page) || 1;
        lastPage = Number(page.last_page) || 1;
        const total = Number(page.total) || 0;
        const perPage = Number(page.per_page) || 10;
        const firstItem = total === 0 ? 0 : (currentPage - 1) * perPage + 1;
        const lastItem = Math.min(currentPage * perPage, total);

        resultSummary.textContent = `Menampilkan ${numberFormat.format(firstItem)}–${numberFormat.format(lastItem)} dari ${numberFormat.format(total)} kategori`;
        pageSummary.textContent = `Halaman ${numberFormat.format(currentPage)} dari ${numberFormat.format(lastPage)}`;
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= lastPage;
        pagination.hidden = lastPage <= 1;
    }

    async function loadCategories(page = currentPage) {
        loading.hidden = false;
        emptyState.hidden = true;
        listError.hidden = true;
        categoriesTable.hidden = true;
        pagination.hidden = true;
        refreshButton.disabled = true;
        resultSummary.textContent = 'Memuat daftar kategori...';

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

            const pageData = payload.categories;

            if (!pageData || !Array.isArray(pageData.data)) {
                throw new Error('Daftar kategori tidak tersedia dalam format yang diharapkan.');
            }

            const apiLastPage = Number(pageData.last_page) || 1;

            if (Number(page) > apiLastPage && Number(pageData.total) > 0) {
                await loadCategories(apiLastPage);
                return;
            }

            categoriesById = new Map();
            categoriesBody.replaceChildren();

            pageData.data.forEach((category) => {
                if (!category || !Number.isInteger(Number(category.id))) {
                    return;
                }

                categoriesById.set(String(category.id), category);
                categoriesBody.append(renderCategory(category));
            });

            loading.hidden = true;
            renderPagination(pageData);

            if (categoriesById.size === 0) {
                emptyTitle.textContent = filters.search || filters.status
                    ? 'Kategori tidak ditemukan'
                    : 'Belum ada kategori';
                emptyMessage.textContent = filters.search || filters.status
                    ? 'Coba ubah kata pencarian atau filter yang digunakan.'
                    : 'Kategori akan muncul di sini setelah tersedia.';
                emptyState.hidden = false;
            } else {
                categoriesTable.hidden = false;
            }
        } catch (error) {
            loading.hidden = true;
            resultSummary.textContent = 'Daftar kategori gagal dimuat.';
            listError.textContent = error instanceof Error
                ? error.message
                : 'Daftar kategori belum dapat dimuat.';
            listError.hidden = false;
        } finally {
            refreshButton.disabled = false;
        }
    }

    function openCategoryForm(category = null) {
        categoryForm.reset();
        formError.hidden = true;
        formError.replaceChildren();
        categoryForm.elements.namedItem('name').value = category?.name || '';
        categoryForm.elements.namedItem('description').value = category?.description || '';
        activeCheckbox.checked = category ? isActive(category) : true;

        const editing = Boolean(category);
        formTitle.textContent = editing ? 'Edit kategori' : 'Tambah kategori';
        saveLabel.textContent = editing ? 'Simpan perubahan' : 'Simpan kategori';
        categoryForm.dataset.categoryId = editing ? String(category.id) : '';

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }

    function closeCategoryForm() {
        if (dialog.open) {
            dialog.close();
        }
    }

    async function submitCategory(event) {
        event.preventDefault();

        if (!categoryForm.reportValidity()) {
            return;
        }

        const categoryId = categoryForm.dataset.categoryId;
        const editing = Boolean(categoryId);
        const name = String(categoryForm.elements.namedItem('name').value).trim();
        const confirmed = window.confirm(
            editing
                ? `Simpan perubahan kategori "${name}"? Slug katalog yang sudah ada akan tetap dipertahankan.`
                : `Tambahkan kategori "${name}"? Slug akan dibuat otomatis.`
        );

        if (!confirmed) {
            return;
        }

        const formData = new FormData(categoryForm);
        formData.set('name', name);
        formData.set('is_active', activeCheckbox.checked ? '1' : '0');

        if (editing) {
            formData.set('_method', 'PUT');
        }

        const endpoint = editing
            ? root.dataset.updateTemplate.replace('__CATEGORY_ID__', encodeURIComponent(categoryId))
            : root.dataset.createEndpoint;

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

            closeCategoryForm();
            setNotice(editing ? 'Kategori berhasil diperbarui.' : 'Kategori berhasil ditambahkan.');
            await loadCategories(editing ? currentPage : 1);
        } catch (error) {
            showFormError(
                error instanceof Error ? error.message : 'Kategori belum dapat disimpan.',
                error?.payload?.errors
            );
        } finally {
            saveButton.disabled = false;
            saveLabel.textContent = editing ? 'Simpan perubahan' : 'Simpan kategori';
        }
    }

    async function changeCategoryStatus(category, active) {
        const action = active ? 'aktifkan' : 'nonaktifkan';
        const productsCount = Number(category.products_count) || 0;
        const relationNote = productsCount > 0
            ? ` ${numberFormat.format(productsCount)} produk yang sudah memakai kategori ini tetap terhubung.`
            : '';

        if (!window.confirm(`Apakah Anda yakin ingin ${action} kategori "${category.name}"?${relationNote}`)) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const formData = new FormData();
        formData.append('_token', csrfToken);

        let endpoint;

        if (active) {
            endpoint = root.dataset.updateTemplate.replace(
                '__CATEGORY_ID__',
                encodeURIComponent(String(category.id))
            );
            formData.set('_method', 'PUT');
            formData.set('is_active', '1');
        } else {
            endpoint = root.dataset.deactivateTemplate.replace(
                '__CATEGORY_ID__',
                encodeURIComponent(String(category.id))
            );
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = await readJsonResponse(response);

            if (!payload) {
                return;
            }

            setNotice(`Kategori berhasil ${active ? 'diaktifkan' : 'dinonaktifkan'}. Relasi produk tetap dipertahankan.`);
            await loadCategories(currentPage);
        } catch (error) {
            setNotice(
                error instanceof Error ? error.message : 'Status kategori belum dapat diubah.',
                true
            );
        }
    }

    async function deleteCategory(category) {
        const productsCount = Number(category.products_count);

        if (!Number.isInteger(productsCount) || productsCount !== 0) {
            setNotice('Kategori tidak dihapus karena relasi produknya belum dipastikan kosong.', true);
            return;
        }

        if (!window.confirm(`Hapus permanen kategori "${category.name}"? Tindakan ini hanya tersedia jika tidak ada produk yang menggunakannya.`)) {
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const formData = new FormData();
        formData.append('_token', csrfToken);
        const endpoint = root.dataset.deleteTemplate.replace(
            '__CATEGORY_ID__',
            encodeURIComponent(String(category.id))
        );

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = await readJsonResponse(response);

            if (!payload) {
                return;
            }

            setNotice('Kategori yang tidak memiliki produk terkait berhasil dihapus.');
            await loadCategories(currentPage);
        } catch (error) {
            setNotice(
                error instanceof Error ? error.message : 'Kategori belum dapat dihapus.',
                true
            );
        }
    }

    filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        const formData = new FormData(filterForm);
        filters = {
            search: String(formData.get('search') || '').trim(),
            status: String(formData.get('status') || ''),
        };
        loadCategories(1);
    });

    filterForm.addEventListener('reset', () => {
        window.setTimeout(() => {
            filters = { search: '', status: '' };
            loadCategories(1);
        }, 0);
    });

    refreshButton.addEventListener('click', () => loadCategories(currentPage));
    openFormButton.addEventListener('click', () => openCategoryForm());
    categoryForm.addEventListener('submit', submitCategory);

    document.querySelectorAll('[data-close-form]').forEach((button) => {
        button.addEventListener('click', closeCategoryForm);
    });

    categoriesBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-category-action]');

        if (!button) {
            return;
        }

        const category = categoriesById.get(button.dataset.categoryId);

        if (!category) {
            return;
        }

        switch (button.dataset.categoryAction) {
            case 'edit':
                openCategoryForm(category);
                break;
            case 'deactivate':
                changeCategoryStatus(category, false);
                break;
            case 'activate':
                changeCategoryStatus(category, true);
                break;
            case 'delete':
                deleteCategory(category);
                break;
            default:
                break;
        }
    });

    previousPageButton.addEventListener('click', () => {
        if (currentPage > 1) {
            loadCategories(currentPage - 1);
        }
    });

    nextPageButton.addEventListener('click', () => {
        if (currentPage < lastPage) {
            loadCategories(currentPage + 1);
        }
    });

    menuToggle.addEventListener('click', () => {
        const isOpen = root.classList.toggle('admin-menu-open');
        menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    loadCategories(1);
}
