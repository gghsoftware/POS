@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gray-50 py-8 dark:bg-gray-950">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-white">
                    Import Orders (CSV)
                </h1>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    Upload a CSV file to create orders in bulk. Make sure the required columns are present.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('pos.orders') }}"
                    class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800"
                >
                    ← Back to Orders
                </a>

                <a
                    href="{{ route('pos.orders.import.template') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    Download CSV Template
                </a>
            </div>
        </div>

        {{-- Content --}}
        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">

            {{-- Upload Card --}}
            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Upload CSV</h2>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Accepted file types: <span class="font-medium">.csv</span>, <span class="font-medium">.txt</span>
                        </p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('pos.orders.import.upload') }}"
                        enctype="multipart/form-data"
                        class="p-5"
                        id="importForm"
                    >
                        @csrf

                        <label class="block text-sm font-medium text-gray-800 dark:text-gray-200">
                            CSV File
                        </label>

                        <div class="mt-2">
                            <div class="group relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-4 py-8 text-center hover:border-indigo-400 hover:bg-indigo-50/40 dark:border-gray-700 dark:bg-gray-950 dark:hover:border-indigo-500/70 dark:hover:bg-indigo-500/5">
                                <input
                                    id="csv_file"
                                    name="csv_file"
                                    type="file"
                                    accept=".csv,.txt"
                                    required
                                    class="absolute inset-0 h-full w-full cursor-pointer opacity-0"
                                />

                                <div class="flex flex-col items-center gap-2">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">
                                        <svg class="h-6 w-6 text-gray-700 dark:text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M12 12v9m0-9l-3 3m3-3l3 3" />
                                        </svg>
                                    </div>

                                    <div class="text-sm text-gray-700 dark:text-gray-200">
                                        <span class="font-semibold text-indigo-700 dark:text-indigo-300">Click to upload</span>
                                        <span class="text-gray-500 dark:text-gray-400">or drag and drop</span>
                                    </div>

                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        Required:
                                        <code class="rounded bg-white px-1 py-0.5 text-[11px] ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">quantity</code>,
                                        <code class="rounded bg-white px-1 py-0.5 text-[11px] ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">unit_price</code>
                                    </div>

                                    <div id="fileName" class="hidden text-xs font-medium text-gray-700 dark:text-gray-200"></div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                Tip: Use the template to avoid formatting issues.
                            </p>

                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60"
                                id="submitBtn"
                            >
                                <span id="submitText">Upload & Import</span>
                                <svg id="submitSpinner" class="ml-2 hidden h-4 w-4 animate-spin text-white" viewBox="0 0 24 24" fill="none">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Info Card --}}
            <div class="lg:col-span-1">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Requirements</h3>

                    <div class="mt-3 space-y-3 text-sm text-gray-600 dark:text-gray-300">
                        <div class="rounded-xl bg-gray-50 p-3 ring-1 ring-gray-200 dark:bg-gray-950 dark:ring-gray-800">
                            <div class="font-medium text-gray-900 dark:text-white">Required columns</div>
                            <div class="mt-2 space-y-1 text-xs">
                                <div><code class="rounded bg-white px-1 py-0.5 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">quantity</code> (number)</div>
                                <div><code class="rounded bg-white px-1 py-0.5 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">unit_price</code> (decimal)</div>
                            </div>
                        </div>

                        <div class="rounded-xl bg-indigo-50 p-3 text-indigo-900 ring-1 ring-indigo-200 dark:bg-indigo-500/10 dark:text-indigo-200 dark:ring-indigo-500/20">
                            <div class="font-medium">Common issues</div>
                            <div class="mt-2 text-xs leading-relaxed">
                                Extra commas, empty rows, non-numeric values in <span class="font-semibold">quantity</span>/<span class="font-semibold">unit_price</span>.
                            </div>
                        </div>

                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            If you changed route names, update the form action accordingly.
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

{{-- SweetAlert2 (Swal.fire) --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@php
    $swalErrorHtml = null;

    if (session('error')) {
        $swalErrorHtml = nl2br(e(session('error')));
    }

    $swalValidationHtml = null;
    if ($errors->any()) {
        $html = '<ul style="text-align:left;margin:0;padding-left:18px;">';
        foreach ($errors->all() as $err) {
            $html .= '<li>' . e($err) . '</li>';
        }
        $html .= '</ul>';
        $swalValidationHtml = $html;
    }
@endphp

<script>
(function () {
    const input = document.getElementById('csv_file');
    const fileName = document.getElementById('fileName');
    const form = document.getElementById('importForm');
    const btn = document.getElementById('submitBtn');
    const text = document.getElementById('submitText');
    const spinner = document.getElementById('submitSpinner');

    input?.addEventListener('change', () => {
        const f = input.files?.[0];
        if (!f) {
            fileName?.classList.add('hidden');
            if (fileName) fileName.textContent = '';
            return;
        }
        if (fileName) {
            fileName.textContent = `Selected: ${f.name}`;
            fileName.classList.remove('hidden');
        }
    });

    // SweetAlert: session success
    @if (session('success'))
        document.addEventListener('DOMContentLoaded', () => {
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: @json(session('success')),
                confirmButtonText: 'OK'
            });
        });
    @endif

    // SweetAlert: session error (string)
    @if ($swalErrorHtml)
        document.addEventListener('DOMContentLoaded', () => {
            const html = @json($swalErrorHtml);

            // Optional: smart icon for stock messages
            let icon = 'error';
            let title = 'Import failed';

            const raw = {!! json_encode(session('error')) !!} || '';
            if (raw.includes('Low stock')) {
                icon = 'warning';
                title = 'Low stock warning';
            }
            if (raw.includes('Insufficient stock')) {
                icon = 'error';
                title = 'Insufficient stock';
            }

            Swal.fire({
                icon,
                title,
                html,
                confirmButtonText: 'OK'
            });
        });
    @endif

    // SweetAlert: validation errors (Laravel $errors)
    @if ($swalValidationHtml)
        document.addEventListener('DOMContentLoaded', () => {
            Swal.fire({
                icon: 'error',
                title: 'Please fix the following',
                html: @json($swalValidationHtml),
                confirmButtonText: 'OK'
            });
        });
    @endif

    // Confirm before submit (optional but recommended)
    form?.addEventListener('submit', (e) => {
        // If already disabled (double submit), allow
        if (btn?.disabled) return;

        e.preventDefault();

        const f = input?.files?.[0];
        if (!f) {
            Swal.fire({
                icon: 'warning',
                title: 'No file selected',
                text: 'Please choose a CSV file to upload.',
                confirmButtonText: 'OK'
            });
            return;
        }

        Swal.fire({
            icon: 'question',
            title: 'Import this file?',
            text: `You are about to import: ${f.name}`,
            showCancelButton: true,
            confirmButtonText: 'Yes, import',
            cancelButtonText: 'Cancel',
        }).then((res) => {
            if (!res.isConfirmed) return;

            btn.disabled = true;
            text.textContent = 'Uploading...';
            spinner.classList.remove('hidden');
            form.submit();
        });
    });
})();
</script>
@endsection
