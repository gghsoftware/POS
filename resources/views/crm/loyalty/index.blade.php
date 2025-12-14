@extends('layouts.app')

@section('content')
  <h1 class="text-2xl font-semibold mb-3">Loyalty Accounts</h1>

  <form method="GET" action="{{ route('crm.loyalty.index') }}" class="mb-3 flex gap-2">
    <input name="q" value="{{ request('q') }}" class="rounded border px-3 py-1" placeholder="Search name/email/phone"/>
    <button class="rounded bg-blue-600 text-white px-3 py-1">Search</button>
  </form>

  <div class="overflow-x-auto rounded bg-white ring-1 ring-gray-200">
    <table class="min-w-full text-sm">
      <thead><tr><th class="px-3 py-2 text-left">Customer</th><th class="px-3 py-2 text-left">Email</th><th class="px-3 py-2 text-left">Phone</th><th class="px-3 py-2 text-left">Points</th><th></th></tr></thead>
      <tbody class="divide-y">
        @foreach($rows as $a)
          <tr>
            <td class="px-3 py-2">{{ $a->user->full_name ?? '—' }}</td>
            <td class="px-3 py-2">{{ $a->user->email ?? '—' }}</td>
            <td class="px-3 py-2">{{ $a->user->phone ?? '—' }}</td>
            <td class="px-3 py-2 font-semibold">{{ $a->points }}</td>
            <td class="px-3 py-2 text-right">
              <a class="text-blue-700 hover:underline" href="{{ route('crm.loyalty.show', $a) }}">View</a>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="mt-3">{{ $rows->links() }}</div>
@endsection
