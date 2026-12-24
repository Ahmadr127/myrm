const DEFAULT_HINT = 'Ketik sebagian nama pasien, lalu pilih dari daftar.';
const WAITING_DATE_HINT = 'Masukkan tanggal lahir terlebih dahulu untuk mencari nama pasien.';
const SELECTED_HINT = 'Nama pasien dipilih. Klik Cari Data untuk menampilkan data booking.';
const REQUIRED_HINT = 'Silakan pilih nama pasien dari daftar.';

const HINT_CLASSES = ['text-xs', 'leading-5', 'text-slate-500'];
const HINT_ERROR_CLASSES = ['text-xs', 'leading-5', 'text-red-600'];
const ACTIVE_OPTION_CLASSES = ['bg-[#fff4eb]', 'text-slate-900'];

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

    if (!select || !searchInput || !valueInput || !listbox || !hint || !dateInput || !endpoint) {
        return;
    }

    let results = [];
    let activeIndex = -1;
    let debounceTimer = null;
    let controller = null;

    const hasDateOfBirth = () => dateInput.value !== '';

    const setHint = (message, isError = false) => {
        hint.textContent = message;
        hint.classList.remove(...HINT_CLASSES, ...HINT_ERROR_CLASSES);
        hint.classList.add(...(isError ? HINT_ERROR_CLASSES : HINT_CLASSES));
    };

    const updateClearButton = () => {
        if (clearButton) {
            clearButton.hidden = searchInput.disabled || searchInput.value === '';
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
        item.className = 'px-3 py-2 text-sm text-slate-500';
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
    };

    const renderResults = () => {
        if (results.length === 0) {
            renderMessage('Nama pasien tidak ditemukan pada tanggal lahir tersebut.');

            return;
        }

        const fragment = document.createDocumentFragment();

        results.forEach((name, index) => {
            const option = document.createElement('li');

            option.id = `patient-option-${index}`;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.className = 'cursor-pointer px-3.5 py-2 text-sm text-slate-700 transition-colors';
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
        if (!hasDateOfBirth()) {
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
            const params = new URLSearchParams({
                q: query.trim(),
                date_birth: dateInput.value,
            });
            const response = await fetch(`${endpoint}?${params.toString()}`, {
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

    const resetPatientSelection = () => {
        controller?.abort();
        window.clearTimeout(debounceTimer);
        searchInput.value = '';
        valueInput.value = '';
        results = [];
        activeIndex = -1;

        closeList();
        updateClearButton();
    };

    dateInput.addEventListener('input', () => {
        resetPatientSelection();

        if (hasDateOfBirth()) {
            searchInput.disabled = false;
            setHint(DEFAULT_HINT);
        } else {
            searchInput.disabled = true;
            setHint(WAITING_DATE_HINT);
        }

        updateClearButton();
    });

    searchInput.addEventListener('input', () => {
        valueInput.value = '';
        updateClearButton();
        setHint(DEFAULT_HINT);

        window.clearTimeout(debounceTimer);

        if (searchInput.value.trim() === '' || !hasDateOfBirth()) {
            controller?.abort();
            results = [];
            closeList();

            return;
        }

        const query = searchInput.value;
        debounceTimer = window.setTimeout(() => fetchNames(query), 250);
    });

    searchInput.addEventListener('focus', () => {
        if (!hasDateOfBirth()) {
            setHint(WAITING_DATE_HINT);

            return;
        }

        if (valueInput.value !== '') {
            return;
        }

        if (listbox.hidden) {
            fetchNames(searchInput.value);
        }
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            if (results.length === 0) {
                if (hasDateOfBirth() && valueInput.value === '' && listbox.hidden) {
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
        resetPatientSelection();
        setHint(DEFAULT_HINT);
        searchInput.focus();
    });

    document.addEventListener('click', (event) => {
        if (!select.contains(event.target)) {
            closeList();
        }
    });

    form.addEventListener('submit', (event) => {
        if (!hasDateOfBirth()) {
            event.preventDefault();
            closeList();
            dateInput.focus();
            dateInput.reportValidity();

            return;
        }

        if (valueInput.value.trim() === '') {
            event.preventDefault();
            closeList();
            setHint(REQUIRED_HINT, true);
            searchInput.focus();
        }
    });

    searchInput.disabled = !hasDateOfBirth();
    setHint(hasDateOfBirth() ? (valueInput.value !== '' ? SELECTED_HINT : DEFAULT_HINT) : WAITING_DATE_HINT);
    updateClearButton();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMedicalRecordSearch);
} else {
    initMedicalRecordSearch();
}
