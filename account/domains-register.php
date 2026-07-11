<?php
declare(strict_types=1);
$ab_account_page = 'domains-register';
$ab_account_title = 'Register domain';
$ab_account_crumb = [['label' => 'Domains', 'href' => 'domains'], ['label' => 'Register']];
require __DIR__ . '/_init.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require __DIR__ . '/_layout_start.php';

$tldChips = [
    ['.com', 'from $12.99'],
    ['.net', 'from $13.99'],
    ['.org', 'from $12.99'],
    ['.io', 'from $39.99'],
    ['.co', 'from $24.99'],
    ['.dev', 'from $14.99'],
    ['.xyz', 'from $2.99'],
];
?>

                <div class="mb-8 sm:mb-10 -mx-1">
                    <!-- Search band -->
                    <section class="relative overflow-hidden border border-neutral-200 dark:border-dark-border"
                        style="background-image: url('../images/earth.jpg'); background-size: cover; background-position: center;">
                        <div class="absolute inset-0 bg-gradient-to-b from-neutral-950/70 via-neutral-950/55 to-neutral-950/80"></div>

                        <div class="relative z-10 px-4 sm:px-6 lg:px-8 pt-8 sm:pt-10 pb-10 sm:pb-12">
                            <div class="flex flex-wrap items-center gap-2 mb-4">
                                <span class="inline-flex font-fancy font-bold text-[9px] sm:text-[10px] tracking-widest uppercase bg-black/40 backdrop-blur-md text-olive-200 px-3 py-1.5 rounded-full border border-white/10">
                                    Domain search
                                </span>
                            </div>

                            <h2 class="font-fancy font-light text-2xl sm:text-3xl lg:text-4xl text-white tracking-tight leading-tight max-w-xl">
                                Find your perfect
                                <span class="font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-olive-100 via-white to-olive-200"> domain</span>
                            </h2>
                            <p class="mt-2 text-sm text-white/65 max-w-lg leading-relaxed">
                                Search a name — we’ll show every matching extension you can buy.
                            </p>

                            <div class="mt-6 sm:mt-8 w-full bg-white/95 dark:bg-dark-surface/95 backdrop-blur-md border border-white/25 dark:border-dark-border shadow-2xl px-4 sm:px-6 lg:px-8 py-5 sm:py-6">
                                <form id="panel-domain-form"
                                    class="flex flex-col sm:flex-row sm:items-stretch gap-0 bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border overflow-hidden"
                                    onsubmit="return panelDomainSearch(event)"
                                    role="search"
                                    aria-label="Domain name search">
                                    <label class="sr-only" for="panel-domain-q">Search for a domain name</label>
                                    <div class="flex-1 flex items-center min-w-0 px-3.5 sm:px-5">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-neutral-400 shrink-0 mr-2.5 sm:mr-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z"/>
                                        </svg>
                                        <span class="text-neutral-400 text-sm sm:text-base shrink-0 mr-1.5 select-none hidden min-[380px]:inline" aria-hidden="true">www.</span>
                                        <input id="panel-domain-q" name="q" type="search" required autocomplete="off" spellcheck="false"
                                            placeholder="Type a domain — e.g. yourbrand.com"
                                            enterkeyhint="search"
                                            class="w-full min-w-0 bg-transparent text-sm sm:text-base md:text-lg text-neutral-900 dark:text-white placeholder:text-neutral-400 focus:outline-none py-3.5 sm:py-4 font-medium">
                                    </div>
                                    <button type="submit" id="panel-domain-btn"
                                        class="shrink-0 bg-olive-900 hover:bg-olive-800 dark:bg-olive-100 dark:hover:bg-white text-white dark:text-olive-950 px-6 sm:px-8 md:px-10 py-3.5 sm:py-4 font-fancy font-bold text-xs sm:text-sm tracking-wide transition-colors flex items-center justify-center gap-2">
                                        <span id="panel-domain-btn-label">Search</span>
                                        <span class="text-sm opacity-80" aria-hidden="true">→</span>
                                    </button>
                                </form>

                                <div class="mt-3.5 flex flex-wrap items-center justify-center gap-2 sm:gap-2.5">
                                    <span class="text-[10px] uppercase tracking-wider font-semibold text-neutral-400 mr-0.5">Popular</span>
                                    <?php foreach ($tldChips as [$tldChip, $tldPrice]): ?>
                                    <button type="button"
                                        onclick="document.getElementById('panel-domain-q').value = (document.getElementById('panel-domain-q').value.split('.')[0] || 'yourbrand') + '<?= $tldChip ?>'; panelDomainSearch()"
                                        class="group inline-flex items-center gap-1.5 text-[11px] font-bold text-neutral-700 dark:text-neutral-200 bg-neutral-100 dark:bg-dark hover:bg-olive-100 dark:hover:bg-olive-900/40 border border-neutral-200 dark:border-dark-border hover:border-olive-300 dark:hover:border-olive-700 px-2.5 py-1.5 transition-colors">
                                        <span><?= $tldChip ?></span>
                                        <span class="text-[9px] font-semibold text-neutral-400 group-hover:text-olive-700 dark:group-hover:text-olive-300 normal-case tracking-normal"><?= $tldPrice ?></span>
                                    </button>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Results: exact + more options -->
                                <div id="panel-domain-results" class="hidden mt-4 space-y-3">
                                    <div class="bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border">
                                        <div class="px-3 sm:px-4 py-2.5 border-b border-neutral-100 dark:border-dark-border flex items-center justify-between gap-2">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Your search</p>
                                            <a href="cart" data-cart-open class="text-[11px] font-bold text-olive-700 dark:text-olive-300 hover:underline">View cart →</a>
                                        </div>
                                        <ul id="panel-domain-exact" class="divide-y divide-neutral-100 dark:divide-dark-border"></ul>
                                    </div>

                                    <div id="panel-domain-more-wrap" class="hidden bg-neutral-50 dark:bg-dark border border-neutral-200 dark:border-dark-border max-h-[min(50vh,22rem)] overflow-y-auto">
                                        <div class="px-3 sm:px-4 py-2.5 border-b border-neutral-100 dark:border-dark-border sticky top-0 bg-neutral-50 dark:bg-dark z-10">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">More options you can go for</p>
                                            <p class="text-[10px] text-neutral-400 mt-0.5">Same name, other extensions — pick any available one.</p>
                                        </div>
                                        <ul id="panel-domain-more" class="divide-y divide-neutral-100 dark:divide-dark-border"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Compact extras only -->
                    <section class="mt-6 sm:mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="relative overflow-hidden border border-neutral-200 dark:border-dark-border min-h-[140px]">
                            <img src="../images/network.jpg" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-black/20"></div>
                            <div class="relative z-10 p-4 flex flex-col justify-end h-full min-h-[140px]">
                                <p class="text-sm font-bold text-white">DNS included</p>
                                <p class="text-[11px] text-white/70 mt-0.5">Manage records after purchase.</p>
                            </div>
                        </div>
                        <div class="relative overflow-hidden border border-neutral-200 dark:border-dark-border min-h-[140px]">
                            <img src="../images/security.jpg" alt="" class="absolute inset-0 w-full h-full object-cover" loading="lazy">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-black/20"></div>
                            <div class="relative z-10 p-4 flex flex-col justify-end h-full min-h-[140px]">
                                <p class="text-sm font-bold text-white">Free SSL with hosting</p>
                                <p class="text-[11px] text-white/70 mt-0.5">Bundle a plan at checkout.</p>
                            </div>
                        </div>
                        <a href="domains-transfer" class="relative overflow-hidden border border-neutral-200 dark:border-dark-border min-h-[140px] group">
                            <img src="../images/circuit.jpg" alt="" class="absolute inset-0 w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-black/20"></div>
                            <div class="relative z-10 p-4 flex flex-col justify-end h-full min-h-[140px]">
                                <p class="text-sm font-bold text-white">Already own a domain?</p>
                                <p class="text-[11px] text-olive-200 mt-0.5 font-semibold">Transfer it →</p>
                            </div>
                        </a>
                    </section>
                </div>

                <script>
                function moneyUSD(n) {
                    return '$' + (Number(n) || 0).toFixed(2);
                }

                function addDomainToCart(row, addBtn) {
                    addBtn.disabled = true;
                    addBtn.textContent = 'Adding…';
                    const payload = {
                        type: 'domain',
                        domain: row.domain,
                        price: row.price,
                        premium: !!row.premium
                    };
                    const done = (d) => {
                        addBtn.disabled = false;
                        addBtn.textContent = (d && d.ok) ? 'Added' : 'Add to cart';
                        if (d && d.ok) {
                            if (window.AbCartDrawer) AbCartDrawer.setBadges(d.count);
                        } else if (window.AbAlert) {
                            AbAlert.error((d && d.error) || 'Failed');
                        }
                    };
                    if (window.AbCartDrawer && typeof AbCartDrawer.add === 'function') {
                        AbCartDrawer.add(payload).then(done);
                    } else {
                        fetch('../api/cart', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(payload)
                        })
                            .then(r => r.json())
                            .then(done)
                            .catch(() => {
                                addBtn.disabled = false;
                                addBtn.textContent = 'Add to cart';
                                if (window.AbAlert) AbAlert.error('Network error');
                            });
                    }
                }

                function renderDomainRow(row, highlight) {
                    const li = document.createElement('li');
                    li.className = 'px-3 sm:px-4 py-3 flex flex-wrap items-center justify-between gap-2' +
                        (highlight ? ' bg-olive-50/80 dark:bg-olive-900/20' : '');

                    const left = document.createElement('div');
                    left.className = 'min-w-0 flex items-center gap-2';
                    const tldBadge = '<span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">.' +
                        String(row.tld || '').replace(/^\./, '') + '</span>';
                    left.innerHTML =
                        '<div class="min-w-0">' +
                        '<p class="font-semibold text-sm text-neutral-900 dark:text-white truncate">' +
                        row.domain +
                        (row.premium ? ' <span class="text-[10px] uppercase tracking-wider text-amber-600 font-bold">Premium</span>' : '') +
                        (row.exact ? ' <span class="text-[10px] uppercase tracking-wider text-olive-600 dark:text-olive-300 font-bold">Exact</span>' : '') +
                        '</p>' +
                        '<p class="text-[11px] ' + (row.available ? 'text-emerald-600 dark:text-emerald-400' : 'text-neutral-400') + '">' +
                        (row.available ? 'Available' : 'Taken') +
                        (highlight ? '' : ' · ' + tldBadge) +
                        '</p></div>';

                    const right = document.createElement('div');
                    right.className = 'flex items-center gap-3 shrink-0';
                    if (row.available) {
                        right.innerHTML =
                            '<span class="font-mono text-sm font-bold text-neutral-800 dark:text-neutral-200">' +
                            moneyUSD(row.price) +
                            '<span class="text-[10px] font-sans font-semibold text-neutral-400">/yr</span></span>';
                        const addBtn = document.createElement('button');
                        addBtn.type = 'button';
                        addBtn.className = 'bg-olive-900 dark:bg-olive-100 text-white dark:text-olive-950 text-[10px] font-bold uppercase tracking-wider px-3 py-2 hover:opacity-90';
                        addBtn.textContent = 'Add to cart';
                        addBtn.onclick = function () { addDomainToCart(row, addBtn); };
                        right.appendChild(addBtn);
                    } else {
                        right.innerHTML = '<span class="text-[11px] font-semibold text-neutral-400">Unavailable</span>';
                    }

                    li.appendChild(left);
                    li.appendChild(right);
                    return li;
                }

                function panelDomainSearch(e) {
                    if (e && e.preventDefault) e.preventDefault();
                    const input = document.getElementById('panel-domain-q');
                    const btn = document.getElementById('panel-domain-btn-label');
                    const panel = document.getElementById('panel-domain-results');
                    const exactList = document.getElementById('panel-domain-exact');
                    const moreList = document.getElementById('panel-domain-more');
                    const moreWrap = document.getElementById('panel-domain-more-wrap');
                    if (!input || !exactList || !moreList) return false;

                    const q = (input.value || '').trim();
                    if (q.length < 2) {
                        if (window.AbAlert) AbAlert.error('Enter at least 2 characters.');
                        input.focus();
                        return false;
                    }

                    if (btn) btn.textContent = 'Searching…';
                    fetch('../api/domain-search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                        .then(r => r.json().then(data => ({ ok: r.ok, data })))
                        .then(({ ok, data }) => {
                            if (btn) btn.textContent = 'Search';
                            if (!ok || !data.ok) {
                                if (window.AbAlert) AbAlert.error((data && data.error) || 'Search failed');
                                return;
                            }

                            const results = data.results || [];
                            exactList.innerHTML = '';
                            moreList.innerHTML = '';

                            // Prefer exact flag; else first row as primary
                            let primary = results.find(r => r.exact) || results[0] || null;
                            const others = results.filter(r => primary && r.domain !== primary.domain);

                            if (primary) {
                                exactList.appendChild(renderDomainRow(primary, true));
                            }

                            if (others.length) {
                                others.forEach(row => moreList.appendChild(renderDomainRow(row, false)));
                                if (moreWrap) moreWrap.classList.remove('hidden');
                            } else if (moreWrap) {
                                moreWrap.classList.add('hidden');
                            }

                            if (panel) panel.classList.remove('hidden');
                            try {
                                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                            } catch (_) {}
                        })
                        .catch(() => {
                            if (btn) btn.textContent = 'Search';
                            if (window.AbAlert) AbAlert.error('Network error. Try again.');
                        });
                    return false;
                }
                </script>

<?php require __DIR__ . '/_layout_end.php'; ?>
