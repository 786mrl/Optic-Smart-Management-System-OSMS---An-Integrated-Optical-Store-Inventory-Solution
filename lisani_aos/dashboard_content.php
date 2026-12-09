<?php
// This file is included by index.php, REPLACING the static "Dashboard" placeholder
// <div class="menu-section" data-section="dashboard" ...> entirely — same pattern as
// transaction_content.php / logistic_content.php. Own IIFE, own scope.
// No tabs (removed 12 Okt 2026) — this is just the Finance Report, full stop.
?>
<div class="menu-section" data-section="dashboard" style="display:flex;">
<div class="card" style="width:100%;">

  <!-- ===================== Finance Report ===================== -->
  <div id="reportFinancePane">

    <details class="card rpt-collapsible">
      <summary class="empty-title" style="text-align:left; cursor:pointer;">Filter</summary>
      <div class="rpt-toolbar">
        <div class="rpt-toolbar-fields">
          <div class="form-group">
            <div class="label">From</div>
            <input type="date" class="input" id="rptDateFrom">
          </div>
          <div class="form-group">
            <div class="label">To</div>
            <input type="date" class="input" id="rptDateTo">
          </div>
          <div class="form-group">
            <div class="label">Activity Code</div>
            <select class="select" id="rptActivityFilter">
              <option value="">All Activity Codes</option>
            </select>
          </div>
        </div>
        <div class="rpt-toolbar-actions">
          <button type="button" class="btn btn-secondary" id="rptApplyFilter">Apply</button>
          <button type="button" class="btn btn-secondary" id="rptClearFilter">Clear</button>
          <button type="button" class="btn btn-secondary" id="rptExportCsv">Export CSV</button>
        </div>
      </div>
    </details>

    <details class="card rpt-collapsible">
      <summary class="empty-title" style="text-align:left; cursor:pointer;">Ledger</summary>

      <!-- Ledger view filter (client-side only, 9 Des 2026): no new toolbar
           row — each relevant <th> below is itself clickable and opens a
           fly-out popover anchored under it (see rptHeadPopover + the
           th[data-rpt-filter-col] click handler). Date gets a range+sort
           popover; Type/Account/Category/Notes each get a checklist popover
           built from that column's distinct values in the current ledger.
           Nothing here touches the server — it only reorders/hides rows
           already in window._rptLastLedger (see prepareLedgerView() below). -->
      <div class="table-wrapper">
        <table class="table" id="rptLedgerTable">
          <thead>
            <tr>
              <th class="rpt-th-filter" data-rpt-filter-col="date">Date <span class="rpt-th-caret">▾</span></th>
              <th class="rpt-th-filter" data-rpt-filter-col="type">Type <span class="rpt-th-caret">▾</span></th>
              <th class="rpt-th-filter" data-rpt-filter-col="account">Account <span class="rpt-th-caret">▾</span></th>
              <th>Description</th>
              <th class="rpt-th-filter" data-rpt-filter-col="category">Category <span class="rpt-th-caret">▾</span></th>
              <th>Amount (IDR)</th><th>Running Balance</th>
              <th class="rpt-th-filter" data-rpt-filter-col="notes">Notes <span class="rpt-th-caret">▾</span></th>
            </tr>
          </thead>
          <tbody id="rptLedgerBody">
            <tr><td colspan="8" class="empty-sub">Loading...</td></tr>
          </tbody>
          <tfoot id="rptLedgerFoot"></tfoot>
        </table>
      </div>

      <!-- Single shared fly window, centered on screen (modal-style, not
           anchored under the header — user asked for a fixed center
           position, not "wherever"), repopulated with whichever column's
           content was clicked (date range+sort, or a checklist) — one
           element reused for all 5 columns rather than 5 separate modals. -->
      <div id="rptHeadPopoverBackdrop" class="rpt-head-popover-backdrop hidden">
        <div id="rptHeadPopover" class="rpt-head-popover">
          <div id="rptHeadPopoverTitle" class="rpt-head-popover-title"></div>
          <div id="rptHeadPopoverBody"></div>
          <div class="rpt-head-popover-actions">
            <!-- Only shown for the 4 checklist columns (Type/Account/
                 Category/Notes) — hidden for Date, which has no checklist.
                 Label itself swaps between "Select All" / "Unselect All"
                 depending on current checkbox state, see
                 updatePopoverToggleAllLabel(). -->
            <button type="button" class="btn btn-secondary hidden" id="rptHeadPopoverToggleAll"></button>
            <span style="flex:1 1 auto;"></span>
            <button type="button" class="btn btn-secondary" id="rptHeadPopoverClear">Clear</button>
            <button type="button" class="btn btn-primary" id="rptHeadPopoverApply">Apply</button>
          </div>
        </div>
      </div>
    </details>

    <details class="card rpt-collapsible" data-rpt-accordion>
      <summary class="empty-title" style="text-align:left; cursor:pointer;">Totals</summary>
      <div class="rpt-summary-grid" id="rptTotalsGrid">
        <div class="empty-sub">Loading...</div>
      </div>
    </details>

    <details class="card rpt-collapsible" data-rpt-accordion>
      <summary class="empty-title" style="text-align:left; cursor:pointer;">Bank Accounts</summary>
      <div class="rpt-summary-grid" id="rptAccountsGrid">
        <div class="empty-sub">Loading...</div>
      </div>
    </details>

    <div class="rpt-charts-grid">
      <div class="card rpt-chart-card">
        <div class="empty-title" style="text-align:left;">Inflow vs Outflow per Month</div>
        <canvas id="rptChartMonthly" height="220"></canvas>
      </div>
      <div class="card rpt-chart-card">
        <div class="empty-title" style="text-align:left;">Cumulative Balance</div>
        <canvas id="rptChartCumulative" height="220"></canvas>
      </div>
      <div class="card rpt-chart-card">
        <div class="empty-title" style="text-align:left;">Balance by Account</div>
        <canvas id="rptChartAccounts" height="220"></canvas>
      </div>
    </div>

    <div class="card" style="margin-top:var(--space-3);">
      <div class="empty-title" style="text-align:left;">Accounts Payable / Receivable Snapshot</div>
      <div id="rptReceivables" class="rpt-receivables">
        <div class="empty-sub">Loading...</div>
      </div>
    </div>

  </div>

</div>
</div>

<!-- Detail panel for a "Customer Credit Balance" ledger row — shows how
     that credit source's money currently sits (still fully available, or
     applied to one or more later invoices), instead of two extra visible
     ledger rows per application (user, 8 Nov 2026). -->
<div id="rptCreditDetailOverlay" class="hidden">
  <div id="rptCreditDetailPanel">
    <h3 id="rptCreditDetailTitle">Customer Credit Balance</h3>
    <div id="rptCreditDetailBody"></div>
    <button type="button" class="btn btn-secondary rpt-cd-close" id="rptCreditDetailClose">Close</button>
  </div>
</div>

<style>
  /* ---- Containment: the report must never make the PAGE scroll sideways.
     Only .table-wrapper (tables) may scroll horizontally. ---- */
  .menu-section[data-section="dashboard"] { min-width:0; max-width:100%; }
  .menu-section[data-section="dashboard"] > .card {
    box-sizing:border-box; max-width:100%; min-width:0;
    overflow-x:clip; /* safety net: anything that still leaks is clipped, never widens the page */
  }
  #reportFinancePane { min-width:0; max-width:100%; }
  #reportFinancePane .card { box-sizing:border-box; max-width:100%; min-width:0; }

  .rpt-toolbar { display:flex; flex-direction:column; gap:var(--space-2); margin:var(--space-3) 0; }
  .rpt-toolbar-fields { display:flex; flex-wrap:wrap; gap:var(--space-2); align-items:flex-end; }
  .rpt-toolbar-fields .form-group { flex:1 1 140px; min-width:0; }
  .rpt-toolbar-fields .input, .rpt-toolbar-fields .select { width:100%; min-width:0; box-sizing:border-box; }
  .rpt-toolbar-actions { display:flex; flex-wrap:wrap; gap:var(--space-2); }

  .rpt-collapsible { margin-bottom:var(--space-3); }
  .rpt-collapsible summary { margin-bottom:var(--space-2); list-style:none; }
  .rpt-collapsible summary::-webkit-details-marker { display:none; }
  .rpt-collapsible summary::before { content:'▾ '; }
  .rpt-collapsible:not([open]) summary::before { content:'▸ '; }

  /* min(Npx,100%) = a grid column can never be wider than its container */
  .rpt-summary-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(180px,100%),1fr)); gap:var(--space-2); }
  .rpt-summary-card { background:var(--surface-2,#1a1a1a); border-radius:var(--radius-md,10px); padding:var(--space-3); min-width:0; overflow-wrap:anywhere; }
  .rpt-summary-card .rpt-summary-label { font-size:12px; opacity:.7; margin-bottom:4px; }
  .rpt-summary-card .rpt-summary-value { font-size:20px; font-weight:600; }
  .rpt-summary-card.positive .rpt-summary-value { color:var(--success,#2ecc71); }
  .rpt-summary-card.negative .rpt-summary-value { color:var(--danger,#e74c3c); }
  /* Ledger amounts: inflow green, outflow / negative balance red (shown in parentheses, no minus sign). */
  #rptLedgerTable .rpt-amt-in  { color:var(--success,#2ecc71); }
  #rptLedgerTable .rpt-amt-out { color:var(--danger,#e74c3c); }
  #rptLedgerTable tfoot .rpt-ledger-total-row td { border-top:2px solid var(--border,#333); font-weight:600; }
  /* Credit-balance row pairs (same group_id — "remaining" + "used" split of
     one transaction) are tinted together with no border between them, so
     they read as one connected block instead of two unrelated rows. */
  #rptLedgerTable .rpt-ledger-grouped td { background:var(--surface-2,#1a1a1a); }
  #rptLedgerTable .rpt-ledger-grouped-start td { border-top:1px dashed var(--border,#333); }
  #rptLedgerTable .rpt-ledger-grouped-cont td { border-top:none; }
  .rpt-ledger-note { font-size:12px; opacity:.8; font-style:italic; }

  /* Ledger header filter (client-side only, 9 Des 2026) — a <th> you can
     click to open rptHeadPopover under it. .rpt-th-active marks a column
     whose filter currently hides/reorders something, so it's visible at a
     glance which columns are filtered without opening every popover. */
  .rpt-th-filter { cursor:pointer; user-select:none; white-space:nowrap; }
  .rpt-th-filter:hover { background:var(--surface-2,#1a1a1a); }
  .rpt-th-caret { font-size:10px; opacity:.6; margin-left:2px; }
  .rpt-th-filter.rpt-th-active { color:var(--success,#2ecc71); }
  .rpt-th-filter.rpt-th-active .rpt-th-caret { opacity:1; }

  /* Fly window is centered on screen, not anchored to the clicked <th>
     (user request, 9 Des 2026) — same fixed-overlay + flex-center pattern
     as the existing .modal-overlay>.modal component (see theme.css), kept
     as its own rpt-* class only because it needs the narrower width/no-dim
     look of a small filter popup rather than a full modal. */
  .rpt-head-popover-backdrop {
    position:fixed; inset:0; z-index:100; background:rgba(0,0,0,.45);
    display:flex; align-items:center; justify-content:center;
  }
  .rpt-head-popover-backdrop.hidden { display:none; }
  .rpt-head-popover {
    min-width:240px; max-width:320px; width:90%;
    background:var(--surface-2,#1a1a1a); border:1px solid var(--border,#333);
    border-radius:8px; box-shadow:0 10px 30px rgba(0,0,0,.5); padding:14px;
  }
  .rpt-head-popover-title { font-weight:600; margin-bottom:10px; }
  .rpt-head-popover-list { max-height:240px; overflow-y:auto; display:flex; flex-direction:column; gap:4px; }
  .rpt-head-popover-list label { display:flex; align-items:center; gap:6px; font-size:13px; cursor:pointer; }
  .rpt-head-popover-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:10px; }
  .rpt-head-popover .form-group { margin-bottom:8px; }
  /* Description column's second line — the transaction's own free-text note. */
  .rpt-desc-note { font-size:12px; opacity:.7; }
  /* Description label opens its proof file in a new tab when the row has one
     (user request, 20 Nov 2026) — see renderLedger()'s descHtml. */
  .rpt-desc-link { cursor:pointer; text-decoration:underline; text-decoration-style:dotted; text-underline-offset:2px; }
  .rpt-desc-link:hover { opacity:.85; }
  /* A "Customer Credit Balance" row (source=invoice_payment_credit) opens a
     detail panel on click — see renderLedger()/openCreditDetail(). The dark
     group background already marks it visually (user, 8 Nov 2026: that's
     enough, no extra styling needed); cursor:pointer is the only addition. */
  #rptLedgerTable .rpt-ledger-clickable { cursor:pointer; }
  /* Reference chip on a refund row, linking back to its originating
     "Customer Credit Balance" row (user, 8 Nov 2026). */
  .rpt-credit-ref-chip {
    display:inline-block; font-size:11px; opacity:.85; cursor:pointer;
    border:1px solid var(--border,#333); border-radius:4px; padding:1px 6px;
    margin-top:2px;
  }
  .rpt-credit-ref-chip:hover { opacity:1; border-color:var(--success,#2ecc71); }
  /* Bank Fee row (always rendered directly below its refund row, see
     get_finance_report.php's ref_id suffix) — the whole row is clickable
     to scroll to + flash its refund row above (user, 8 Nov 2026). Reuses
     .rpt-ledger-clickable for the cursor; the chip inside it is purely a
     visual label (click bubbles up to the row either way). */
  .rpt-fee-ref-chip {
    display:inline-block; font-size:11px; opacity:.85;
    border:1px solid var(--border,#333); border-radius:4px; padding:1px 6px;
    margin-top:2px;
  }
  #rptLedgerTable tr:hover .rpt-fee-ref-chip { opacity:1; border-color:var(--success,#2ecc71); }
  /* Flash animation on the target refund row when its Bank Fee row is
     clicked — a couple of soft pulses so it's unmistakable which row the
     fee belongs to, then settles back to normal (user, 8 Nov 2026: "...buat
     dia bisa diklik dan menunjukkan ke baris mana bank fee itu berhubungan
     (dibuat ada animasi begitu)"). */
  @keyframes rptLedgerFlash {
    0%, 100% { background:transparent; }
    25%, 75% { background:rgba(46,204,113,.28); }
    50%      { background:rgba(46,204,113,.12); }
  }
  #rptLedgerTable .rpt-ledger-flash td { animation:rptLedgerFlash 1.4s ease-in-out; }
  #rptCreditDetailOverlay {
    position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:1000;
    display:flex; align-items:center; justify-content:center; padding:var(--space-3);
  }
  #rptCreditDetailOverlay.hidden { display:none; }
  #rptCreditDetailPanel {
    background:var(--surface,#161616); border:1px solid var(--border,#333); border-radius:8px;
    max-width:560px; width:100%; max-height:80vh; overflow-y:auto; padding:var(--space-3);
  }
  #rptCreditDetailPanel h3 { margin:0 0 var(--space-2); font-size:16px; }
  #rptCreditDetailPanel .rpt-cd-row {
    display:flex; justify-content:space-between; gap:var(--space-2);
    padding:8px 0; border-bottom:1px solid var(--border,#2a2a2a);
  }
  #rptCreditDetailPanel .rpt-cd-row:last-child { border-bottom:none; }
  #rptCreditDetailPanel .rpt-cd-sub { font-size:12px; opacity:.7; }
  /* "Original amount" (context, muted) vs "Remaining now" (the figure that
     matters — bold + the same green used for inflow amounts elsewhere in
     this report) need to read as clearly different rows (user, 8 Nov 2026:
     "biar nggak bingung lihatnya"). */
  #rptCreditDetailPanel .rpt-cd-original { opacity:.65; font-size:13px; }
  #rptCreditDetailPanel .rpt-cd-highlight { font-weight:700; }
  #rptCreditDetailPanel .rpt-cd-highlight .rpt-cd-amount { color:var(--success,#2ecc71); font-size:17px; }
  #rptCreditDetailPanel .rpt-cd-close {
    display:block; margin:var(--space-3) auto 0; width:auto; min-width:120px;
    text-align:center;
  }

  /* Chart.js needs a position:relative parent with min-width:0, otherwise the
     canvas keeps its old (wide) size and drags the whole page wider. */
  .rpt-charts-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(300px,100%),1fr)); gap:var(--space-3); }
  .rpt-chart-card { padding:var(--space-3); position:relative; min-width:0; overflow:hidden; }
  .rpt-chart-card canvas { max-width:100%; }

  .rpt-receivables { display:grid; grid-template-columns:repeat(auto-fit, minmax(min(220px,100%),1fr)); gap:var(--space-2); min-width:0; }

  /* ---- Tables: the ONLY thing allowed to scroll horizontally.
     Applies at every width (not just phones) so a half-screen desktop
     window behaves the same as a tablet. ---- */
  #reportFinancePane .table-wrapper {
    display:block;
    width:100%; max-width:100%; min-width:0; box-sizing:border-box;
    overflow-x:auto;
    -webkit-overflow-scrolling:touch;
  }
  #rptLedgerTable { width:100%; min-width:760px; border-collapse:collapse; }
  .rpt-receivables table { width:100%; min-width:420px; border-collapse:collapse; }

  /* The app theme turns .table into a stacked card list on small screens.
     These tables must stay real tables so the wrapper can scroll them. */
  #rptLedgerTable, .rpt-receivables table { display:table !important; }
  #rptLedgerTable thead, .rpt-receivables table thead { display:table-header-group !important; }
  #rptLedgerTable tbody, .rpt-receivables table tbody { display:table-row-group !important; }
  #rptLedgerTable tfoot { display:table-footer-group !important; }
  #rptLedgerTable tr, .rpt-receivables table tr { display:table-row !important; }
  #rptLedgerTable th, #rptLedgerTable td,
  .rpt-receivables table th, .rpt-receivables table td { display:table-cell !important; }

  #rptLedgerTable th, #rptLedgerTable td,
  .rpt-receivables table th, .rpt-receivables table td { width:auto !important; }

  @media (max-width: 768px) {
    #rptLedgerTable, .rpt-receivables table { white-space:nowrap; }
  }
</style>

<!--
  Chart.js is loaded from our own server, not a CDN: cdnjs.cloudflare.com is
  blocked on this network (confirmed 2 Okt 2026 — see PROJECT_NOTES.md).
  Download chart.umd.min.js (v4.4.4) from a machine with working internet,
  e.g. https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js
  and place it at lisani_aos/assets/vendor/chart.umd.min.js on the server.
-->
<script src="assets/vendor/chart.umd.min.js"></script>
<script>
(function () {
  'use strict';

  // Looked up by credit_source_id when a "Customer Credit Balance" ledger
  // row is clicked — see renderLedger() and openCreditDetail() below.
  var ledgerCreditRows = {};
  // Looked up by refund ref_id when a "Bank Fee" ledger row is clicked, to
  // scroll to + flash its refund row — see renderLedger() below.
  var ledgerRefundRows = {};
  // Looked up by ref_id when a converted-currency Amount cell is clicked
  // (16 Nov 2026) — see renderLedger() and openFxDetail() below.
  var ledgerFxRows = {};
  // Looked up by ref_id when a "disbursement_bank_fee" row's chip/row is
  // clicked, to scroll to + flash its disbursement row — same pattern as
  // ledgerRefundRows/refund_bank_fee (16 Nov 2026).
  var ledgerDisbursementRows = {};

  // Accordion: opening one of the two summary cards (Totals / Bank Accounts)
  // closes the other, instead of both staying open independently.
  document.querySelectorAll('[data-rpt-accordion]').forEach(function (el) {
    el.addEventListener('toggle', function () {
      if (!el.open) return;
      document.querySelectorAll('[data-rpt-accordion]').forEach(function (other) {
        if (other !== el) other.open = false;
      });
    });
  });

  // footer.php dispatches this on every sidebar section switch (confirmed
  // 2 Okt 2026 — see "Each *_content.php is its own IIFE..." comment there),
  // so any section left stale after a show/hide can refresh itself live.
  document.addEventListener('aos:section-shown', function (e) {
    if (e.detail && e.detail.target === 'dashboard') {
      loadFinanceReport();
    }
  });

  // Dashboard is the default section shown on page load (no sidebar click,
  // so no 'aos:section-shown' switch event fires for it) — load immediately.
  loadFinanceReport();

  // Activity Code filter dropdown — loaded once, reuses the same endpoint as
  // Transactions > Activity Code > Preview (list_activity_codes.php), so we
  // don't duplicate field names or add a new endpoint.
  function loadActivityCodeFilter() {
    fetch('ajax/list_activity_codes.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) return;
        var sel = document.getElementById('rptActivityFilter');
        res.data.forEach(function (a) {
          var opt = document.createElement('option');
          opt.value = a.id;
          opt.textContent = a.activity_code + ' \u2014 ' + a.activity_name;
          sel.appendChild(opt);
        });
      })
      .catch(function () { /* filter stays "All" only — non-fatal */ });
  }
  loadActivityCodeFilter();

  function fmtIDR(n) {
    var sign = n < 0 ? '-' : '';
    return sign + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
  }

  // Accounting style for the ledger: negatives in parentheses instead of a minus sign.
  function fmtIDRParen(n) {
    var txt = 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');
    return n < 0 ? '(' + txt + ')' : txt;
  }

  function escapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
  }

  var chartMonthly = null, chartCumulative = null, chartAccounts = null;

  function loadFinanceReport() {
    var from = document.getElementById('rptDateFrom').value;
    var to = document.getElementById('rptDateTo').value;
    var activityId = document.getElementById('rptActivityFilter').value;
    var qs = [];
    if (from) qs.push('date_from=' + encodeURIComponent(from));
    if (to) qs.push('date_to=' + encodeURIComponent(to));
    if (activityId) qs.push('activity_id=' + encodeURIComponent(activityId));

    document.getElementById('rptTotalsGrid').innerHTML = '<div class="empty-sub">Loading...</div>';
    document.getElementById('rptAccountsGrid').innerHTML = '<div class="empty-sub">Loading...</div>';
    document.getElementById('rptLedgerBody').innerHTML = '<tr><td colspan="7" class="empty-sub">Loading...</td></tr>';

    fetch('ajax/get_finance_report.php' + (qs.length ? '?' + qs.join('&') : ''))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          var msg = '<div class="empty-sub">' + escapeHtml(res.message || 'Failed to load report.') + '</div>';
          document.getElementById('rptTotalsGrid').innerHTML = msg;
          document.getElementById('rptAccountsGrid').innerHTML = '';
          return;
        }
        renderReport(res.data);
      })
      .catch(function () {
        var msg = '<div class="empty-sub">Connection error while loading the report.</div>';
        document.getElementById('rptTotalsGrid').innerHTML = msg;
        document.getElementById('rptAccountsGrid').innerHTML = '';
      });
  }

  function renderReport(data) {
    renderSummary(data);
    try {
      renderCharts(data);
    } catch (err) {
      // Chart.js is loaded from a CDN (cdnjs.cloudflare.com) — if the network
      // blocks it, `Chart` is undefined and this throws. Don't let that take
      // down the summary/ledger/receivables below it.
      console.error('Finance report charts failed to render:', err);
      document.querySelectorAll('.rpt-chart-card canvas').forEach(function (c) {
        c.insertAdjacentHTML('afterend', '<div class="empty-sub">Chart library failed to load (blocked network?).</div>');
      });
    }
    renderReceivables(data.receivables);
    window._rptLastLedger = data.ledger; // used by CSV export (raw server order, untouched)
    prepareLedgerView(data.ledger);
  }

  // ---- Ledger view filter/sort (client-side only, 9 Des 2026) ----
  // The server's data.ledger always arrives oldest -> newest (ASC) and that
  // is the ONLY order in which running balance may be accumulated (each
  // row's balance depends on every row before it). So running balance is
  // computed exactly once here, stamped onto each row as row._runningBalance,
  // using a shallow copy so the original window._rptLastLedger (used by CSV
  // export) and the array `data.ledger` itself are never mutated. Every
  // filter/sort/re-render after this point only changes which rows are
  // shown and in what order — never recomputes the balance.
  var ledgerWithBalance = [];

  function prepareLedgerView(ledger) {
    var running = 0;
    ledgerWithBalance = ledger.map(function (row) {
      running += row.type === 'inflow' ? row.amount : -row.amount;
      var copy = {};
      for (var k in row) if (Object.prototype.hasOwnProperty.call(row, k)) copy[k] = row[k];
      copy._runningBalance = running;
      return copy;
    });
    // Drop checklist state for values that no longer exist in this load
    // (e.g. after a new date-range Apply from the Filter card changes which
    // categories/accounts exist at all) so a stale, invisible filter can't
    // silently keep hiding rows.
    ['type', 'account', 'category', 'notes'].forEach(function (col) {
      var values = distinctColumnValues(col, ledgerWithBalance);
      Object.keys(ledgerColumnState[col]).forEach(function (v) {
        if (values.indexOf(v) === -1) delete ledgerColumnState[col][v];
      });
    });
    applyLedgerView();
  }

  // Per-column filter/sort state, read by applyLedgerView() on every render.
  // date: {from, to, sort} — sort is 'asc' (default, matches server order)
  // or 'desc'. type/account/category/notes: a set of EXCLUDED values (a
  // value present as a key with true means "hide rows with this value").
  // Excluded-set (rather than included-set) means a brand-new value that
  // shows up after a reload is visible by default, not hidden.
  var ledgerColumnState = {
    date: { from: '', to: '', sort: 'asc' },
    type: {}, account: {}, category: {}, notes: {}
  };

  function columnValueOf(col, row) {
    if (col === 'type') return row.type === 'inflow' ? 'INFLOW' : 'OUTFLOW';
    if (col === 'account') return row.bank ? (row.bank + (row.account_no ? ' \u00b7 ' + row.account_no : '')) : '\u2014';
    if (col === 'category') return row.category || '\u2014';
    if (col === 'notes') return row.ledger_note || '\u2014';
    return '';
  }

  function distinctColumnValues(col, ledger) {
    var out = [];
    ledger.forEach(function (r) {
      var v = columnValueOf(col, r);
      if (out.indexOf(v) === -1) out.push(v);
    });
    return out;
  }

  function applyLedgerView() {
    var d = ledgerColumnState.date;
    var rows = ledgerWithBalance.filter(function (r) {
      if (d.from && r.date < d.from) return false;
      if (d.to && r.date > d.to) return false;
      if (ledgerColumnState.type[columnValueOf('type', r)]) return false;
      if (ledgerColumnState.account[columnValueOf('account', r)]) return false;
      if (ledgerColumnState.category[columnValueOf('category', r)]) return false;
      if (ledgerColumnState.notes[columnValueOf('notes', r)]) return false;
      return true;
    });

    // Sorting is purely a DISPLAY order here — row._runningBalance was
    // already fixed in prepareLedgerView() from the server's true ASC order,
    // so reversing the display never recomputes or re-accumulates it.
    if (d.sort === 'desc') rows = rows.slice().reverse();

    renderLedger(rows);
    updateFilterHeaderHighlight();
  }

  // Marks a <th> with rpt-th-active when its column currently hides rows or
  // (for Date) has a non-default range/sort, so it's visible at a glance
  // which columns are filtered without opening every popover.
  function updateFilterHeaderHighlight() {
    var d = ledgerColumnState.date;
    setThActive('date', !!(d.from || d.to || d.sort !== 'asc'));
    ['type', 'account', 'category', 'notes'].forEach(function (col) {
      setThActive(col, Object.keys(ledgerColumnState[col]).some(function (k) { return ledgerColumnState[col][k]; }));
    });
  }
  function setThActive(col, active) {
    var th = document.querySelector('th[data-rpt-filter-col="' + col + '"]');
    if (th) th.classList.toggle('rpt-th-active', active);
  }

  // ---- Header fly window (one shared element, centered on screen via
  // .rpt-head-popover-backdrop, repopulated per column on click — see the
  // <th data-rpt-filter-col> markup above). Always dead-center regardless
  // of which header was clicked or any horizontal table scroll (user
  // request, 9 Des 2026 — explicitly NOT anchored under the header). ----
  var popoverBackdropEl = document.getElementById('rptHeadPopoverBackdrop');
  var popoverTitleEl = document.getElementById('rptHeadPopoverTitle');
  var popoverBodyEl = document.getElementById('rptHeadPopoverBody');
  var popoverToggleAllEl = document.getElementById('rptHeadPopoverToggleAll');
  var popoverCol = null; // which column the open popover currently belongs to

  var columnTitles = { date: 'Date', type: 'Type', account: 'Account', category: 'Category', notes: 'Notes' };

  function openPopoverFor(col) {
    popoverCol = col;
    popoverTitleEl.textContent = 'Filter: ' + columnTitles[col];
    popoverBodyEl.innerHTML = col === 'date' ? dateFilterPopoverHtml() : checklistPopoverHtml(col);
    popoverBackdropEl.classList.remove('hidden');
    // Toggle-all button only makes sense for the 4 checklist columns —
    // Date's popover has no checkbox list, so no state to flip.
    popoverToggleAllEl.classList.toggle('hidden', col === 'date');
    if (col !== 'date') updatePopoverToggleAllLabel();
  }
  function closePopover() {
    popoverBackdropEl.classList.add('hidden');
    popoverCol = null;
  }

  // The single Select All / Unselect All button swaps its own label instead
  // of being two separate buttons (user request, 9 Des 2026): if every
  // checkbox is currently checked, clicking it should uncheck them all, so
  // the label reads "Unselect All"; otherwise (at least one is unchecked —
  // including all-unchecked) it reads "Select All" and checks them all.
  function updatePopoverToggleAllLabel() {
    var boxes = popoverBodyEl.querySelectorAll('input[type="checkbox"]');
    var allChecked = boxes.length > 0 && Array.prototype.every.call(boxes, function (cb) { return cb.checked; });
    popoverToggleAllEl.textContent = allChecked ? 'Unselect All' : 'Select All';
  }

  function dateFilterPopoverHtml() {
    var d = ledgerColumnState.date;
    return '' +
      '<div class="form-group"><div class="label">From</div>' +
      '<input type="date" class="input" id="rptPopDateFrom" value="' + escapeHtml(d.from) + '"></div>' +
      '<div class="form-group"><div class="label">To</div>' +
      '<input type="date" class="input" id="rptPopDateTo" value="' + escapeHtml(d.to) + '"></div>' +
      '<div class="form-group"><div class="label">Sort</div>' +
      '<select class="select" id="rptPopDateSort">' +
      '<option value="asc"' + (d.sort === 'asc' ? ' selected' : '') + '>Oldest first</option>' +
      '<option value="desc"' + (d.sort === 'desc' ? ' selected' : '') + '>Newest first</option>' +
      '</select></div>';
  }

  // Checklist: every distinct value currently in the ledger, checked = shown
  // (i.e. NOT in the excluded set ledgerColumnState[col]).
  function checklistPopoverHtml(col) {
    var values = distinctColumnValues(col, ledgerWithBalance);
    var state = ledgerColumnState[col];
    if (!values.length) return '<div class="empty-sub">No values to filter.</div>';
    return '<div class="rpt-head-popover-list">' + values.map(function (v, i) {
      var checked = state[v] ? '' : ' checked';
      return '<label><input type="checkbox" data-pop-value="' + i + '"' + checked + '> ' + escapeHtml(v) + '</label>';
    }).join('') + '</div><input type="hidden" id="rptPopValues" value=\'' + escapeHtml(JSON.stringify(values)) + '\'>';
  }

  document.querySelectorAll('th[data-rpt-filter-col]').forEach(function (th) {
    th.addEventListener('click', function (e) {
      var col = th.getAttribute('data-rpt-filter-col');
      openPopoverFor(col);
      e.stopPropagation();
    });
  });

  // Click the dimmed backdrop itself (not the popover box) to close —
  // same convention as the existing #rptCreditDetailOverlay modal.
  popoverBackdropEl.addEventListener('click', function (e) {
    if (e.target === popoverBackdropEl) closePopover();
  });

  // Checking/unchecking any single box can flip whether "all" are checked,
  // so the toggle-all label needs to stay in sync with manual clicks too,
  // not just with its own button.
  popoverBodyEl.addEventListener('change', function (e) {
    if (e.target.matches('input[type="checkbox"]')) updatePopoverToggleAllLabel();
  });

  popoverToggleAllEl.addEventListener('click', function () {
    var boxes = popoverBodyEl.querySelectorAll('input[type="checkbox"]');
    var allChecked = boxes.length > 0 && Array.prototype.every.call(boxes, function (cb) { return cb.checked; });
    var nextChecked = !allChecked; // "Unselect All" label means they're all checked now -> uncheck; otherwise check all
    boxes.forEach(function (cb) { cb.checked = nextChecked; });
    updatePopoverToggleAllLabel();
  });

  document.getElementById('rptHeadPopoverApply').addEventListener('click', function () {
    if (!popoverCol) return;
    if (popoverCol === 'date') {
      ledgerColumnState.date.from = document.getElementById('rptPopDateFrom').value;
      ledgerColumnState.date.to = document.getElementById('rptPopDateTo').value;
      ledgerColumnState.date.sort = document.getElementById('rptPopDateSort').value;
    } else {
      var valuesEl = document.getElementById('rptPopValues');
      var values = valuesEl ? JSON.parse(valuesEl.value) : [];
      var state = {};
      popoverBodyEl.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
        var v = values[Number(cb.getAttribute('data-pop-value'))];
        if (!cb.checked) state[v] = true; // unchecked = excluded
      });
      ledgerColumnState[popoverCol] = state;
    }
    closePopover();
    applyLedgerView();
  });

  document.getElementById('rptHeadPopoverClear').addEventListener('click', function () {
    if (!popoverCol) return;
    if (popoverCol === 'date') ledgerColumnState.date = { from: '', to: '', sort: 'asc' };
    else ledgerColumnState[popoverCol] = {};
    closePopover();
    applyLedgerView();
  });

  function renderCardsInto(elId, cards) {
    var grid = document.getElementById(elId);
    grid.innerHTML = '';
    cards.forEach(function (c) {
      var div = document.createElement('div');
      div.className = 'rpt-summary-card ' + c.cls;
      div.innerHTML = '<div class="rpt-summary-label">' + escapeHtml(c.label) + '</div>' +
                       '<div class="rpt-summary-value">' + fmtIDR(c.value) + '</div>';
      grid.appendChild(div);
    });
  }

  function renderSummary(data) {
    renderCardsInto('rptTotalsGrid', [
      { label: 'Total Inflow', value: data.totals.inflow, cls: 'positive' },
      { label: 'Total Outflow', value: data.totals.outflow, cls: 'negative' },
      { label: 'Net', value: data.totals.net, cls: data.totals.net >= 0 ? 'positive' : 'negative' },
    ]);

    var accountCards = data.accounts.map(function (acc) {
      return { label: acc.bank_name + ' ' + acc.account_number, value: acc.balance, cls: acc.balance >= 0 ? 'positive' : 'negative' };
    });
    if (data.unassigned.inflow || data.unassigned.outflow) {
      accountCards.push({ label: 'Unmatched Account', value: data.unassigned.balance, cls: data.unassigned.balance >= 0 ? 'positive' : 'negative' });
    }
    renderCardsInto('rptAccountsGrid', accountCards);
  }

  function renderCharts(data) {
    if (typeof Chart === 'undefined') {
      throw new Error('Chart.js not loaded (window.Chart is undefined)');
    }
    var months = data.monthly.map(function (m) { return m.month; });
    var inflows = data.monthly.map(function (m) { return m.inflow; });
    var outflows = data.monthly.map(function (m) { return m.outflow; });
    var cumulative = [];
    var running = 0;
    data.monthly.forEach(function (m) { running += (m.inflow - m.outflow); cumulative.push(running); });

    if (chartMonthly) chartMonthly.destroy();
    chartMonthly = new Chart(document.getElementById('rptChartMonthly'), {
      type: 'bar',
      data: {
        labels: months,
        datasets: [
          { label: 'Inflow', data: inflows, backgroundColor: '#2ecc71' },
          { label: 'Outflow', data: outflows, backgroundColor: '#e74c3c' },
        ],
      },
      options: { responsive: true, scales: { y: { beginAtZero: true } } },
    });

    if (chartCumulative) chartCumulative.destroy();
    chartCumulative = new Chart(document.getElementById('rptChartCumulative'), {
      type: 'line',
      data: {
        labels: months,
        datasets: [{ label: 'Cumulative Balance', data: cumulative, borderColor: '#3498db', tension: 0.25, fill: false }],
      },
      options: { responsive: true },
    });

    var accLabels = data.accounts.map(function (a) { return a.bank_name + ' ' + a.account_number; });
    var accValues = data.accounts.map(function (a) { return a.balance; });
    if (data.unassigned.inflow || data.unassigned.outflow) {
      accLabels.push('Unmatched');
      accValues.push(data.unassigned.balance);
    }
    if (chartAccounts) chartAccounts.destroy();
    chartAccounts = new Chart(document.getElementById('rptChartAccounts'), {
      type: 'bar',
      data: { labels: accLabels, datasets: [{ label: 'Balance', data: accValues, backgroundColor: '#9b59b6' }] },
      options: { responsive: true, indexAxis: 'y' },
    });
  }

  function renderReceivables(rec) {
    var el = document.getElementById('rptReceivables');
    var topRows = rec.top_open.map(function (r) {
      return '<tr><td>' + escapeHtml(r.customer_name) + '</td><td>' + escapeHtml(r.invoice_number) + '</td><td>' + fmtIDR(r.outstanding) + '</td></tr>';
    }).join('');
    el.innerHTML =
      '<div class="rpt-summary-card"><div class="rpt-summary-label">Open Invoices</div><div class="rpt-summary-value">' + rec.open_invoices_count + '</div></div>' +
      '<div class="rpt-summary-card negative"><div class="rpt-summary-label">Outstanding (Open Invoices)</div><div class="rpt-summary-value">' + fmtIDR(rec.open_invoices_total) + '</div></div>' +
      '<div class="rpt-summary-card positive"><div class="rpt-summary-label">Customer Credit Balance</div><div class="rpt-summary-value">' + fmtIDR(rec.credit_balance_total) + '</div></div>' +
      (topRows ? '<div style="grid-column:1/-1;" class="table-wrapper"><table class="table"><thead><tr><th>Customer</th><th>Invoice</th><th>Outstanding</th></tr></thead><tbody>' + topRows + '</tbody></table></div>' : '');
  }

  function renderLedger(ledger) {
    var tbody = document.getElementById('rptLedgerBody');
    var tfoot = document.getElementById('rptLedgerFoot');
    if (!ledger.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="empty-sub">No transactions in this period.</td></tr>';
      tfoot.innerHTML = '';
      return;
    }
    // Ledger arrives oldest -> newest already (get_finance_report.php sorts
    // ASC per source + a final usort ASC), so running balance here just
    // accumulates in that same order — no re-sort needed.
    //
    // Credit-balance rows (row.ledger_note set, e.g. "credit_remaining" /
    // "credit_used" sources) carry amount:0 on purpose — that money was
    // already counted once as a real inflow when it first reached the
    // account, so it must NOT move Running Balance again here (user, 1 Nov
    // 2026: "running balance tetap 60, kan saya cuman memecah..."). The
    // actual figure to print in the Amount column for these rows is
    // row.display_amount instead.
    // Rows whose source is 'invoice_payment_credit' open a detail panel on
    // click instead of showing their applications/refunds as separate
    // ledger rows (user, 8 Nov 2026). Keyed by credit_source_id, built in
    // its own pass BEFORE the render pass below, so a refund row's
    // reference chip can look up its originating credit row's date/label
    // regardless of which one happens to sort first in the ledger array.
    ledgerCreditRows = {}; // reassign the outer var — no re-declare, keeps one shared map
    // Same idea, but keyed by refund ref_id, so a Bank Fee row's chip (below)
    // can show which refund's date it's pointing at without a second lookup
    // pass of its own (user, 8 Nov 2026).
    ledgerRefundRows = {};
    // Rows whose Amount was converted from a foreign currency (row.original
    // + row.exchange_rate both set — currently only Disbursement) open a
    // detail panel on click showing the rate and date behind it (user
    // request, 16 Nov 2026), reusing the same overlay as Credit Balance.
    ledgerFxRows = {};
    ledgerDisbursementRows = {};
    ledger.forEach(function (r) {
      if (r.source === 'invoice_payment_credit' && r.credit_source_id != null) {
        ledgerCreditRows[r.credit_source_id] = r;
      }
      if (r.source === 'refund') {
        ledgerRefundRows[r.ref_id] = r;
      }
      if (r.original && r.exchange_rate) {
        ledgerFxRows[r.ref_id] = r;
      }
      if (r.source === 'disbursement') {
        ledgerDisbursementRows[r.ref_id] = r;
      }
    });
    var prevGroupId = null;
    tbody.innerHTML = ledger.map(function (row) {
      // row._runningBalance was computed once in prepareLedgerView(), in the
      // server's true oldest->newest order — NEVER recompute it here, since
      // this function may now be called with a filtered and/or
      // newest-first-sorted subset (see applyLedgerView()).
      var running = row._runningBalance;
      var acctLabel = row.bank ? (row.bank + (row.account_no ? ' · ' + row.account_no : '')) : '—';
      var badge = row.type === 'inflow'
        ? '<span class="badge badge-success">INFLOW</span>'
        : '<span class="badge badge-danger">OUTFLOW</span>';
      var isIn = row.type === 'inflow';
      var shownAmount = row.ledger_note ? (row.display_amount || 0) : row.amount;
      // Converted-currency rows (row.original + row.exchange_rate both set)
      // get a clickable Amount cell opening the rate/date behind the
      // conversion (user request, 16 Nov 2026) — see openFxDetail() below.
      var isFx = !!(row.original && row.exchange_rate);
      var amtCell = '<span class="' + (isIn ? 'rpt-amt-in' : 'rpt-amt-out') +
        (isFx ? ' rpt-ledger-clickable' : '') + '"' +
        (isFx ? ' data-fx-ref-id="' + row.ref_id + '"' : '') + '>' +
        fmtIDRParen(isIn ? shownAmount : -shownAmount) + '</span>';
      var balCell = '<span class="' + (running < 0 ? 'rpt-amt-out' : '') + '">' + fmtIDRParen(running) + '</span>';
      var notesCell = row.ledger_note ? '<span class="rpt-ledger-note">' + escapeHtml(row.ledger_note) + '</span>' : '\u2014';
      // Description column: label on top, the transaction's own free-text
      // note (row.notes) on a second line underneath when non-empty (user
      // decision, 8 Nov 2026 — revised from the earlier "replace" approach).
      var descNotes = (row.notes && String(row.notes).trim() !== '') ? String(row.notes).trim() : '';
      // Opens the transaction's proof file in a new tab when the row has one
      // (row.has_proof, from get_finance_report.php — ajax/view_proof.php
      // resolves source+ref_id to the actual file server-side; user request,
      // 20 Nov 2026). Only the label itself is wrapped, not the whole cell,
      // so the free-text note/chips below it stay plain text.
      var descLabel = row.has_proof
        ? '<span class="rpt-desc-link" data-proof-source="' + escapeHtml(row.source) + '" data-proof-ref="' + escapeHtml(String(row.ref_id)) + '">' + escapeHtml(row.label) + '</span>'
        : escapeHtml(row.label);
      var descHtml = descLabel +
        (descNotes ? '<br><span class="rpt-desc-note">' + escapeHtml(descNotes) + '</span>' : '');

      // A refund row drawn from credit balance gets a small reference chip
      // per source it was drawn from, so it's easy to tell which "Customer
      // Credit Balance" row it belongs to even though the two won't
      // generally sit next to each other by date (user, 8 Nov 2026). Click
      // the chip to open that row's detail panel.
      if (row.source === 'refund' && row.credit_source_refs && row.credit_source_refs.length) {
        var chips = row.credit_source_refs.map(function (ref) {
          var src = ledgerCreditRows[ref.credit_source_id];
          var chipLabel = src ? ('Credit Balance — ' + src.date) : ('Credit source #' + ref.credit_source_id);
          return '<span class="rpt-credit-ref-chip" data-credit-source-id="' + ref.credit_source_id + '">\u21b3 ' +
            escapeHtml(chipLabel) + '</span>';
        }).join('');
        descHtml += '<br>' + chips;
      }

      // Bank Fee row — points back UP at its refund row (always directly
      // above it, see get_finance_report.php's ref_id suffix). Shown as a
      // chip-styled label for visual parity with the credit-source chip
      // above, but the WHOLE row is clickable here (see clickAttr/groupClass
      // below), not just this span (user, 8 Nov 2026).
      if (row.source === 'refund_bank_fee' && row.refund_ref_id != null) {
        var refundRow = ledgerRefundRows[row.refund_ref_id];
        var feeChipLabel = refundRow ? ('Refund — ' + refundRow.date) : ('Refund #' + row.refund_ref_id);
        descHtml += '<br><span class="rpt-fee-ref-chip">\u2191 ' + escapeHtml(feeChipLabel) + '</span>';
      }

      // Same idea as the Refund Bank Fee chip above, but for Disbursement's
      // own Bank Fee row (user request, 16 Nov 2026) — points back UP at
      // the disbursement row it belongs to (always directly above it, see
      // get_finance_report.php's ref_id suffix).
      if (row.source === 'disbursement_bank_fee' && row.disbursement_ref_id != null) {
        var disbRow = ledgerDisbursementRows[row.disbursement_ref_id];
        var disbChipLabel = disbRow ? ('Disbursement — ' + disbRow.date) : ('Disbursement #' + row.disbursement_ref_id);
        descHtml += '<br><span class="rpt-fee-ref-chip">\u2191 ' + escapeHtml(disbChipLabel) + '</span>';
      }

      // Rows sharing one group_id (a credit application's "remaining" +
      // "used" pair) are rendered as a visually joined block — same
      // background tint, no border between them — so they read as one
      // transaction split in two (user, 1 Nov 2026: "buat seolah-olah baris
      // 1 dan 2 itu seperti satu baris, jadi terkesan dari transaksi yang
      // sama"), while still being two real <tr> rows underneath.
      var groupClass = '';
      if (row.group_id) {
        groupClass = ' rpt-ledger-grouped' + (row.group_id === prevGroupId ? ' rpt-ledger-grouped-cont' : ' rpt-ledger-grouped-start');
      }
      prevGroupId = row.group_id || null;

      // "Customer Credit Balance" rows open the detail panel on click (user,
      // 8 Nov 2026) — ledgerCreditRows itself is already built above.
      var clickAttr = '';
      if (row.source === 'invoice_payment_credit' && row.credit_source_id != null) {
        groupClass += ' rpt-ledger-clickable';
        clickAttr = ' data-credit-source-id="' + row.credit_source_id + '"';
      }
      // A refund row is a potential scroll/flash TARGET (from its Bank Fee
      // row below, if any) — tagged with a stable id regardless of whether
      // it actually has a fee, since that's cheap and future-proof.
      if (row.source === 'refund') {
        clickAttr += ' data-ledger-row-id="refund-' + row.ref_id + '"';
      }
      // A Bank Fee row is the clickable SOURCE — clicking anywhere on it
      // scrolls to + flashes its refund row (user, 8 Nov 2026).
      if (row.source === 'refund_bank_fee' && row.refund_ref_id != null) {
        groupClass += ' rpt-ledger-clickable';
        clickAttr += ' data-link-refund-id="' + row.refund_ref_id + '"';
      }
      // Disbursement row is a potential scroll/flash TARGET (from its Bank
      // Fee row below, if any) — same reasoning as the refund tag above.
      if (row.source === 'disbursement') {
        clickAttr += ' data-ledger-row-id="disbursement-' + row.ref_id + '"';
      }
      // Disbursement's own Bank Fee row is the clickable SOURCE (user
      // request, 16 Nov 2026) — clicking anywhere on it scrolls to + flashes
      // its disbursement row, same as refund_bank_fee above.
      if (row.source === 'disbursement_bank_fee' && row.disbursement_ref_id != null) {
        groupClass += ' rpt-ledger-clickable';
        clickAttr += ' data-link-disbursement-id="' + row.disbursement_ref_id + '"';
      }

      return '<tr class="' + groupClass.trim() + '"' + clickAttr + '>' +
        '<td>' + escapeHtml(row.date) + '</td>' +
        '<td>' + badge + '</td>' +
        '<td>' + escapeHtml(acctLabel) + '</td>' +
        '<td>' + descHtml + (row.original ? ' <span class="empty-sub">(' + escapeHtml(row.original) + ')</span>' : '') + '</td>' +
        '<td>' + escapeHtml(row.category || '\u2014') + '</td>' +
        '<td>' + amtCell + '</td>' +
        '<td>' + balCell + '</td>' +
        '<td>' + notesCell + '</td>' +
        '</tr>';
    }).join('');

    // Total row: net sum of the rows CURRENTLY SHOWN (not the server's full
    // final balance) — once Type/Account/Category/Notes chips or the view's
    // own date range hide rows, "the final running balance" stops meaning
    // anything to the user; what they expect here is the net of what's on
    // screen. This is independent of row._runningBalance, which stays fixed
    // to the server's true ASC order for the Running Balance COLUMN above.
    var shownNet = ledger.reduce(function (sum, row) {
      var amt = row.ledger_note ? (row.display_amount || 0) : row.amount;
      return sum + (row.type === 'inflow' ? amt : -amt);
    }, 0);
    var totalCell = '<span class="' + (shownNet < 0 ? 'rpt-amt-out' : 'rpt-amt-in') + '">' + fmtIDRParen(shownNet) + '</span>';
    tfoot.innerHTML = '<tr class="rpt-ledger-total-row">' +
      '<td colspan="5" style="text-align:right; font-weight:600;">Total</td>' +
      '<td>' + totalCell + '</td>' +
      '<td>' + totalCell + '</td>' +
      '<td></td>' +
      '</tr>';
  }

  // Detail panel for a "Customer Credit Balance" ledger row (user, 8 Nov
  // 2026 — replaces the old "remaining"/"used" extra ledger rows). One
  // delegated listener on the tbody, since rows are replaced wholesale on
  // every renderLedger() call.
  function openCreditDetail(row) {
    // Overlay/panel/title are now shared with openFxDetail() below (16 Nov
    // 2026) — set the title explicitly each time rather than leaving it as
    // whatever the static HTML default happened to be.
    document.getElementById('rptCreditDetailTitle').textContent = 'Customer Credit Balance';
    var body = document.getElementById('rptCreditDetailBody');
    var html = '<div class="rpt-cd-row rpt-cd-original"><div>Original amount</div><div>' + fmtIDR(row.amount) + '</div></div>';
    if (!row.usage || !row.usage.length) {
      html += '<div class="rpt-cd-row"><div>Status</div><div>Not used yet — full amount still available</div></div>';
    } else {
      row.usage.forEach(function (u) {
        // 'returned_to_source' (8 Nov 2026): goods bought using this credit
        // were later returned, and the returned value flowed back into this
        // SAME credit source rather than forming a new one — see
        // get_finance_report.php header comment for the full rationale.
        // Shown as a positive addition (+) to distinguish it from the
        // amount-reducing 'applied'/'refunded' kinds above/below it.
        var line = u.kind === 'refunded'
          ? ('Refunded' + (u.method ? ' (' + u.method + ')' : ''))
          : u.kind === 'returned_to_source'
          ? 'Returned (added back to this credit)'
          : ('Applied to ' + u.customer_name + ' (' + u.invoice_number + ')');
        // 'returned_to_source' ADDS back to the credit (plain, no sign —
        // matches the 'Original amount' row above it). 'applied'/'refunded'
        // SUBTRACT from it, shown in parentheses — same accounting-style
        // convention as fmtIDRParen() elsewhere in this file (user
        // revision, 8 Nov 2026: parentheses instead of a leading minus).
        var amountText = u.kind === 'returned_to_source' ? fmtIDR(u.amount) : '(' + fmtIDR(u.amount) + ')';
        html += '<div class="rpt-cd-row"><div>' +
          escapeHtml(u.date) + '<br><span class="rpt-cd-sub">' + escapeHtml(line) +
          '</span></div><div>' + amountText + '</div></div>';
      });
    }
    html += '<div class="rpt-cd-row rpt-cd-highlight"><div>Remaining now</div><div class="rpt-cd-amount">' +
      fmtIDR(row.remaining_amount) + '</div></div>';
    // customer_credit_refunds only exists from 8 Nov 2026 onward — a refund
    // made before that migration was run has no row there, so it can't show
    // up above even though it really did draw from this credit.
    html += '<div class="rpt-cd-sub" style="margin-top:8px;">Note: a refund made before refund-tracing was added (8 Nov 2026) won\'t show here.</div>';
    body.innerHTML = html;
    document.getElementById('rptCreditDetailOverlay').classList.remove('hidden');
  }
  // Matches both the credit row itself (data attr on the <tr>) and a
  // refund row's reference chip (data attr on a nested <span>) — whichever
  // is closer to where the click landed.
  document.getElementById('rptLedgerBody').addEventListener('click', function (e) {
    // Checked FIRST of all (most specific, innermost element): the
    // Description label's proof-file link. A credit-balance row's whole <tr>
    // is also clickable (data-credit-source-id, opens the detail panel) —
    // clicking the label itself should open the proof file instead, not the
    // detail panel (user request, 20 Nov 2026).
    var proofEl = e.target.closest('[data-proof-source]');
    if (proofEl) {
      var proofUrl = 'ajax/view_proof.php?source=' + encodeURIComponent(proofEl.getAttribute('data-proof-source')) +
        '&ref_id=' + encodeURIComponent(proofEl.getAttribute('data-proof-ref'));
      window.open(proofUrl, '_blank');
      return;
    }
    // A Bank Fee row takes priority if BOTH attributes somehow matched the
    // same click (they never actually overlap — a row is either a Credit
    // Balance row or a Bank Fee row, never both — but checking this one
    // first keeps the two features independent either way).
    // Checked FIRST (most specific): a disbursement_bank_fee row can be
    // BOTH a scroll/flash source (data-link-disbursement-id, on the <tr>)
    // AND have its own clickable Amount (data-fx-ref-id, on the inner
    // <span>) when the fee itself wasn't IDR — clicking the amount number
    // itself should open the Exchange Rate detail, not scroll away.
    var fxEl = e.target.closest('[data-fx-ref-id]');
    if (fxEl) {
      var fxRow = ledgerFxRows[fxEl.getAttribute('data-fx-ref-id')];
      if (fxRow) openFxDetail(fxRow);
      return;
    }
    var feeEl = e.target.closest('[data-link-refund-id]');
    if (feeEl) {
      scrollToAndFlashRefundRow(feeEl.getAttribute('data-link-refund-id'));
      return;
    }
    var disbFeeEl = e.target.closest('[data-link-disbursement-id]');
    if (disbFeeEl) {
      scrollToAndFlashDisbursementRow(disbFeeEl.getAttribute('data-link-disbursement-id'));
      return;
    }
    var el = e.target.closest('[data-credit-source-id]');
    if (!el) return;
    var row = ledgerCreditRows[el.getAttribute('data-credit-source-id')];
    if (row) openCreditDetail(row);
  });
  // Detail panel for a converted-currency Amount cell (user request, 16 Nov
  // 2026) — reuses the same overlay as openCreditDetail() above, just with
  // different content and title.
  function openFxDetail(row) {
    document.getElementById('rptCreditDetailTitle').textContent = 'Exchange Rate';
    var body = document.getElementById('rptCreditDetailBody');
    var html =
      '<div class="rpt-cd-row"><div>Original amount</div><div>' + escapeHtml(row.original) + '</div></div>' +
      '<div class="rpt-cd-row"><div>Exchange Rate</div><div>' + fmtIDR(row.exchange_rate) + '</div></div>' +
      '<div class="rpt-cd-row"><div>Date</div><div>' + escapeHtml(row.date) + '</div></div>' +
      '<div class="rpt-cd-row rpt-cd-highlight"><div>Final (IDR)</div><div class="rpt-cd-amount">' +
      fmtIDR(row.amount) + '</div></div>';
    body.innerHTML = html;
    document.getElementById('rptCreditDetailOverlay').classList.remove('hidden');
  }
  // Scrolls the clicked Bank Fee row's refund row into view and flashes it
  // a couple of times (CSS animation, see .rpt-ledger-flash) so it's
  // unmistakable which row the fee belongs to (user, 8 Nov 2026).
  // Same as scrollToAndFlashRefundRow above, but for Disbursement's own
  // Bank Fee row (user request, 16 Nov 2026).
  function scrollToAndFlashDisbursementRow(disbursementRefId) {
    var target = document.querySelector('#rptLedgerBody [data-ledger-row-id="disbursement-' + disbursementRefId + '"]');
    if (!target) return; // date-filtered out of the current view, etc. — nothing to flash
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    target.classList.remove('rpt-ledger-flash');
    void target.offsetWidth;
    target.classList.add('rpt-ledger-flash');
    target.addEventListener('animationend', function handler() {
      target.classList.remove('rpt-ledger-flash');
      target.removeEventListener('animationend', handler);
    });
  }
  function scrollToAndFlashRefundRow(refundRefId) {
    var target = document.querySelector('#rptLedgerBody [data-ledger-row-id="refund-' + refundRefId + '"]');
    if (!target) return; // date-filtered out of the current view, etc. — nothing to flash
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    target.classList.remove('rpt-ledger-flash');
    // Force a reflow so re-adding the class restarts the animation even if
    // the same row was just flashed a moment ago.
    void target.offsetWidth;
    target.classList.add('rpt-ledger-flash');
    target.addEventListener('animationend', function handler() {
      target.classList.remove('rpt-ledger-flash');
      target.removeEventListener('animationend', handler);
    });
  }
  document.getElementById('rptCreditDetailClose').addEventListener('click', function () {
    document.getElementById('rptCreditDetailOverlay').classList.add('hidden');
  });
  document.getElementById('rptCreditDetailOverlay').addEventListener('click', function (e) {
    if (e.target.id === 'rptCreditDetailOverlay') e.target.classList.add('hidden');
  });

  document.getElementById('rptApplyFilter').addEventListener('click', loadFinanceReport);
  document.getElementById('rptClearFilter').addEventListener('click', function () {
    document.getElementById('rptDateFrom').value = '';
    document.getElementById('rptDateTo').value = '';
    document.getElementById('rptActivityFilter').value = '';
    loadFinanceReport();
  });

  document.getElementById('rptExportCsv').addEventListener('click', function () {
    var ledger = window._rptLastLedger || [];
    var rows = [['Date', 'Type', 'Bank', 'Account Number', 'Description', 'Category', 'Amount IDR', 'Notes']];
    ledger.forEach(function (r) {
      var amt = r.ledger_note ? (r.display_amount || 0) : r.amount;
      var noteTxt = (r.notes && String(r.notes).trim() !== '') ? String(r.notes).trim() : '';
      var desc = noteTxt ? (r.label + '\n' + noteTxt) : r.label;
      rows.push([r.date, r.type, r.bank || '', r.account_no || '', desc, r.category || '', amt, r.ledger_note || '']);
    });
    var csv = rows.map(function (r) {
      return r.map(function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; }).join(',');
    }).join('\n');
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'finance_report_' + new Date().toISOString().slice(0, 10) + '.csv';
    a.click();
  });

})();
</script>