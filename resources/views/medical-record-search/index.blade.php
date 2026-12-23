<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Cari No. RM - {{ config('app.name', 'Laravel') }}</title>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#FDFDFC] text-[#1b1b18] antialiased dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <div class="mx-auto flex min-h-screen w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-12">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="mb-2 text-xs font-semibold tracking-wider text-[#f53003] uppercase dark:text-[#FF4433]">
                        Pencarian Pasien
                    </p>
                    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                        Cari No. Rekam Medis
                    </h1>
                    <p class="mt-2 text-sm leading-6 text-[#706f6c] dark:text-[#A1A09A]">
                        Pilih nama pasien dan masukkan tanggal lahir untuk menemukan nomor rekam medis (No. RM).
                    </p>
                </div>

                <a
                    href="{{ route('home') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-sm border border-[#19140035] px-4 py-2 text-sm font-medium transition hover:border-[#1915014a] dark:border-[#3E3E3A] dark:hover:border-[#62605b]"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M12.5 15L7.5 10L12.5 5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Kembali
                </a>
            </header>

            <main class="rounded-2xl border border-[#e3e3e0] bg-white p-5 shadow-sm sm:p-8 dark:border-[#3E3E3A] dark:bg-[#161615]">
                <form
                    id="medical-record-search-form"
                    method="GET"
                    action="{{ route('medical-record-search.index') }}"
                    class="flex flex-col gap-5"
                    novalidate
                    data-patient-url="{{ $patientNamesUrl }}"
                >
                    <input type="hidden" name="search" value="1">

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="flex flex-col gap-1.5" data-patient-select>
                            <label for="patient-name" class="text-sm font-medium">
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
                                    class="w-full rounded-lg border border-[#d4d4d0] bg-white px-3 py-2.5 pr-10 text-sm outline-none transition focus:border-[#f53003] focus:ring-2 focus:ring-[#f53003]/20 dark:border-[#3E3E3A] dark:bg-[#1D1D1B]"
                                    data-patient-search
                                >

                                <input type="hidden" name="name" value="{{ $name }}" data-patient-value>

                                <button
                                    type="button"
                                    class="absolute inset-y-0 right-0 inline-flex items-center px-3 text-lg leading-none text-[#706f6c] transition hover:text-[#1b1b18] dark:text-[#A1A09A] dark:hover:text-white"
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
                                    class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-[#e3e3e0] bg-white py-1 shadow-lg dark:border-[#3E3E3A] dark:bg-[#1D1D1B]"
                                    data-patient-listbox
                                    hidden
                                ></ul>
                            </div>

                            <p class="text-xs leading-5 text-[#706f6c] dark:text-[#A1A09A]" data-patient-hint>
                                Ketik sebagian nama pasien, lalu pilih dari daftar.
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label for="date-birth" class="text-sm font-medium">
                                Tanggal Lahir
                            </label>

                            <input
                                id="date-birth"
                                type="date"
                                name="date_birth"
                                value="{{ $dateOfBirth }}"
                                required
                                class="w-full rounded-lg border border-[#d4d4d0] bg-white px-3 py-2.5 text-sm outline-none transition focus:border-[#f53003] focus:ring-2 focus:ring-[#f53003]/20 dark:border-[#3E3E3A] dark:bg-[#1D1D1B] dark:[color-scheme:dark]"
                                data-date-birth
                            >

                            <p class="text-xs leading-5 text-[#706f6c] dark:text-[#A1A09A]">
                                Tanggal lahir digunakan untuk mencocokkan identitas pasien.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-black bg-[#1b1b18] px-5 py-2.5 text-sm font-medium text-white transition hover:bg-black focus:outline-none focus:ring-2 focus:ring-[#f53003]/30 dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="9" cy="9" r="5.5" stroke="currentColor" stroke-width="1.75" />
                                <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
                            </svg>
                            Cari
                        </button>

                        @if ($hasSearched || $searchError || $name !== '' || $dateOfBirth !== '')
                            <a
                                href="{{ route('medical-record-search.index') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-[#d4d4d0] px-4 py-2.5 text-sm font-medium transition hover:border-[#1915014a] hover:bg-[#FDFDFC] dark:border-[#3E3E3A] dark:hover:border-[#62605b] dark:hover:bg-[#1D1D1B]"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                <section class="mt-8 border-t border-[#e3e3e0] pt-6 dark:border-[#3E3E3A]" aria-live="polite" aria-label="Hasil pencarian">
                    @if ($searchError)
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
                            {{ $searchError }}
                        </div>
                    @elseif ($hasSearched)
                        @if ($patients->isEmpty())
                            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                                Data pasien tidak ditemukan.
                            </div>
                        @else
                            <div class="mb-4 flex items-center justify-between gap-4">
                                <h2 class="text-base font-semibold">
                                    Hasil Pencarian
                                </h2>
                                <span class="text-xs text-[#706f6c] dark:text-[#A1A09A]">
                                    {{ $patients->count() }} data ditemukan
                                </span>
                            </div>

                            <div class="overflow-x-auto rounded-lg border border-[#e3e3e0] dark:border-[#3E3E3A]">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-[#FDFDFC] text-xs tracking-wider text-[#706f6c] uppercase dark:bg-[#1D1D1B] dark:text-[#A1A09A]">
                                        <tr>
                                            <th scope="col" class="px-4 py-3 font-medium">Nama Pasien</th>
                                            <th scope="col" class="px-4 py-3 font-medium">Tanggal Lahir</th>
                                            <th scope="col" class="px-4 py-3 font-medium">No. RM</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#e3e3e0] dark:divide-[#3E3E3A]">
                                        @foreach ($patients as $patient)
                                            <tr data-pid="{{ $patient->pid }}">
                                                <td class="px-4 py-3 font-medium">{{ $patient->name_real }}</td>
                                                <td class="px-4 py-3">
                                                    {{ $patient->date_birth ? \Illuminate\Support\Carbon::parse($patient->date_birth)->format('d-m-Y') : '-' }}
                                                </td>
                                                <td class="px-4 py-3 font-mono font-semibold">
                                                    {{ filled($patient->old_rm) ? $patient->old_rm : '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @else
                        <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">
                            Hasil pencarian akan muncul di sini.
                        </p>
                    @endif
                </section>
            </main>
        </div>
    </body>
</html>
