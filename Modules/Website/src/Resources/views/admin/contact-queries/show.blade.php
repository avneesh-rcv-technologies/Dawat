@extends('backend::layouts.app')

@section('title', 'Contact Query Details')

@section('breadcrumbs')
    @php
        $breadcrumbs = [
            ['label' => 'Dashboard', 'url' => route('dashboard.index')],
            ['label' => 'Settings', 'url' => route('settings.index')],
            ['label' => 'Contact Queries', 'url' => route('website.contact-queries.index')],
            ['label' => 'Details', 'url' => ''],
        ];
    @endphp
    <x-breadcrumbs :breadcrumbs="$breadcrumbs" name="Contact Query Details" />
@endsection

@push('styles')
<style>
    .contact-query-view { max-width: 1120px; margin: 0 auto; color: #182235; }
    .contact-query-back { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px; color: #c64b08; font-size: 13px; font-weight: 500; text-decoration: none; }
    .contact-query-back:hover { text-decoration: underline; }
    .contact-query-header { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
    .contact-query-icon { display: flex; align-items: center; justify-content: center; flex: 0 0 48px; height: 48px; border: 1px solid #ffe1cc; border-radius: 12px; background: #fff5ed; color: #e45a0a; font-size: 20px; }
    .contact-query-header h1 { margin: 0 0 4px; font-size: 22px; line-height: 1.4; font-weight: 600; }
    .contact-query-subtitle { margin: 0; color: #64748b; font-size: 13px; line-height: 1.6; }
    .contact-query-grid { display: grid; grid-template-columns: minmax(0, 320px) minmax(0, 1fr); align-items: start; gap: 24px; }
    .contact-query-card { min-width: 0; overflow: hidden; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }
    .contact-query-card h2 { display: flex; align-items: center; gap: 10px; margin: 0; padding: 20px 24px; border-bottom: 1px solid #e2e8f0; font-size: 15px; font-weight: 600; }
    .contact-query-card h2 i { color: #e45a0a; font-size: 14px; }
    .contact-query-fields { display: grid; gap: 20px; margin: 0; padding: 24px; }
    .contact-query-fields dt { margin-bottom: 6px; color: #64748b; font-size: 12px; }
    .contact-query-fields dd { margin: 0; font-size: 14px; line-height: 1.7; overflow-wrap: anywhere; }
    .contact-query-fields a { color: #c64b08; text-decoration: none; }
    .contact-query-fields a:hover { text-decoration: underline; }
    .contact-query-message { padding: 24px; min-height: 220px; font-size: 14px; line-height: 1.9; white-space: pre-wrap; overflow-wrap: anywhere; }
    .contact-query-view a:focus-visible { outline: 2px solid #e45a0a; outline-offset: 4px; border-radius: 3px; }
    @media (max-width: 767px) {
        .contact-query-grid { grid-template-columns: minmax(0, 1fr); gap: 16px; }
        .contact-query-header h1 { font-size: 19px; }
        .contact-query-card h2, .contact-query-fields, .contact-query-message { padding: 20px; }
    }
</style>
@endpush

@section('content')
    <div class="contact-query-view">
        <a href="{{ route('website.contact-queries.index') }}" class="contact-query-back">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Contact Queries
        </a>

        <div class="contact-query-header">
            <span class="contact-query-icon" aria-hidden="true"><i class="far fa-envelope"></i></span>
            <div>
                <h1>Contact Query Details</h1>
                <p class="contact-query-subtitle">Contact information and submitted message</p>
            </div>
        </div>

        <div class="contact-query-grid">
            <section class="contact-query-card" aria-labelledby="contact-query-sender">
                <h2 id="contact-query-sender"><i class="far fa-user" aria-hidden="true"></i> Sender details</h2>
                <dl class="contact-query-fields">
                    <div>
                        <dt>First name</dt>
                        <dd>{{ $contactQuery->first_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>Last name</dt>
                        <dd>{{ $contactQuery->last_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt>Email address</dt>
                        <dd><a href="mailto:{{ $contactQuery->email }}">{{ $contactQuery->email }}</a></dd>
                    </div>
                    <div>
                        <dt>Submitted at</dt>
                        <dd>
                            @if($contactQuery->created_at)
                                <time datetime="{{ $contactQuery->created_at->toIso8601String() }}">{{ $contactQuery->created_at->format('d M Y, h:i A') }}</time>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="contact-query-card" aria-labelledby="contact-query-message-heading">
                <h2 id="contact-query-message-heading"><i class="far fa-comment-alt" aria-hidden="true"></i> Message</h2>
                <div class="contact-query-message">{{ $contactQuery->message ?: 'No message provided.' }}</div>
            </section>
        </div>
    </div>
@endsection
