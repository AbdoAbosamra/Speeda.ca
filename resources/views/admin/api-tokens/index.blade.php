@extends('layouts.app')

@section('content')
    <div class="admin-content-wrapper" style="margin-inline-start: 0 !important;">
        <div class="container py-4" dir="ltr">
            <h1 class="h3 fw-bold mb-1">API tokens</h1>
            <p class="text-muted">Read-only keys for <code>{{ url('/api/v1') }}</code>: categories, regions and provider counts. No contact details are served.</p>

            @if (session('new_token'))
                <div class="alert alert-warning">
                    <strong>Copy this token now. It will not be shown again.</strong>
                    <input type="text" class="form-control mt-2" readonly value="{{ session('new_token') }}" onclick="this.select()">
                    <small>Send it as the header <code>Authorization: Bearer &lt;token&gt;</code>.</small>
                </div>
            @endif
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form action="{{ route('admin.api-tokens.store') }}" method="POST" class="card card-body mb-4">
                @csrf
                <label for="name" class="form-label fw-semibold">New token name (who uses it)</label>
                <div class="d-flex gap-2">
                    <input type="text" name="name" id="name" class="form-control" maxlength="60" required placeholder="n8n" value="{{ old('name') }}">
                    <button class="btn btn-primary">Create token</button>
                </div>
                @error('name') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </form>

            <table class="table bg-white">
                <thead><tr><th>Name</th><th>Made by</th><th>Created</th><th>Last used</th><th></th></tr></thead>
                <tbody>
                    @forelse ($tokens as $token)
                        <tr>
                            <td>{{ $token->name }}</td>
                            <td>{{ $token->tokenable?->email ?? '—' }}</td>
                            <td>{{ $token->created_at?->format('Y-m-d') }}</td>
                            <td>{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="text-end">
                                <form action="{{ route('admin.api-tokens.destroy', $token) }}" method="POST" onsubmit="return confirm('Revoke this token? Anything using it stops at once.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Revoke</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No tokens yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
