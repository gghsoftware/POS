@extends('layouts.app')

@section('content')
  <div class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div class="text-xs uppercase tracking-widest text-gray-500">CRM</div>
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Loyalty Accounts</h1>
        <p class="mt-1 text-sm text-gray-600">Search customers and review current loyalty points.</p>
      </div>
    </div>

    {{-- Search + Stats --}}
    <div class="grid gap-4 lg:grid-cols-12">
      {{-- Search card --}}
      <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('crm.loyalty.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
          <div class="relative w-full">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.65a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
            </span>

            <input
              name="q"
              value="{{ request('q') }}"
              class="w-full rounded-xl border border-gray-200 bg-white pl-9 pr-3 py-2.5 text-sm text-gray-900 outline-none focus:border-gray-400 focus:ring-2 focus:ring-gray-100"
              placeholder="Search name / email / phone…"
            />
          </div>

          <div class="flex items-center gap-2">
            <button class="inline-flex items-center justify-center rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 active:scale-[0.99]">
              Search
            </button>

            @if(request('q'))
              <a href="{{ route('crm.loyalty.index') }}"
                 class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Reset
              </a>
            @endif
          </div>
        </form>
      </div>

      {{-- Stats card --}}
      <div class="lg:col-span-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
          <div class="text-xs text-gray-500">Showing</div>
          <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $rows->count() }}</div>
          <div class="text-xs text-gray-500">records on this page</div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
          <div class="text-xs text-gray-500">Total</div>
          <div class="mt-1 text-2xl font-semibold text-gray-900">{{ method_exists($rows, 'total') ? $rows->total() : '-' }}</div>
          <div class="text-xs text-gray-500">accounts</div>
        </div>
      </div>
    </div>

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 text-gray-600">
            <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-semibold">
              <th class="text-left">Customer</th>
              <th class="text-left">Email</th>
              <th class="text-left">Phone</th>
              <th class="text-left w-[140px]">Points</th>
              <th class="text-right w-[120px]">Action</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
            @forelse($rows as $a)
              @php
                $user = $a->user;
                $name = $user->full_name ?? $user->name ?? '—';
                $email = $user->email ?? '—';
                $phone = $user->phone ?? '—';
                $points = (int) ($a->points ?? 0);
                $initial = strtoupper(mb_substr((string)$name, 0, 1, 'UTF-8')) ?: 'U';
              @endphp

              <tr class="hover:bg-gray-50/60">
                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center font-semibold text-gray-700">
                      {{ $initial }}
                    </div>
                    <div class="min-w-0">
                      <div class="font-semibold text-gray-900 truncate">{{ $name }}</div>
                      <div class="text-xs text-gray-500 truncate">Loyalty Account</div>
                    </div>
                  </div>
                </td>

                <td class="px-4 py-3 text-gray-700">
                  <div class="max-w-[260px] truncate">{{ $email }}</div>
                </td>

                <td class="px-4 py-3 text-gray-700">
                  <div class="max-w-[180px] truncate">{{ $phone }}</div>
                </td>

                <td class="px-4 py-3">
                  <span class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-semibold text-gray-700">
                    <span class="h-1.5 w-1.5 rounded-full bg-gray-700"></span>
                    {{ number_format($points) }}
                  </span>
                </td>

                <td class="px-4 py-3 text-right">
                  <a
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    href="{{ route('crm.loyalty.show', $a) }}"
                  >
                    View
                  </a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                  No loyalty accounts found.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Footer --}}
      <div class="border-t border-gray-200 bg-gray-50 px-4 py-3">
        {{ $rows->links() }}
      </div>
    </div>
  </div>
@endsection
