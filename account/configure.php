<?php
/**
 * Configure a plan before adding it to cart — mirrors Hostinger's flow: pick
 * billing period, then a domain, then review. This is NOT the payment step —
 * that happens later from the cart (billing.php?from=cart -> invoice.php).
 */
declare(strict_types=1);
$ab_account_page = 'pricing';
$ab_account_title = 'Configure plan';
$ab_account_crumb = [
    ['label' => 'Billing', 'href' => 'billing'],
    ['label' => 'Pricing', 'href' => 'pricing'],
    ['label' => 'Configure'],
];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/services.php';

$slug = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) ($_GET['plan'] ?? ''))) ?? '';
$plan = null;
foreach (ab_fetch_active_plans() as $p) {
    if ((string) $p['slug'] === $slug) {
        $plan = $p;
        break;
    }
}
if (!$plan) {
    ab_flash('error', 'Choose a plan to continue.');
    header('Location: pricing');
    exit;
}

$cyclePrices = [];
foreach (array_keys(ab_plan_cycles()) as $c) {
    $cyclePrices[$c] = ab_plan_cycle_price($plan, $c);
}
$existingDomains = ab_domains_list((int) $customer['id']);

require __DIR__ . '/_layout_start.php';
?>

                <div class="max-w-2xl mx-auto">
                    <!-- Step indicator -->
                    <ol class="flex items-center gap-2 mb-8 text-[11px] font-bold uppercase tracking-wider">
                        <li class="flex items-center gap-2" data-step-tab="1">
                            <span class="step-dot w-6 h-6 rounded-full flex items-center justify-center bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950">1</span>
                            <span class="step-label text-neutral-900 dark:text-white">Billing period</span>
                        </li>
                        <li class="flex-1 h-px bg-neutral-200 dark:bg-dark-border"></li>
                        <li class="flex items-center gap-2" data-step-tab="2">
                            <span class="step-dot w-6 h-6 rounded-full flex items-center justify-center bg-neutral-200 dark:bg-dark-border text-neutral-500">2</span>
                            <span class="step-label text-neutral-400">Domain</span>
                        </li>
                        <li class="flex-1 h-px bg-neutral-200 dark:bg-dark-border"></li>
                        <li class="flex items-center gap-2" data-step-tab="3">
                            <span class="step-dot w-6 h-6 rounded-full flex items-center justify-center bg-neutral-200 dark:bg-dark-border text-neutral-500">3</span>
                            <span class="step-label text-neutral-400">Review</span>
                        </li>
                    </ol>

                    <div class="bg-white dark:bg-dark-card rounded-[10px] shadow-card p-6 sm:p-8">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-olive-600 dark:text-olive-400 mb-1">Configure plan</p>
                        <h2 class="font-fancy font-extrabold text-2xl text-neutral-900 dark:text-white mb-6"><?= ab_h((string) $plan['name']) ?></h2>

                        <!-- Step 1: Billing period -->
                        <div data-step-panel="1">
                            <p class="text-sm text-neutral-500 dark:text-neutral-400 mb-4">How long do you want to pay for?</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mb-6">
                                <?php foreach (['1m', '3m', '6m', '1y', '2y'] as $c):
                                    $info = $cyclePrices[$c];
                                    $perMonth = $info['months'] > 0 ? $info['price'] / $info['months'] : $info['price'];
                                ?>
                                <button type="button" data-cycle-btn="<?= ab_h($c) ?>"
                                    class="cycle-btn border rounded-[8px] p-3 text-left transition-colors <?= $c === '1m' ? 'border-brand-500 bg-brand-50 dark:bg-brand-950/30' : 'border-neutral-200 dark:border-dark-border hover:border-olive-400' ?>">
                                    <span class="block text-sm font-bold text-neutral-900 dark:text-white"><?= ab_h($info['label']) ?></span>
                                    <span class="block text-xs text-neutral-400 mt-0.5"><?= ab_h(ab_money($perMonth, (string) ($plan['currency'] ?? 'USD'))) ?>/mo</span>
                                    <span class="block text-[11px] text-neutral-500 mt-1">Total: <?= ab_h(ab_money($info['price'], (string) ($plan['currency'] ?? 'USD'))) ?></span>
                                </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="flex justify-end">
                                <button type="button" onclick="ckGoStep(2)" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-6 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">Continue →</button>
                            </div>
                        </div>

                        <!-- Step 2: Domain -->
                        <div data-step-panel="2" class="hidden">
                            <p class="text-sm text-neutral-500 dark:text-neutral-400 mb-4">Connect a domain to this hosting plan.</p>
                            <div class="space-y-2 mb-4">
                                <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                                    <input type="radio" name="ck-domain-mode" value="skip" checked class="accent-olive-500" onchange="ckDomainMode('skip')">
                                    I'll connect a domain later
                                </label>
                                <?php if ($existingDomains): ?>
                                <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                                    <input type="radio" name="ck-domain-mode" value="existing" class="accent-olive-500" onchange="ckDomainMode('existing')">
                                    Use an existing domain
                                </label>
                                <?php endif; ?>
                                <label class="flex items-center gap-2 text-sm text-neutral-700 dark:text-neutral-200 cursor-pointer">
                                    <input type="radio" name="ck-domain-mode" value="new" class="accent-olive-500" onchange="ckDomainMode('new')">
                                    Register a new domain
                                </label>
                            </div>

                            <?php if ($existingDomains): ?>
                            <div id="ck-existing-wrap" class="hidden mb-4">
                                <select id="ck-existing-select" class="w-full bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm">
                                    <?php foreach ($existingDomains as $d): ?>
                                    <option value="<?= ab_h((string) $d['domain_name']) ?>"><?= ab_h((string) $d['domain_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <div id="ck-new-wrap" class="hidden mb-4">
                                <div class="flex gap-2">
                                    <input id="ck-domain-search" type="text" placeholder="yourbrand.com"
                                        class="flex-1 bg-[#F4F5F7] dark:bg-dark border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2.5 text-sm">
                                    <button type="button" onclick="ckSearchDomain()" class="bg-neutral-800 dark:bg-white text-white dark:text-neutral-900 font-bold text-xs uppercase px-4 rounded-[5px]">Search</button>
                                </div>
                                <div id="ck-domain-results" class="mt-2 space-y-1.5 text-sm"></div>
                            </div>

                            <div class="flex justify-between">
                                <button type="button" onclick="ckGoStep(1)" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-5 py-3 text-xs font-bold uppercase tracking-wider hover:border-olive-400">← Back</button>
                                <button type="button" onclick="ckGoStep(3)" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-6 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">Continue →</button>
                            </div>
                        </div>

                        <!-- Step 3: Review -->
                        <div data-step-panel="3" class="hidden">
                            <p class="text-sm text-neutral-500 dark:text-neutral-400 mb-4">Review before adding to your cart.</p>
                            <div class="border border-neutral-100 dark:border-dark-border rounded-[8px] divide-y divide-neutral-100 dark:divide-dark-border mb-4 text-sm">
                                <div class="flex justify-between p-3"><span class="text-neutral-400">Plan</span><span class="font-semibold text-neutral-900 dark:text-white"><?= ab_h((string) $plan['name']) ?></span></div>
                                <div class="flex justify-between p-3"><span class="text-neutral-400">Billing period</span><span id="ck-review-cycle" class="font-semibold text-neutral-900 dark:text-white">1 month</span></div>
                                <div class="flex justify-between p-3"><span class="text-neutral-400">Domain</span><span id="ck-review-domain" class="font-semibold text-neutral-900 dark:text-white">Connect later</span></div>
                                <div class="flex justify-between p-3 text-base"><span class="font-bold text-neutral-900 dark:text-white">Total</span><span id="ck-review-total" class="font-mono font-bold text-neutral-900 dark:text-white"></span></div>
                            </div>
                            <p class="text-[11px] text-neutral-400 mb-4">You'll enter payment details and any promo code at the cart/checkout step next.</p>
                            <div class="flex justify-between">
                                <button type="button" onclick="ckGoStep(2)" class="rounded-[5px] border border-neutral-200 dark:border-dark-border px-5 py-3 text-xs font-bold uppercase tracking-wider hover:border-olive-400">← Back</button>
                                <button type="button" id="ck-submit" onclick="ckSubmit()" class="rounded-[5px] bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950 px-6 py-3 text-xs font-bold uppercase tracking-wider hover:opacity-90">Add to cart →</button>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    var CK_PLAN = <?= json_encode(['slug' => (string) $plan['slug'], 'name' => (string) $plan['name'], 'currency' => (string) ($plan['currency'] ?? 'USD')], JSON_UNESCAPED_UNICODE) ?>;
                    var CK_CYCLES = <?= json_encode($cyclePrices, JSON_UNESCAPED_UNICODE) ?>;
                    var ckState = { step: 1, cycle: '1m', domainMode: 'skip', newDomain: null };

                    function ckFormatMoney(amount, currency) {
                        var symbols = { USD: '$', EUR: '€', GBP: '£', NGN: '₦' };
                        var sym = symbols[currency] || (currency + ' ');
                        return sym + (Math.abs(amount - Math.round(amount)) < 0.001 ? amount.toFixed(0) : amount.toFixed(2));
                    }

                    function ckGoStep(step) {
                        ckState.step = step;
                        document.querySelectorAll('[data-step-panel]').forEach(function (el) {
                            el.classList.toggle('hidden', Number(el.dataset.stepPanel) !== step);
                        });
                        document.querySelectorAll('[data-step-tab]').forEach(function (el) {
                            var n = Number(el.dataset.stepTab);
                            var dot = el.querySelector('.step-dot');
                            var label = el.querySelector('.step-label');
                            var active = n <= step;
                            dot.className = 'step-dot w-6 h-6 rounded-full flex items-center justify-center ' + (active ? 'bg-brand-500 text-white dark:bg-brand-100 dark:text-brand-950' : 'bg-neutral-200 dark:bg-dark-border text-neutral-500');
                            label.className = 'step-label ' + (active ? 'text-neutral-900 dark:text-white' : 'text-neutral-400');
                        });
                        if (step === 3) ckUpdateReview();
                    }

                    document.querySelectorAll('[data-cycle-btn]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            ckState.cycle = btn.dataset.cycleBtn;
                            document.querySelectorAll('.cycle-btn').forEach(function (b) {
                                b.className = 'cycle-btn border rounded-[8px] p-3 text-left transition-colors ' + (b === btn ? 'border-brand-500 bg-brand-50 dark:bg-brand-950/30' : 'border-neutral-200 dark:border-dark-border hover:border-olive-400');
                            });
                        });
                    });

                    function ckDomainMode(mode) {
                        ckState.domainMode = mode;
                        var existingWrap = document.getElementById('ck-existing-wrap');
                        var newWrap = document.getElementById('ck-new-wrap');
                        if (existingWrap) existingWrap.classList.toggle('hidden', mode !== 'existing');
                        if (newWrap) newWrap.classList.toggle('hidden', mode !== 'new');
                    }

                    function ckSearchDomain() {
                        var q = document.getElementById('ck-domain-search').value.trim();
                        var results = document.getElementById('ck-domain-results');
                        if (!q) return;
                        results.innerHTML = '<p class="text-xs text-neutral-400">Searching…</p>';
                        fetch('../api/domain-search?q=' + encodeURIComponent(q))
                            .then(function (r) { return r.json(); })
                            .then(function (d) {
                                if (!d || !d.ok) { results.innerHTML = '<p class="text-xs text-red-500">' + ((d && d.error) || 'Search failed') + '</p>'; return; }
                                results.innerHTML = '';
                                d.results.slice(0, 6).forEach(function (r) {
                                    var row = document.createElement('label');
                                    row.className = 'flex items-center justify-between gap-2 border border-neutral-200 dark:border-dark-border rounded-[5px] px-3 py-2 cursor-pointer ' + (!r.available ? 'opacity-40 pointer-events-none' : '');
                                    row.innerHTML = '<span class="flex items-center gap-2"><input type="radio" name="ck-domain-pick" class="accent-olive-500"> ' + r.domain + '</span><span class="font-mono text-xs">' + (r.available ? ckFormatMoney(r.price, 'USD') + '/yr' : 'Taken') + '</span>';
                                    var radio = row.querySelector('input');
                                    radio.addEventListener('change', function () { ckState.newDomain = r; });
                                    results.appendChild(row);
                                });
                            })
                            .catch(function () { results.innerHTML = '<p class="text-xs text-red-500">Network error</p>'; });
                    }

                    function ckUpdateReview() {
                        var info = CK_CYCLES[ckState.cycle];
                        document.getElementById('ck-review-cycle').textContent = info.label;
                        var domainLabel = 'Connect later';
                        var total = info.price;
                        if (ckState.domainMode === 'existing') {
                            var sel = document.getElementById('ck-existing-select');
                            domainLabel = sel ? sel.value : 'Existing domain';
                        } else if (ckState.domainMode === 'new' && ckState.newDomain) {
                            domainLabel = ckState.newDomain.domain + ' (new)';
                            total += ckState.newDomain.price;
                        }
                        document.getElementById('ck-review-domain').textContent = domainLabel;
                        document.getElementById('ck-review-total').textContent = ckFormatMoney(total, CK_PLAN.currency);
                    }

                    function ckSubmit() {
                        var btn = document.getElementById('ck-submit');
                        btn.disabled = true;
                        btn.textContent = 'Adding…';

                        var domainForPlan = '';
                        if (ckState.domainMode === 'existing') {
                            var sel = document.getElementById('ck-existing-select');
                            domainForPlan = sel ? sel.value : '';
                        } else if (ckState.domainMode === 'new' && ckState.newDomain) {
                            domainForPlan = ckState.newDomain.domain;
                        }

                        function addPlan() {
                            return fetch('../api/cart', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({ type: 'plan', slug: CK_PLAN.slug, cycle: ckState.cycle, domain: domainForPlan })
                            }).then(function (r) { return r.json(); });
                        }

                        var chain;
                        if (ckState.domainMode === 'new' && ckState.newDomain) {
                            chain = fetch('../api/cart', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                                body: JSON.stringify({ type: 'domain', domain: ckState.newDomain.domain, price: ckState.newDomain.price, premium: ckState.newDomain.premium })
                            }).then(function (r) { return r.json(); }).then(function () { return addPlan(); });
                        } else {
                            chain = addPlan();
                        }

                        chain.then(function (d) {
                            if (d && d.ok) {
                                window.location.href = 'cart';
                            } else {
                                if (window.AbAlert) AbAlert.error((d && d.error) || 'Could not add plan');
                                btn.disabled = false;
                                btn.textContent = 'Add to cart →';
                            }
                        }).catch(function () {
                            if (window.AbAlert) AbAlert.error('Network error');
                            btn.disabled = false;
                            btn.textContent = 'Add to cart →';
                        });
                    }
                </script>

<?php require __DIR__ . '/_layout_end.php'; ?>
