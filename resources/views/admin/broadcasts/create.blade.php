@extends('layouts.app')

@section('content')
    <div class="admin-cms-page" dir="ltr">
        <div class="container-fluid px-4 px-xl-5 py-4 py-lg-5">
            <section class="admin-page-header">
                <div>
                    <p class="admin-section-eyebrow">{{ $clientsOnly ? 'Client Emails' : 'Emails' }}</p>
                    <h1>Compose Email</h1>
                    <p>Write a message and send it to {{ $clientsOnly ? 'every active client' : 'providers or clients' }}.</p>
                </div>
                <a href="{{ route($area . '.index') }}" class="admin-btn admin-btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Emails</span>
                </a>
            </section>

            @include('admin.broadcasts.partials.form', [
                'action' => route($area . '.store'),
                'method' => 'POST',
                'broadcast' => $broadcast,
                'audienceCounts' => $audienceCounts,
            ])
        </div>
    </div>
@endsection
