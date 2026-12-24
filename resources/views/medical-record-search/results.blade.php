<x-layout title="Hasil Pencarian - RS AZRA Bogor">
    <section
        class="w-full max-w-[960px] rounded-xl bg-white p-6 shadow-[0_8px_28px_rgba(34,72,112,0.10)] sm:p-8"
        aria-labelledby="search-results-title"
    >
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 id="search-results-title" class="text-xl font-semibold text-slate-900 sm:text-[22px]">
                    Hasil Pencarian
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Data booking pasien sesuai identitas yang dipilih.
                </p>
            </div>

            <a
                href="{{ route('medical-record-search.index') }}"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg border border-accent/30 bg-white px-4 text-sm font-semibold text-accent-dark transition hover:bg-[#fff7f0] focus:outline-none focus:ring-4 focus:ring-accent/25"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M12.5 4.5L7 10l5.5 5.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                Cari Ulang
            </a>
        </div>

        <dl class="mt-5 grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-[2fr_1fr_1fr] sm:items-start sm:p-5">
            <div class="min-w-0">
                <dt class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    Nama Pasien
                </dt>
                <dd class="mt-1 text-sm font-semibold break-words text-slate-900 sm:text-base">
                    {{ $name !== '' ? $name : '-' }}
                </dd>
            </div>

            <div>
                <dt class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    Tanggal Lahir
                </dt>
                <dd class="mt-1 text-sm font-semibold whitespace-nowrap text-slate-900 sm:text-base">
                    {{ $formattedDateOfBirth !== '' ? $formattedDateOfBirth : '-' }}
                </dd>
            </div>

            <div>
                <dt class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                    no. RM
                </dt>
                    @forelse ($patientIds as $patientId)
                        <span class="inline-flex items-center font-mono text-sm font-semibold text-slate-900">
                            {{ $patientId }}
                        </span>
                    @empty
                        <span class="inline-flex items-center text-sm font-semibold text-slate-400">-</span>
                    @endforelse
                {{-- <dd class="mt-1 flex flex-wrap gap-1.5">
                </dd> --}}
            </div>
        </dl>

        <div class="mt-5 border-t border-slate-200 pt-5" aria-live="polite">
            @if ($searchError)
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm leading-5 text-red-700">
                    {{ $searchError }}
                </div>
            @elseif ($bookings->isEmpty())
                <p role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-sm text-amber-800">
                    Data booking tidak ditemukan.
                </p>
            @else
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Data Booking
                    </h2>
                    <p class="text-xs text-slate-500">
                        {{ $bookings->count() }} data ditemukan
                    </p>
                </div>

                <div class="mt-3 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#f4f8fc] text-xs text-slate-600">
                            <tr>
                                <th scope="col" class="px-3 py-2.5 font-semibold">No Booking</th>
                                <th scope="col" class="px-3 py-2.5 font-semibold">Dokter</th>
                                <th scope="col" class="px-3 py-2.5 font-semibold">Poli</th>
                                <th scope="col" class="px-3 py-2.5 font-semibold">Waktu Booking</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($bookings as $booking)
                                @php
                                    $bookingCode = trim((string) ($booking->kode_booking ?? ''));
                                    $doctorName = trim((string) ($booking->doctor_name ?? ''));
                                    $poliName = trim((string) ($booking->poli ?? ''));
                                    $bookingTime = $booking->tgl_janji
                                        ? \Illuminate\Support\Carbon::parse($booking->tgl_janji)->format('d-m-Y H:i')
                                        : '';
                                @endphp
                                <tr data-peid="{{ $booking->peid }}">
                                    <td class="px-3 py-2.5 whitespace-nowrap font-mono text-xs font-semibold text-slate-900">
                                        {{ $bookingCode !== '' ? $bookingCode : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 font-medium text-slate-900">
                                        {{ $doctorName !== '' ? $doctorName : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-slate-600">
                                        {{ $poliName !== '' ? $poliName : '-' }}
                                    </td>
                                    <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">
                                        {{ $bookingTime !== '' ? $bookingTime : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</x-layout>
