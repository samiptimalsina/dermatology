@extends('layouts.admin')
@section('title','URL Redirects')
@section('content')
@php
    $isEditing = old('redirect_id') !== null && old('redirect_id') !== '';
    $formAction = $isEditing ? route('admin.redirects.update', old('redirect_id')) : route('admin.redirects.store');
@endphp
<div class="space-y-6">
    <div>
        <p class="text-sm" style="color:var(--muted)">Send visitors (and search engines) from an old URL to a new one. Redirects apply instantly on the website.</p>
    </div>

    @if($errors->any())
    <div class="alert-error"><ul class="list-disc list-inside">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-[1.3fr_0.7fr] gap-6">
        <div class="bg-white rounded-2xl shadow-sm overflow-x-auto border" style="border-color:var(--border)">
            <div class="px-5 py-4 border-b" style="border-color:var(--border); background:var(--primary-light)">
                <h2 class="font-bold text-lg" style="color:var(--dark)">Redirect List</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="admin-table w-full min-w-[680px]">
                    <thead>
                        <tr>
                            <th>From URL</th>
                            <th>To URL</th>
                            <th>Type</th>
                            <th>Hits</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($redirects as $redirect)
                            <tr>
                                <td class="font-medium break-all" style="color:var(--primary)">
                                    <a href="{{ url($redirect->from_path) }}" target="_blank" rel="noopener" style="color:inherit">{{ $redirect->from_path }}</a>
                                </td>
                                <td class="text-sm break-all" style="color:var(--text)">{{ $redirect->to_url }}</td>
                                <td><span class="badge badge-gray">{{ $redirect->status_code }}</span></td>
                                <td class="text-xs" style="color:var(--muted)">{{ number_format($redirect->hits) }}</td>
                                <td>
                                    <form action="{{ route('admin.redirects.toggle', $redirect) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="badge border-0 cursor-pointer {{ $redirect->is_active ? 'badge-green' : 'badge-red' }}">
                                            {{ $redirect->is_active ? 'Active' : 'Disabled' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="badge badge-blue border-0 cursor-pointer"
                                                data-redirect="{{ json_encode($redirect->only(['id', 'from_path', 'to_url', 'status_code', 'is_active'])) }}"
                                                onclick="fillRedirectForm(JSON.parse(this.dataset.redirect))">Edit</button>
                                        <form action="{{ route('admin.redirects.destroy', $redirect) }}" method="POST" onsubmit="return confirm('Delete this redirect?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="badge badge-red border-0 cursor-pointer">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-12" style="color:var(--muted)">No redirects yet. Add one from the form.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border p-5 self-start" style="border-color:var(--border)">
            <h2 class="font-bold text-lg mb-4" style="color:var(--dark)" id="redirect-form-title">{{ $isEditing ? 'Edit Redirect' : 'Add Redirect' }}</h2>

            <form id="redirect-form" method="POST" action="{{ $formAction }}">
                @csrf
                <input type="hidden" name="_method" id="redirect-method" value="{{ $isEditing ? 'PUT' : 'POST' }}">
                <input type="hidden" name="redirect_id" id="redirect-id" value="{{ old('redirect_id') }}">

                <div class="space-y-4">
                    <div>
                        <label class="form-label" for="redirect-from">From URL <span style="color:#EF4444">*</span></label>
                        <input type="text" name="from_path" id="redirect-from" value="{{ old('from_path') }}" class="form-input" placeholder="/old-page" maxlength="500" required>
                        <p class="text-xs mt-1" style="color:var(--muted)">The old path on this site, e.g. <code>/old-page</code>. A full URL also works — only its path is used.</p>
                    </div>

                    <div>
                        <label class="form-label" for="redirect-to">To URL <span style="color:#EF4444">*</span></label>
                        <input type="text" name="to_url" id="redirect-to" value="{{ old('to_url') }}" class="form-input" placeholder="/new-page or https://example.com/page" maxlength="2048" required>
                        <p class="text-xs mt-1" style="color:var(--muted)">A path on this site (starting with <code>/</code>) or a full <code>https://</code> URL.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="redirect-status">Redirect Type</label>
                            <select name="status_code" id="redirect-status" class="form-input">
                                @foreach($statusCodes as $code => $label)
                                <option value="{{ $code }}" @selected((int) old('status_code', 301) === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-center pt-7">
                            <label class="flex items-center gap-2 text-sm cursor-pointer" style="color:var(--text)">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" id="redirect-active" value="1" @checked(old('is_active', '1') === '1')>
                                Active
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex gap-3 mt-5">
                    <button type="submit" class="btn-primary" id="redirect-submit-btn">{{ $isEditing ? 'Update Redirect' : 'Save Redirect' }}</button>
                    <button type="button" class="btn-outline" id="redirect-reset-btn">Reset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const redirectUpdateUrlTemplate = @json(route('admin.redirects.update', ['redirect' => '__ID__']));

    function fillRedirectForm(redirect) {
        document.getElementById('redirect-form').action = redirectUpdateUrlTemplate.replace('__ID__', redirect.id);
        document.getElementById('redirect-method').value = 'PUT';
        document.getElementById('redirect-id').value = redirect.id;
        document.getElementById('redirect-from').value = redirect.from_path || '';
        document.getElementById('redirect-to').value = redirect.to_url || '';
        document.getElementById('redirect-status').value = redirect.status_code || 301;
        document.getElementById('redirect-active').checked = redirect.is_active === 1 || redirect.is_active === true;
        document.getElementById('redirect-form-title').textContent = 'Edit Redirect';
        document.getElementById('redirect-submit-btn').textContent = 'Update Redirect';
        document.getElementById('redirect-from').focus();
    }

    document.getElementById('redirect-reset-btn')?.addEventListener('click', function () {
        document.getElementById('redirect-form').action = @json(route('admin.redirects.store'));
        document.getElementById('redirect-method').value = 'POST';
        document.getElementById('redirect-id').value = '';
        document.getElementById('redirect-from').value = '';
        document.getElementById('redirect-to').value = '';
        document.getElementById('redirect-status').value = 301;
        document.getElementById('redirect-active').checked = true;
        document.getElementById('redirect-form-title').textContent = 'Add Redirect';
        document.getElementById('redirect-submit-btn').textContent = 'Save Redirect';
    });
</script>
@endsection
