@extends('layouts.app', ['pageTitle' => 'Customers'])

@php
  use Illuminate\Support\Facades\Schema;
  $nameField = Schema::hasColumn('users','full_name') ? 'full_name' : 'name';
@endphp

@section('content')
  <div class="space-y-5">

    {{-- Header row --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div>
        <div class="text-xs uppercase tracking-widest text-gray-500">CRM</div>
        <h1 class="text-xl sm:text-2xl font-semibold text-gray-900">Customers</h1>
        <p class="mt-1 text-sm text-gray-600">
          Manage customer profiles, status, and quick actions.
        </p>
      </div>

      <a
        href="{{ route('crm.customers.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800 active:scale-[0.99]"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Add Customer
      </a>
    </div>

    {{-- Search + Stats --}}
    <div class="grid gap-4 lg:grid-cols-12">
      {{-- Search card --}}
      <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('crm.customers.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
          <div class="relative w-full">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.35-5.65a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
            </span>

            <input
              type="text"
              name="q"
              value="{{ $q ?? '' }}"
              placeholder="Search by name, email, or phone…"
              class="w-full rounded-xl border border-gray-200 bg-white pl-9 pr-3 py-2.5 text-sm text-gray-900 outline-none focus:border-gray-400 focus:ring-2 focus:ring-gray-100"
            />
          </div>

          <div class="flex items-center gap-2">
            <button
              class="inline-flex items-center justify-center rounded-xl bg-gray-900 hover:bg-gray-800 px-4 py-2.5 text-sm text-white"
            >
              Search
            </button>

            @if(($q ?? '') !== '')
              <a
                href="{{ route('crm.customers.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 text-sm text-gray-700"
              >
                Reset
              </a>
            @endif
          </div>
        </form>
      </div>

      {{-- Stats cards --}}
      <div class="lg:col-span-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
          <div class="text-xs text-gray-500">Showing</div>
          <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $rows->count() }}</div>
          <div class="text-xs text-gray-500">records on this page</div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
          <div class="text-xs text-gray-500">Total</div>
          <div class="mt-1 text-2xl font-semibold text-gray-900">{{ method_exists($rows, 'total') ? $rows->total() : '-' }}</div>
          <div class="text-xs text-gray-500">customers</div>
        </div>
      </div>
    </div>

    {{-- Table card --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 text-gray-600">
            <tr class="[&>th]:px-4 [&>th]:py-3 [&>th]:font-semibold">
              <th class="text-left w-[90px]">ID</th>
              <th class="text-left">Customer</th>
              <th class="text-left">Email</th>
              <th class="text-left">Phone</th>
              <th class="text-left w-[130px]">Status</th>
              <th class="text-right w-[300px]">Actions</th>
            </tr>
          </thead>

          <tbody class="divide-y divide-gray-100">
            @forelse($rows as $row)
              @php
                $id = $row->getKey();
                $name = $row->{$nameField} ?? '-';
                $email = $row->email ?? '-';
                $phone = $row->phone ?? '-';
                $isActive = isset($row->is_active) ? (bool)$row->is_active : true;

                $initial = strtoupper(mb_substr((string)$name, 0, 1, 'UTF-8')) ?: 'U';
              @endphp

              <tr class="hover:bg-gray-50/60">
                <td class="px-4 py-3 text-gray-500 font-mono text-xs">{{ $id }}</td>

                <td class="px-4 py-3">
                  <div class="flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-gray-100 border border-gray-200 flex items-center justify-center font-semibold text-gray-700">
                      {{ $initial }}
                    </div>
                    <div class="min-w-0">
                      <div class="font-semibold text-gray-900 truncate">{{ $name }}</div>
                      <div class="text-xs text-gray-500 truncate">Customer</div>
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
                  <span class="inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs border
                    {{ $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                    {{ $isActive ? 'Active' : 'Inactive' }}
                  </span>
                </td>

                <td class="px-4 py-3">
                  <div class="flex items-center justify-end gap-2 flex-wrap">
                    <a href="{{ route('crm.customers.show', $id) }}"
                       class="px-3 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs text-gray-700">
                      View
                    </a>

                    <a href="{{ route('crm.customers.edit', $id) }}"
                       class="px-3 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs text-gray-700">
                      Edit
                    </a>

                    {{-- ✅ Delete (Swal.fire confirm) --}}
                    <form method="POST"
                          action="{{ route('crm.customers.destroy', $id) }}"
                          data-swal-delete="1"
                          data-swal-name="{{ e($name) }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit"
                        class="px-3 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-xs text-rose-700">
                        Delete
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="px-4 py-10 text-center text-gray-500">
                  No customers found.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      {{-- Pagination footer --}}
      <div class="border-t border-gray-200 bg-gray-50 px-4 py-3 text-gray-700">
        {{ $rows->links() }}
      </div>
    </div>

  </div>

  {{-- ✅ SweetAlert2 (Swal.fire) --}}
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    // Flash alerts (Controller: ->with('success', '...') / ->with('error', '...'))
    @if (session('success'))
      Swal.fire({ icon:'success', title:'Success', text:@json(session('success')), confirmButtonText:'OK' });
    @endif

    @if (session('error'))
      Swal.fire({ icon:'error', title:'Error', text:@json(session('error')), confirmButtonText:'OK' });
    @endif

    // Delete confirm (replaces confirm())
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('form[data-swal-delete="1"]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
          e.preventDefault();

          const name = form.getAttribute('data-swal-name') || 'this customer';

          const res = await Swal.fire({
            icon: 'warning',
            title: 'Delete customer?',
            html: `You are about to delete <b>${name}</b>. This action cannot be undone.`,
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#111827',
          });

          if (res.isConfirmed) form.submit();
        });
      });
    });
  </script>
@endsection
