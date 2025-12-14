@extends('layouts.app')

@section('content')
  <div class="mb-5 flex items-center justify-between">
    <h1 class="text-2xl font-semibold tracking-tight">Edit Customer</h1>
    <a href="{{ route('crm.customers.show', $user) }}" class="rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Back</a>
  </div>

  <form action="{{ route('crm.customers.update', $user) }}" method="POST" class="rounded-xl bg-white p-4 ring-1 ring-gray-200 space-y-3">
    @csrf
    @method('PATCH')
    @include('crm.customers.partials.form', ['user' => $user])
    <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Save Changes</button>
  </form>
@endsection
