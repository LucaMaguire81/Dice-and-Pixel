{{--
    US26: the report form for a public campaign the viewer does not own.
--}}
@props(['campaign', 'hasPendingReport' => false])

{{-- US26: Authenticated users can report a public campaign they do not own --}}
@auth
    @can('create', [App\Models\Report::class, $campaign])
        <section id="campaign-report" class="dp-section" aria-labelledby="campaign-report-title">
            <h2 id="campaign-report-title" class="dp-section-title">Report Campaign</h2>

            @if ($hasPendingReport ?? false)
                <div class="alert alert-info mb-0" role="status">
                    <i class="bi bi-flag me-1" aria-hidden="true"></i>You have already reported this campaign. Our moderation team is reviewing it.
                </div>
            @else
                <details class="dp-form-card" @if ($errors->has('reason') || $errors->has('report')) open @endif>
                    <summary class="fw-semibold">
                        <i class="bi bi-flag me-1" aria-hidden="true"></i>Report this campaign
                    </summary>

                    <form
                        id="report-campaign-form"
                        method="POST"
                        action="{{ route('campaigns.reports.store', $campaign->id) }}"
                        class="mt-3"
                        data-guided-form
                        novalidate
                    >
                        <x-csrf />

                        @if ($errors->has('report'))
                            <div class="alert alert-danger" role="alert">{{ $errors->first('report') }}</div>
                        @endif

                        <x-form.field
                            name="reason"
                            as="textarea"
                            id="report-reason"
                            label="Reason for reporting"
                            placeholder="Explain why this campaign violates platform guidelines..."
                            help="Provide at least {{ \App\Models\Report::MIN_REASON_LENGTH }} characters so administrators can review the issue (max {{ \App\Models\Report::MAX_REASON_LENGTH }})."
                            rows="3"
                            minlength="{{ \App\Models\Report::MIN_REASON_LENGTH }}"
                            maxlength="{{ \App\Models\Report::MAX_REASON_LENGTH }}"
                            data-char-counter="report-reason-char-count"
                            described-by="report-reason-char-count"
                            required
                        />
                        <div class="d-flex justify-content-end mt-1 mb-3">
                            <span id="report-reason-char-count" class="form-text mb-0" aria-live="polite">{{ mb_strlen((string) old('reason', '')) }} / {{ \App\Models\Report::MAX_REASON_LENGTH }}</span>
                        </div>

                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-flag-fill me-1" aria-hidden="true"></i>Submit Report
                        </button>
                    </form>
                </details>
            @endif
        </section>
    @endcan
@endauth
