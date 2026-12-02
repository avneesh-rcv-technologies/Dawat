@php
    $financeCurrency = $finance['currency'];
    $financeFormat = fn ($amount) => fn_format_currency_amount($amount, $financeCurrency, true);
    $financeShort = fn ($amount) => \Modules\Admin\Support\DashboardNumber::currency($amount, $financeCurrency);
    $canViewPayouts = \Modules\Orders\Services\OrderCommissionAccess::visibleInSidebar();
    $canViewSettlement = $canViewPayouts;
    $ownerPayoutsUrl = route('admin.restaurant.payouts.index');
    $financeCards = [
        ['key' => 'payable', 'label' => 'Net earnings', 'icon' => 'store', 'tone' => 'green', 'help' => 'Restaurant payable after commission and refund adjustments'],
        ['key' => 'revenue', 'label' => 'Commission fees', 'icon' => 'document', 'tone' => 'orange', 'help' => 'Platform commission after refund reversals'],
        ['key' => 'paid', 'label' => 'Payouts received', 'icon' => 'check', 'tone' => 'blue', 'help' => 'Recorded payments for the selected orders'],
        ['key' => 'outstanding', 'label' => 'Payouts outstanding', 'icon' => 'clock', 'tone' => 'amber', 'help' => 'Remaining payable, including amounts on hold'],
    ];
    $financialSeries = [];
    foreach (['payable' => ['Net earnings', '#21a88a'], 'revenue' => ['Commission fees', '#ff6210'], 'paid' => ['Payouts received', '#7c83fd']] as $key => [$label, $color]) {
        $financialSeries[] = ['key' => $key, 'label' => $label, 'color' => $color, 'short' => $financeShort($finance[$key]), 'full' => $financeFormat($finance[$key])];
    }
@endphp

<div class="ad-section-heading" id="dashboard-finance">
    <div><p class="ad-eyebrow">FINANCIAL PERFORMANCE</p><h2>Revenue, commission & payouts</h2></div>
    <span class="ad-currency-chip">{{ $finance['symbol'] }} <strong>{{ $financeCurrency }}</strong></span>
</div>
<section class="ad-kpis" aria-label="Restaurant financial summary">
    @foreach($financeCards as $card)
        <article class="ad-kpi ad-tone-{{ $card['tone'] }}">
            <div class="ad-kpi-top"><span class="ad-kpi-icon">@include('admin::pages.dashboard.icon', ['name' => $card['icon']])</span><span class="ad-scope">{{ $financeCurrency }} · selected period</span></div>
            <h2>{{ $card['label'] }}</h2>
            <div class="ad-kpi-bottom"><strong title="{{ $financeFormat($finance[$card['key']]) }}">{{ $financeShort($finance[$card['key']]) }}</strong></div>
            <p>{{ $card['help'] }}</p>
        </article>
    @endforeach
</section>
<div class="ad-financial-grid">
    <section class="ad-panel ad-revenue-panel" aria-labelledby="owner-revenue-title">
        <div class="ad-panel-header"><div><h2 id="owner-revenue-title">Earnings & commission</h2><p>Your restaurant’s settlement totals by order date.</p></div><span class="ad-period-tag">{{ $periodLabel }}</span></div>
        @include('admin::pages.dashboard.chart', ['chartId' => 'owner-finance', 'chartTitle' => 'Restaurant earnings, commission fees and payouts', 'chartUnit' => $finance['timeline']['unit'], 'points' => $finance['timeline']['points'], 'series' => $financialSeries, 'chartCurrency' => ['code' => $financeCurrency, 'symbol' => $finance['symbol'], 'decimals' => $finance['decimals']]])
        <div class="ad-revenue-footer">
            <div><span>Gross commission</span><strong title="{{ $financeFormat($finance['gross']) }}">{{ $financeShort($finance['gross']) }}</strong></div>
            <div><span>Commission reversed</span><strong title="{{ $financeFormat($finance['reversed']) }}">{{ $financeShort($finance['reversed']) }}</strong></div>
            <div><span>Commissioned orders</span><strong>{{ number_format($finance['records']) }}</strong></div>
        </div>
    </section>
    <section class="ad-panel ad-payout-panel" aria-labelledby="owner-payout-title">
        <div class="ad-panel-header"><div><p class="ad-eyebrow">SETTLEMENT SNAPSHOT</p><h2 id="owner-payout-title">Your payouts</h2><p>Current balances for the selected orders</p></div><span class="ad-payout-icon">@include('admin::pages.dashboard.icon', ['name' => 'refund'])</span></div>
        <div class="ad-payout-total"><span>Remaining payable</span><strong title="{{ $financeFormat($finance['outstanding']) }}">{{ $financeShort($finance['outstanding']) }}</strong><p>Net earnings less recorded payments, per order.</p></div>
        <div class="ad-settlement-progress"><div><strong>{{ (float) $finance['payable'] > 0 ? $finance['paidPercent'].'% covered' : 'No payable balance' }}</strong><span>of net earnings</span></div><div class="ad-settlement-track"><span style="width:{{ $finance['paidPercent'] }}%"></span></div></div>
        <dl class="ad-payout-details">
            <div><dt><i class="is-green"></i>Payouts received</dt><dd>{{ $financeFormat($finance['paid']) }}</dd></div>
            <div><dt><i class="is-blue"></i>Net earnings</dt><dd>{{ $financeFormat($finance['payable']) }}</dd></div>
            <div><dt><i class="is-amber"></i>On hold · unpaid</dt><dd>{{ $financeFormat($finance['states']->get('on_hold')?->outstanding ?? 0) }}</dd></div>
            @if((float) $finance['recovery'] > 0)
                <div class="ad-recovery"><dt><i class="is-red"></i>Recovery due</dt><dd>{{ $financeFormat($finance['recovery']) }}</dd></div>
            @endif
        </dl>
        @if($canViewPayouts)<a class="ad-panel-link" href="{{ $ownerPayoutsUrl }}">View your payouts</a>@endif
    </section>
</div>
<p class="ad-finance-basis">Based on commission records for your restaurant’s orders placed in the selected period, in {{ $financeCurrency }} only. Earnings include refund adjustments. Payouts reflect current recorded settlements for those orders, grouped by order date.</p>

<section class="ad-panel ad-payout-records" id="dashboard-payouts">
    <div class="ad-panel-header"><div><p class="ad-eyebrow">YOUR SETTLEMENTS</p><h2>Recent commission & payout details</h2><p>{{ $periodLabel }} · {{ $financeCurrency }}</p></div>@if($canViewPayouts)<a class="ad-button ad-button-secondary" href="{{ $ownerPayoutsUrl }}">View all payouts</a>@endif</div>
    <div class="ad-table-scroll">
        <table>
            <thead><tr><th>Order</th><th>Commission</th><th>Net earnings</th><th>Paid amount</th><th>Status</th><th>Recorded payout date</th>@if($canViewSettlement)<th><span class="ad-sr-only">View settlement</span></th>@endif</tr></thead>
            <tbody>
                @forelse($finance['recent'] as $commission)
                    <tr>
                        <td><strong>@include('admin::pages.dashboard.reference-link', ['reference' => $commission->order?->order_number ?? 'Order unavailable', 'routeName' => 'admin.orders.show', 'recordId' => $commission->order?->id])</strong><span class="ad-table-note">{{ rtrim(rtrim($commission->commission_percentage, '0'), '.') }}% commission</span></td>
                        @foreach([$commission->effective_commission, $commission->final_payable_amount, $commission->paid_amount] as $amount)<td class="ad-money" title="{{ $financeFormat($amount) }}">{{ $financeShort($amount) }}</td>@endforeach
                        <td><span class="ad-badge {{ ['processed' => 'is-green', 'pending' => 'is-neutral', 'on_hold' => 'is-amber', 'cancelled' => 'is-red', 'failed' => 'is-red'][$commission->status] ?? 'is-neutral' }}">{{ ucwords(str_replace('_', ' ', $commission->status)) }}</span></td>
                        <td>{{ $commission->processed_at?->timezone($filters->timezone)->format('M j, Y') ?? 'Not recorded' }}</td>
                        @if($canViewSettlement)<td><a class="ad-order-link" href="{{ route('admin.order-commissions.show', $commission->id) }}" aria-label="View payout for {{ $commission->order?->order_number }}">@include('admin::pages.dashboard.icon', ['name' => 'arrow'])</a></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canViewSettlement ? 7 : 6 }}"><div class="ad-empty"><strong>No commission or payout records in this period</strong><p>Try another date range or currency.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
