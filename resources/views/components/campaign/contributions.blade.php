{{--
    US22 / R401, R402: the campaign support section with the monetary and
    non-monetary contribution forms and the recent valid contributions list.
--}}
@props(['campaign', 'canAcceptContributions' => false, 'contributions', 'viewerSupport' => [], 'paymentCancelled' => false, 'showList' => true])

{{-- US22 (R401 / R402): Support This Campaign (monetary and non-monetary contributions) --}}
<section id="campaign-support" class="dp-section">
    <h2 class="dp-section-title">Support This Campaign</h2>

    @if ($paymentCancelled)
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>Payment cancelled. You have not been charged.
        </div>
    @endif

    @if ($canAcceptContributions)
        @guest
            <div class="alert alert-info" role="note">
                <a href="{{ route('login') }}">Sign in</a> to contribute financially or support this campaign.
            </div>
        @endguest

        @auth
            @can('create', [App\Models\Contribution::class, $campaign])
                <div class="row g-4">
                    <div class="col-lg-6">
                        <article class="dp-support-card">
                            <h3 class="h5"><i class="bi bi-cash-coin me-2 text-primary"></i>Monetary Contribution</h3>
                            <form method="POST" action="{{ route('campaigns.contributions.store', $campaign->id) }}" data-guided-form novalidate>
                                <x-csrf />

                                <x-form.field
                                    name="amount"
                                    id="contribution-amount"
                                    type="number"
                                    label="Amount (EUR)"
                                    placeholder="e.g. 25.00"
                                    help="Minimum 0.01 EUR, maximum {{ number_format(\App\Models\Contribution::MAX_MONETARY_AMOUNT, 2) }} EUR. You will be redirected to Stripe to pay."
                                    step="0.01"
                                    min="0.01"
                                    max="{{ \App\Models\Contribution::MAX_MONETARY_AMOUNT }}"
                                    inputmode="decimal"
                                    required
                                />

                                <div class="form-check mb-3">
                                    <input
                                        id="monetary-anonymous"
                                        name="is_anonymous"
                                        type="checkbox"
                                        class="form-check-input"
                                        value="1"
                                        @checked(old('is_anonymous'))
                                    >
                                    <label class="form-check-label" for="monetary-anonymous">Contribute anonymously</label>
                                    <div class="form-text">Your identity stays hidden on the campaign page, public API, and backer lists, while remaining in your private contribution history.</div>
                                </div>

                                <button type="submit" class="btn btn-dp-primary">
                                    <i class="bi bi-credit-card me-1"></i>Contribute via Stripe
                                </button>
                            </form>
                        </article>
                    </div>

                    <div class="col-lg-6">
                        <article class="dp-support-card">
                            <h3 class="h5"><i class="bi bi-heart me-2 text-primary"></i>Non-Monetary Support</h3>
                            <form
                                id="non-monetary-form"
                                method="POST"
                                action="{{ route('campaigns.contributions.nonMonetary', $campaign->id) }}"
                                data-contributions-api-url="{{ route('api.campaigns.contributions', $campaign->id) }}"
                            >
                                <x-csrf />

                                <div class="form-check mb-3">
                                    <input
                                        id="nonmonetary-anonymous"
                                        name="is_anonymous"
                                        type="checkbox"
                                        class="form-check-input"
                                        value="1"
                                    >
                                    <label class="form-check-label" for="nonmonetary-anonymous">Support anonymously</label>
                                    <div class="form-text">Hide your name on public support lists while keeping your support counted.</div>
                                </div>

                                <div class="d-flex flex-wrap gap-2">
                                    <button
                                        type="submit"
                                        name="type"
                                        value="like"
                                        class="btn btn-dp-primary"
                                        data-default-label="Like Campaign"
                                        data-supported-label="Unlike"
                                        data-supported="{{ ($viewerSupport['like'] ?? false) ? 'true' : 'false' }}"
                                        aria-pressed="{{ ($viewerSupport['like'] ?? false) ? 'true' : 'false' }}"
                                    >
                                        <i class="bi bi-hand-thumbs-up me-1"></i>
                                        <span class="dp-support-label">{{ ($viewerSupport['like'] ?? false) ? 'Unlike' : 'Like Campaign' }}</span>
                                    </button>
                                    <button
                                        type="submit"
                                        name="type"
                                        value="socialSupport"
                                        class="btn btn-outline-dp"
                                        data-default-label="Send Social Support"
                                        data-supported-label="Remove support"
                                        data-supported="{{ ($viewerSupport['socialSupport'] ?? false) ? 'true' : 'false' }}"
                                        aria-pressed="{{ ($viewerSupport['socialSupport'] ?? false) ? 'true' : 'false' }}"
                                    >
                                        <i class="bi bi-megaphone me-1"></i>
                                        <span class="dp-support-label">{{ ($viewerSupport['socialSupport'] ?? false) ? 'Remove support' : 'Send Social Support' }}</span>
                                    </button>
                                </div>

                                <p id="support-feedback" class="dp-meta mt-3 mb-0" role="status" aria-live="polite"></p>
                            </form>
                        </article>
                    </div>
                </div>
            @else
                @if (Auth::id() === $campaign->user_id)
                    <div class="alert alert-warning" role="note">
                        As the campaign creator, you cannot contribute to your own campaign.
                    </div>
                @endif
            @endcan
        @endauth
    @else
        <div class="alert alert-secondary" role="note">This campaign is not currently accepting contributions.</div>
    @endif
</section>

@if ($showList)
    <x-campaign.contribution-list :contributions="$contributions" />
@endif
