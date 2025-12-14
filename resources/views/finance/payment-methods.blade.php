@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-slate-100 py-8">
    <div class="max-w-4xl mx-auto px-4 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    Payment Methods
                </h1>
                <p class="text-sm text-slate-500">
                    Manage the list of payment methods available in your system.
                </p>
            </div>
        </div>

        {{-- Flash status --}}
        @if (session('status'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- Add new method --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-medium text-slate-800">
                    Add Payment Method
                </h2>
            </header>

            <form method="POST" action="{{ route('finance.payment-methods.store') }}" class="px-4 py-4 space-y-3">
                @csrf

                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-medium text-slate-700">
                        Method name
                    </label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                        placeholder="e.g. Cash, GCash, Bank Transfer"
                    >
                    @error('name')
                        <p class="text-[11px] text-rose-600 mt-0.5">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end pt-1">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-xs sm:text-sm font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1 focus:ring-offset-white"
                    >
                        Save Method
                    </button>
                </div>
            </form>
        </section>

        {{-- Existing methods --}}
        <section class="rounded-lg border border-slate-200 bg-white">
            <header class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <h2 class="text-sm font-medium text-slate-800">
                    Existing Methods
                </h2>
                <span class="text-xs text-slate-500">
                    {{ $methods->count() }} method(s)
                </span>
            </header>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 w-full">Name</th>
                            <th class="px-4 py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($methods as $method)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2 align-middle">
                                    <form
                                        method="POST"
                                        action="{{ route('finance.payment-methods.update', $method->id) }}"
                                        class="flex items-center gap-2"
                                    >
                                        @csrf
                                        @method('PUT')

                                        <input
                                            type="text"
                                            name="name"
                                            value="{{ old('name_'.$method->id, $method->name) }}"
                                            class="block w-full rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                        >

                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                                        >
                                            Save
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-2 align-middle text-right">
                                    <form
                                        method="POST"
                                        action="{{ route('finance.payment-methods.destroy', $method->id) }}"
                                        onsubmit="return confirm('Delete this payment method?');"
                                        class="inline-flex"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center rounded-md border border-rose-100 bg-white px-2.5 py-1 text-[11px] font-medium text-rose-600 hover:bg-rose-50 focus:outline-none focus:ring-1 focus:ring-rose-500"
                                        >
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-4 py-6 text-center text-xs text-slate-400">
                                    No payment methods defined yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>
@endsection
