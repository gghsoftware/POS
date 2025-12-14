@php
  $full_name = old('full_name', $user->full_name ?? '');
  $email     = old('email', $user->email ?? '');
  $phone     = old('phone', $user->phone ?? '');
  $is_active = old('is_active', isset($user) ? (int)$user->is_active : 1);
@endphp

@if ($errors->any())
  <div class="mb-3 rounded-lg bg-red-50 px-4 py-3 text-red-700 ring-1 ring-red-200">
    <ul class="list-disc pl-5 space-y-1">
      @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
    </ul>
  </div>
@endif

<div class="grid grid-cols-1 gap-3 md:grid-cols-2">
  <div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Full Name</label>
    <input type="text" name="full_name" value="{{ $full_name }}" required
           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"/>
  </div>
  <div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Email</label>
    <input type="email" name="email" value="{{ $email }}"
           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"/>
  </div>
  <div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Phone</label>
    <input type="text" name="phone" value="{{ $phone }}"
           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"/>
  </div>
  <div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Password (optional)</label>
    <input type="password" name="password"
           class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500" placeholder="••••••"/>
  </div>
  <div>
    <label class="mb-1 block text-xs font-medium text-gray-600">Status</label>
    <select name="is_active" class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
      <option value="1" {{ (int)$is_active===1 ? 'selected' : '' }}>Active</option>
      <option value="0" {{ (int)$is_active===0 ? 'selected' : '' }}>Inactive</option>
    </select>
  </div>
</div>
