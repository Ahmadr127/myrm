const DEFAULT_HINT = 'Ketik sebagian nama pasien, lalu pilih dari daftar.';
const SELECTED_HINT = 'Nama pasien dipilih. Masukkan tanggal lahir untuk mencocokkan identitas pasien.';
const REQUIRED_HINT = 'Silakan pilih nama pasien dari daftar.';

const HINT_CLASSES = ['text-xs', 'leading-5', 'text-[#706f6c]', 'dark:text-[#A1A09A]'];
const HINT_ERROR_CLASSES = ['text-xs', 'leading-5', 'text-red-600', 'dark:text-red-400'];
const ACTIVE_OPTION_CLASSES = ['bg-[#fff2f2]', 'dark:bg-[#2a1210]'];

function initMedicalRecordSearch() {
    const form = document.getElementById('medical-record-search-form');

    if (!form) {
        return;
    }

    const select = form.querySelector('[data-patient-select]');
    const searchInput = select?.querySelector('[data-patient-search]');
    const valueInput = select?.querySelector('[data-patient-value]');
    const clearButton = select?.querySelector('[data-patient-clear]');
    const listbox = select?.querySelector('[data-patient-listbox]');
    const hint = select?.querySelector('[data-patient-hint]');
    const dateInput = form.querySelector('[data-date-birth]');
    const endpoint = form.dataset.patientUrl;

    if (!select || !searchInput || !valueInput || !listbox || !hint || !endpoint) {
        return;
    }

    let results = [];
    let activeIndex = -1;
    let debounceTimer = null;
    let controller = null;

    const setHint = (message, isError = false) => {
        hint.textContent = message;
        hint.classList.remove(...HINT_CLASSES, ...HINT_ERROR_CLASSES);
        hint.classList.add(...(isError ? HINT_ERROR_CLASSES : HINT_CLASSES));
    };

    const updateClearButton = () => {
        if (clearButton) {
            clearButton.hidden = searchInput.value === '';
        }
    };

    const openList = () => {
        listbox.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const closeList = () => {
        listbox.hidden = true;
        searchInput.setAttribute('aria-expanded', 'false');
        searchInput.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    };

    const renderMessage = (message) => {
        const item = document.createElement('li');
        item.className = 'px-3 py-2 text-sm text-[#706f6c] dark:text-[#A1A09A]';
        item.textContent = message;

        listbox.replaceChildren(item);
    };

    const highlightOption = () => {
        const options = listbox.querySelectorAll('[role="option"]');

        options.forEach((option, index) => {
            const isActive = index === activeIndex;

            option.setAttribute('aria-selected', isActive ? 'true' : 'false');
            option.classList.toggle(ACTIVE_OPTION_CLASSES[0], isActive);
            option.classList.toggle(ACTIVE_OPTION_CLASSES[1], isActive);

            if (isActive) {
                searchInput.setAttribute('aria-activedescendant', option.id);
                option.scrollIntoView({ block: 'nearest' });
            }
        });

        if (activeIndex < 0) {
            searchInput.removeAttribute('aria-activedescendant');
        }
    };

    const selectPatient = (name) => {
        searchInput.value = name;
        valueInput.value = name;
        results = [];

        closeList();
        updateClearButton();
        setHint(SELECTED_HINT);
        dateInput?.focus();
    };

    const renderResults = () => {
        if (results.length === 0) {
            renderMessage('Nama pasien tidak ditemukan.');

            return;
        }

        const fragment = document.createDocumentFragment();

        results.forEach((name, index) => {
            const option = document.createElement('li');

            option.id = `patient-option-${index}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.className = 'cursor-pointer px-3 py-2 text-sm';
            option.textContent = name;
            option.addEventListener('mouseenter', () => {
                activeIndex = index;
                highlightOption();
            });
            option.addEventListener('mousedown', (event) => event.preventDefault());
            option.addEventListener('click', () => selectPatient(name));

            fragment.appendChild(option);
        });

        listbox.replaceChildren(fragment);
    };

    const fetchNames = async (query) => {
        const trimmedQuery = query.trim();

        if (trimmedQuery === '') {
            results = [];
            closeList();

            return;
        }

        controller?.abort();
        controller = new AbortController();
        const currentController = controller;

        results = [];
        activeIndex = -1;
        renderMessage('Mencari nama pasien...');
        openList();

        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(trimmedQuery)}`, {
                headers: { Accept: 'application/json' },
                signal: currentController.signal,
            });

            if (!response.ok) {
                throw new Error('Gagal memuat daftar nama pasien.');
            }

            const payload = await response.json();

            if (currentController.signal.aborted) {
                return;
            }

            results = Array.isArray(payload.data) ? payload.data : [];
            activeIndex = -1;
            renderResults();
            openList();
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            results = [];
            renderMessage('Gagal memuat daftar nama pasien. Silakan coba lagi.');
            openList();
        }
    };

    searchInput.addEventListener('input', () => {
        valueInput.value = '';
        updateClearButton();
        setHint(DEFAULT_HINT);

        window.clearTimeout(debounceTimer);

        if (searchInput.value.trim() === '') {
            controller?.abort();
            results = [];
            closeList();

            return;
        }

        const query = searchInput.value;
        debounceTimer = window.setTimeout(() => fetchNames(query), 250);
    });

    searchInput.addEventListener('focus', () => {
        if (searchInput.value.trim() === '' || valueInput.value !== '') {
            return;
        }

        if (listbox.hidden) {
            fetchNames(searchInput.value);
        }
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            if (results.length === 0) {
                if (searchInput.value.trim() !== '' && valueInput.value === '') {
                    fetchNames(searchInput.value);
                }

                return;
            }

            event.preventDefault();

            if (listbox.hidden) {
                openList();
            }

            activeIndex = (activeIndex + 1) % results.length;
            highlightOption();
        } else if (event.key === 'ArrowUp') {
            if (listbox.hidden || results.length === 0) {
                return;
            }

            event.preventDefault();
            activeIndex = (activeIndex - 1 + results.length) % results.length;
            highlightOption();
        } else if (event.key === 'Enter') {
            if (!listbox.hidden) {
                event.preventDefault();

                if (activeIndex >= 0 && results[activeIndex]) {
                    selectPatient(results[activeIndex]);
                }
            }
        } else if (event.key === 'Escape') {
            if (!listbox.hidden) {
                event.preventDefault();
                closeList();
            }
        } else if (event.key === 'Tab') {
            closeList();
        }
    });

    clearButton?.addEventListener('click', () => {
        controller?.abort();
        window.clearTimeout(debounceTimer);
        searchInput.value = '';
        valueInput.value = '';
        results = [];

        closeList();
        updateClearButton();
        setHint(DEFAULT_HINT);
        searchInput.focus();
    });

    document.addEventListener('click', (event) => {
        if (!select.contains(event.target)) {
            closeList();
        }
    });

    form.addEventListener('submit', (event) => {
        if (valueInput.value.trim() === '') {
            event.preventDefault();
            closeList();
            setHint(REQUIRED_HINT, true);
            searchInput.focus();

            return;
        }

        if (dateInput && dateInput.value === '') {
            event.preventDefault();
            dateInput.reportValidity();
            dateInput.focus();
        }
    });

    updateClearButton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMedicalRecordSearch);
} else {
    initMedicalRecordSearch();
}
