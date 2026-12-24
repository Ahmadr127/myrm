<x-layout title="Verifikasi Data - RS AZRA Bogor" class="justify-center">
    <section
        class="w-full max-w-[440px] rounded-xl bg-white p-6 shadow-[0_8px_28px_rgba(34,72,112,0.10)] sm:p-8"
        aria-labelledby="verification-title"
    >
        <h1 id="verification-title" class="text-center text-xl font-semibold text-slate-900 sm:text-[22px]">
            Verifikasi Data
        </h1>

        <form
            id="medical-record-search-form"
            method="GET"
            action="{{ route('medical-record-search.results') }}"
            class="mt-6 flex flex-col gap-4"
            novalidate
            data-patient-url="{{ $patientNamesUrl }}"
        >
            <div class="flex flex-col gap-1.5">
                <label for="date-birth" class="text-sm font-medium text-slate-700">
                    Tanggal Lahir
                </label>

                <input
                    id="date-birth"
                    type="date"
                    name="date_birth"
                    value="{{ $dateOfBirth }}"
                    required
                    aria-describedby="date-birth-help"
                    class="block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-slate-900 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    data-date-birth
                >

                <p id="date-birth-help" class="text-xs leading-5 text-slate-500">
                    Masukkan tanggal lahir terlebih dahulu untuk menampilkan daftar nama pasien.
                </p>
            </div>

            <div class="flex flex-col gap-1.5" data-patient-select>
                <label for="patient-name" class="text-sm font-medium text-slate-700">
                    Nama Pasien
                </label>

                <div class="relative">
                    <input
                        id="patient-name"
                        type="text"
                        value="{{ $name }}"
                        placeholder="Ketik nama pasien..."
                        autocomplete="off"
                        spellcheck="false"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-expanded="false"
                        aria-controls="patient-name-listbox"
                        aria-haspopup="listbox"
                        aria-describedby="patient-name-help"
                        class="block h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 pr-10 text-sm text-slate-900 shadow-[0_1px_2px_rgba(15,23,42,0.03)] transition outline-none placeholder:text-slate-400 focus:border-accent focus:ring-2 focus:ring-accent/20 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        data-patient-search
                        @disabled($dateOfBirth === '')
                    >

                    <input type="hidden" name="name" value="{{ $name }}" data-patient-value>

                    <button
                        type="button"
                        class="absolute inset-y-0 right-0 inline-flex items-center px-3.5 text-lg leading-none text-slate-400 transition hover:text-slate-700"
                        aria-label="Hapus nama pasien"
                        data-patient-clear
                        hidden
                    >
                        &times;
                    </button>

                    <ul
                        id="patient-name-listbox"
                        role="listbox"
                        aria-label="Daftar nama pasien"
                        class="absolute z-20 mt-1.5 max-h-64 w-full overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg shadow-slate-900/10"
                        data-patient-listbox
                        hidden
                    ></ul>
                </div>

                <p id="patient-name-help" class="text-xs leading-5 text-slate-500" data-patient-hint>
                    {{ $dateOfBirth === '' ? 'Masukkan tanggal lahir terlebih dahulu untuk mencari nama pasien.' : 'Ketik sebagian nama pasien, lalu pilih dari daftar.' }}
                </p>
            </div>

            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-lg bg-accent px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-accent-dark focus:outline-none focus:ring-4 focus:ring-accent/25"
                    >
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <circle cx="9" cy="9" r="5.5" stroke="currentColor" stroke-width="1.8" />
                            <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                        Cari Data
                    </button>

                    @if ($hasFilters)
                        <a
                            href="{{ route('medical-record-search.index') }}"
                            aria-label="Reset filter"
                            title="Reset filter"
                            data-reset-filter
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-accent/30 bg-white text-accent-dark transition hover:bg-[#fff7f0] focus:outline-none focus:ring-4 focus:ring-accent/25"
                        >
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>
                    @endif
                </div>

                <p class="text-center text-xs leading-5 text-slate-500">
                    Pastikan tanggal lahir dan nama sudah benar.
                </p>
            </div>
        </form>
    </section>
</x-layout>
