<?php
// lisani_aos/transaction_content.php
// Included from index.php inside:
// <div class="menu-section" data-section="transactions" ...> ... </div>
// Replace that section's inner content with: include 'transaction_content.php';

$departmentsFile = __DIR__ . '/departments.json';
$departmentsData = json_decode(file_get_contents($departmentsFile), true) ?: ['departments' => []];
$departments     = $departmentsData['departments'];
$currentYear     = date('Y');
?>

<!-- ============================================================
     Transactions section wrapper — REQUIRED so footer.php's generic
     [data-target] switcher (which toggles by data-section) can find and
     show/hide this section like every other menu-section.
     ============================================================ -->
<div class="menu-section" data-section="transactions" style="display:none;">

<!-- Default state: shown right after the fly window is dismissed / before
     any action has produced content. -->
<div class="card" id="viewTransactionsEmpty" style="width:100%;">
  <div class="empty-state">
    <i class="ti ti-arrows-exchange"></i>
    <div class="empty-title">Transactions</div>
    <div class="empty-sub">Choose an action to get started.</div>
  </div>
</div>

<!-- Create Activity Code — tabbed: Preview (existing codes) + Create Activity Code (form). Nothing here is a modal. -->
<div class="card" id="viewCreateActivityCode" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Activity Code</div>
    <button type="button" class="btn btn-secondary" id="btnBackToEntryFromForm">
      Back
    </button>
  </div>

  <style>
    #acTabGroup {
      display: flex;
      width: 100%;
      gap: var(--space-2);
      margin-bottom: var(--space-4);
      background: none;
      padding: 0;
    }
    #acTabGroup .tab {
      flex: 1 1 0;
      text-align: center;
      padding: var(--space-3) var(--space-4);
      border-radius: var(--radius-md);
      background: var(--bg-recessed);
      box-shadow: inset 3px 3px 6px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
      color: var(--text-secondary);
      font-size: var(--text-sm);
      font-weight: 600;
      cursor: pointer;
      transition: color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    #acTabGroup .tab:hover { color: var(--text-primary); }
    #acTabGroup .tab.active {
      background: var(--bg-surface);
      color: var(--accent);
      box-shadow: 5px 5px 10px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
    }
  </style>
  <div class="tab-group" id="acTabGroup">
    <div class="tab active" data-ac-tab="preview">Preview</div>
    <div class="tab" data-ac-tab="create">Create Activity Code</div>
  </div>

  <!-- Tab 1: Preview — list of activity codes already created -->
  <div id="acTabPanelPreview">
    <!-- Closed by default; header shows Activity Name only. Opening one
         collapses any other open item (see toggleAccordionItem() below). -->
    <div class="accordion-list" id="acPreviewList"></div>
    <div class="empty-state" id="acPreviewEmpty" style="display:none;">
      <div class="empty-title">No activity codes yet</div>
      <div class="empty-sub">Switch to the Create Activity Code tab to add one.</div>
    </div>
  </div>

  <!-- Tab 2: Create Activity Code / Edit Activity Code — same form, reused
       for both via editingActivityId (null = creating, set = editing). -->
  <div id="acTabPanelCreate" style="display:none;">
    <div class="empty-sub" id="acFormModeLabel" style="display:none; color:var(--accent); margin-bottom:var(--space-3);"></div>
    <div class="form-group">
      <div class="label">Year</div>
      <input type="number" class="input" id="acYear" value="<?= htmlspecialchars($currentYear) ?>" min="2000" max="2100">
    </div>

    <div class="form-group">
      <div class="label">Department</div>
      <div style="display:flex; gap:var(--space-2);">
        <select class="select" id="acDepartment" style="flex:1;">
          <?php foreach ($departments as $dept): ?>
            <option value="<?= htmlspecialchars($dept['key']) ?>"><?= htmlspecialchars($dept['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-secondary" id="btnManageDepartments">
          Edit
        </button>
      </div>
    </div>

    <div class="form-group">
      <div class="label">Activity Name</div>
      <input type="text" class="input" id="acActivityName" maxlength="150" placeholder="e.g. MAZAFATI I" style="text-transform:uppercase;">
      <div class="empty-sub" id="acActivityNameError" style="display:none; color:var(--danger);">
        This activity name is already used.
      </div>
    </div>

    <div class="form-group">
      <div class="label">Activity Code</div>
      <input type="text" class="input" id="acCodePreview" value="…" disabled>
    </div>

    <div class="form-group">
      <div class="label">Cashflow</div>
      <select class="select" id="acCashflow">
        <option value="inflow">Cash Inflows</option>
        <option value="outflow">Cash Outflows</option>
        <option value="in-out">Cash In-Out</option>
      </select>
    </div>

    <div class="form-group">
      <div class="label">Relative Path (preview)</div>
      <input type="text" class="input" id="acPathPreview" disabled>
    </div>

    <div class="empty-sub" id="txnCreateCodeError" style="display:none; color:var(--danger);"></div>

    <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
      <button type="button" class="btn btn-primary" id="btnCreateCodeSubmit">Save</button>
    </div>
  </div>
</div>

<!-- Result — also inline, not a modal -->
<div class="card" id="viewActivityCodeResult" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Activity Code Created</div>
  </div>
  <div class="form-group">
    <div class="label">Activity Code</div>
    <input type="text" class="input" id="resActivityCode" disabled>
  </div>
  <div class="form-group">
    <div class="label">Relative Path</div>
    <input type="text" class="input" id="resRelativePath" disabled>
  </div>
  <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
    <button type="button" class="btn btn-secondary" id="btnResultCreateAnother">Create Another</button>
    <button type="button" class="btn btn-primary" id="btnResultDone">Done</button>
  </div>
</div>

<!-- Customer List — tabbed: Customer List (preview) + New Customer (form). Nothing here is a modal. -->
<div class="card" id="viewCustomerList" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Customer List</div>
    <button type="button" class="btn btn-secondary" id="btnBackToEntryFromCustomer">
      Back
    </button>
  </div>

  <style>
    #clTabGroup {
      display: flex;
      width: 100%;
      gap: var(--space-2);
      margin-bottom: var(--space-4);
      background: none;
      padding: 0;
    }
    #clTabGroup .tab {
      flex: 1 1 0;
      text-align: center;
      padding: var(--space-3) var(--space-4);
      border-radius: var(--radius-md);
      background: var(--bg-recessed);
      box-shadow: inset 3px 3px 6px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
      color: var(--text-secondary);
      font-size: var(--text-sm);
      font-weight: 600;
      cursor: pointer;
      transition: color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    #clTabGroup .tab:hover { color: var(--text-primary); }
    #clTabGroup .tab.active {
      background: var(--bg-surface);
      color: var(--accent);
      box-shadow: 5px 5px 10px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
    }
  </style>
  <div class="tab-group" id="clTabGroup">
    <div class="tab active" data-cl-tab="preview">Customer List</div>
    <div class="tab" data-cl-tab="create">New Customer</div>
  </div>

  <!-- Tab 1: Customer List — list of customers already created -->
  <div id="clTabPanelPreview">
    <div class="accordion-list" id="clPreviewList"></div>
    <div class="empty-state" id="clPreviewEmpty" style="display:none;">
      <div class="empty-title">No customers yet</div>
      <div class="empty-sub">Switch to the New Customer tab to add one.</div>
    </div>
  </div>

  <!-- Tab 2: New Customer / Edit Customer — same form, reused for both via
       editingCustomerId (null = creating, set = editing that row). -->
  <div id="clTabPanelCreate" style="display:none;">
    <div class="empty-sub" id="clFormModeLabel" style="display:none; color:var(--accent); margin-bottom:var(--space-3);"></div>
    <div class="form-group">
      <div class="label">Year</div>
      <input type="number" class="input" id="clYear" value="<?= htmlspecialchars($currentYear) ?>" min="2000" max="2100">
    </div>

    <div class="form-group">
      <div class="label">Customer Name</div>
      <input type="text" class="input" id="clCustomerName" maxlength="150" placeholder="e.g. JOHN DOE" style="text-transform:uppercase;">
      <div class="empty-sub" id="clCustomerNameError" style="display:none; color:var(--danger);">
        This customer already exists for the selected year.
      </div>
    </div>

    <div class="form-group">
      <div class="label">Phone Number (WA)</div>
      <input type="text" class="input" id="clPhoneNumber" maxlength="24" inputmode="numeric" autocomplete="off">
    </div>

    <div class="empty-sub" id="clCreateError" style="display:none; color:var(--danger);"></div>

    <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
      <button type="button" class="btn btn-primary" id="btnCreateCustomerSubmit">Save</button>
    </div>
  </div>
</div>

<!-- Disbursement — Document capture. Same placement pattern as
     viewCreateActivityCode/viewCustomerList: a plain .card, shown/hidden
     via showOnlyView(), not a modal. -->
<div class="card" id="viewDisbursementCapture" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Disbursement — Document &amp; Details</div>
    <button type="button" class="btn btn-secondary" id="btnDisbCaptureBack">Back</button>
  </div>

  <style>
    /* Distinct from .btn-secondary on purpose — that one blends into the
       card background (neomorphic, same bg-surface). This is an outlined
       accent button, small, and hidden until the user focuses its field to
       type manually (every field has one; JS toggles .visible). */
    .btn-cap-scan {
      display: none;
      flex-shrink: 0;
      padding: var(--space-2) var(--space-3);
      border-radius: var(--radius-md);
      background: transparent;
      border: 1.5px solid var(--accent);
      color: var(--accent);
      font-weight: 600;
      font-size: var(--text-sm);
      cursor: pointer;
      transition: all .15s ease;
    }
    .btn-cap-scan:hover { background: var(--accent-soft); }
    .btn-cap-scan.visible { display: inline-flex; align-items: center; justify-content: center; }
  </style>

  <div class="form-group">
    <div class="label">Bank Slip (PDF or Image)</div>
    <input type="file" class="input" id="capFileInput" accept="application/pdf,image/*">
    <button type="button" class="btn btn-secondary" id="btnCapOpenViewer" style="display:none; margin-top:var(--space-2);">View Document</button>
  </div>

  <!-- Additional Documents (24 Nov 2026, user request) — optional, 0 or more
       supporting files (invoice, PO, receipt, etc.), separate from the one
       bank transfer slip above. Stored server-side in a NEW subfolder named
       after the slip's own stored filename (see create_disbursement.php).
       No OCR/viewer engine for these — just attach-and-save. -->
  <div class="form-group">
    <div class="label">Additional Documents (Invoice, etc. — optional, you can add more than one)</div>
    <input type="file" class="input" id="capAdditionalDocsInput" accept="application/pdf,image/*" multiple>
    <div class="empty-sub" id="capAdditionalDocsList" style="margin-top:var(--space-2);"></div>
  </div>

  <!-- Fullscreen document viewer (moved to <body> by JS so no ancestor can
       clip it). Shown after upload, when re-scanning a field, or via "View Document". -->
  <div id="capViewerWrap" class="cap-viewer" style="display:none;">
    <div class="cap-viewer-bar">
      <div class="cap-viewer-info" id="capPageInfo"></div>
      <div class="cap-viewer-controls">
        <button type="button" class="btn btn-secondary" id="btnCapPrevPage" style="display:none;">Prev</button>
        <button type="button" class="btn btn-secondary" id="btnCapNextPage" style="display:none;">Next</button>
        <button type="button" class="btn btn-secondary" id="btnCapZoomOut" aria-label="Zoom out">&minus;</button>
        <button type="button" class="btn btn-secondary" id="btnCapZoomFit" aria-label="Reset zoom" style="min-width:64px;"><span id="capZoomLabel">100%</span></button>
        <button type="button" class="btn btn-secondary" id="btnCapZoomIn" aria-label="Zoom in">+</button>
        <button type="button" class="btn btn-secondary" id="btnCapFields">Fields</button>
        <button type="button" class="btn btn-primary" id="btnCapViewerClose">Close</button>
      </div>
    </div>
    <div class="cap-viewer-hint" id="capBlockHint" style="display:none;"></div>
    <div class="cap-adjust-controls" id="capAdjustControls" style="display:none;">
      <button type="button" class="btn btn-primary" id="btnCapReadSelection">Read</button>
      <button type="button" class="btn btn-secondary" id="btnCapRedrawSelection">Redraw</button>
    </div>
    <div class="cap-viewer-hint" id="capOcrBusy" style="display:none;">Reading selection…</div>
    <div class="cap-viewer-stage" id="capStage">
      <canvas id="capCanvas"></canvas>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Date</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="date" class="input" id="capDate" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capDate" data-scan-label="Date" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Bank</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capSourceBank" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capSourceBank" data-scan-label="Source Bank" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Bank</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capDestBank" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capDestBank" data-scan-label="Destination Bank" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Account Number</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capSourceAccountNumber" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capSourceAccountNumber" data-scan-label="Source Account Number" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Account Name</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capSourceAccountName" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capSourceAccountName" data-scan-label="Source Account Name" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Account Number</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capDestAccountNumber" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capDestAccountNumber" data-scan-label="Destination Account Number" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Account Name</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capDestAccountName" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capDestAccountName" data-scan-label="Destination Account Name" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Notes (as written on the slip)</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capNotes" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capNotes" data-scan-label="Notes" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Currency</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="capCurrency" value="IDR" maxlength="10" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capCurrency" data-scan-label="Currency" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Transaction Amount (as shown on the bank slip, incl. bank fee if any)</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" inputmode="decimal" class="input input-number-comma" id="capAmount" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capAmount" data-scan-label="Transaction Amount" data-cap-group="disbursement">Scan</button>
    </div>
    <!-- Read-only preview, NOT an input: plain gross amount when there's no
         fee, or "GROSS (NET)" when a fee is picked — e.g. "6,002,500
         (6,000,000)". The NET figure in parentheses is what's actually sent
         as `amount` (and used for Final Amount (IDR)) — see recalcCapAmountPreview(). -->
    <div class="empty-sub" id="capAmountPreview" style="margin-top:var(--space-1);"></div>
  </div>

  <!-- Bank Fee — the slip's total (capAmount, possibly OCR-scanned) is what
       actually left the company account, which can include a transfer fee
       the bank deducted (e.g. a slip reading 6,002,500 where only 6,000,000
       is the real disbursement and 2,500 is the fee). The fee is NOT part of
       what's saved as the transaction's amount — see the NET figure in
       capAmountPreview above. Kept in a separate DB table
       (disbursement_bank_fees) rather than a plain column, same pattern as
       refund_bank_fees (see PROJECT_NOTES.md), so Report can isolate/sum it
       independently later. Unlike the Refund version, Custom here also has a
       Scan button (user request) since the bank fee itself may be printed on
       the slip. -->
  <div class="form-group">
    <div class="label">Bank Fee (transfer fee deducted by the bank, if any)</div>
    <div style="display:flex; gap:var(--space-2); flex-wrap:wrap;">
      <button type="button" class="btn btn-primary btn-cap-fee-opt" data-fee="0">None (Rp 0)</button>
      <button type="button" class="btn btn-secondary btn-cap-fee-opt" data-fee="2500">Rp 2,500</button>
      <button type="button" class="btn btn-secondary btn-cap-fee-opt" data-fee="6500">Rp 6,500</button>
      <button type="button" class="btn btn-secondary btn-cap-fee-opt" data-fee="custom">Custom</button>
    </div>
    <div id="capBankFeeCustomRow" style="display:none; gap:var(--space-2); margin-top:var(--space-2);">
      <input type="text" inputmode="decimal" class="input input-number-comma" id="capBankFeeCustom" placeholder="Custom fee amount" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capBankFeeCustom" data-scan-label="Bank Fee" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group" id="capExchangeRateGroup" style="display:none;">
    <div class="label">Exchange Rate</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" inputmode="decimal" class="input input-number-comma" id="capExchangeRate" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="capExchangeRate" data-scan-label="Exchange Rate" data-cap-group="disbursement">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Final Amount (IDR)</div>
    <input type="text" inputmode="decimal" class="input input-number-comma" id="capFinalAmountIdr">
    <div class="empty-sub">Auto-calculated from Amount &times; Exchange Rate when Currency isn't IDR — still editable.</div>
    <!-- Same "gross (net)" pattern as capAmountPreview above the Transaction
         Amount field — shows the IDR total WITH the bank fee folded back in,
         next to the net figure the input itself holds. Only populated when
         there IS a bank fee (user request, 16 Nov 2026); otherwise left
         empty, since the input already shows the one number that matters. -->
    <div class="empty-sub" id="capFinalAmountPreview"></div>
  </div>

  <div class="empty-sub" id="capError" style="display:none; color:var(--danger);"></div>

  <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
    <button type="button" class="btn btn-primary" id="btnCapSave">Save Transaction</button>
  </div>
</div>


<!-- Invoice Payment — Document capture. Reuses the SAME upload/viewer/OCR
     engine as Disbursement above (capViewerWrap, capCanvas, capFieldPickerOverlay):
     only one of the two wizards is ever open at a time, so the shared viewer
     is simply repointed by activeCapGroup. Opened from a "+ Add Payment"
     button on an invoice in Sales Transaction > Customers. -->
<div class="card" id="viewInvoicePaymentCapture" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Record Payment — <span id="payCapInvoiceLabel"></span></div>
    <button type="button" class="btn btn-secondary" id="btnPayCapBack">Back</button>
  </div>

  <div class="empty-sub" id="payCapOutstanding" style="margin-bottom:var(--space-3);"></div>

  <div class="form-group">
    <div class="label">Proof of Payment (PDF or Image)</div>
    <input type="file" class="input" id="payCapFileInput" accept="application/pdf,image/*">
    <button type="button" class="btn btn-secondary" id="btnPayCapOpenViewer" style="display:none; margin-top:var(--space-2);">View Document</button>
  </div>

  <div class="form-group">
    <div class="label">Payment Date</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="date" class="input" id="payCapDate" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapDate" data-scan-label="Payment Date" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Amount</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" inputmode="decimal" class="input input-number-comma" id="payCapAmount" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapAmount" data-scan-label="Amount" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Bank</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapSourceBank" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapSourceBank" data-scan-label="Source Bank" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Account Name</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapSourceAccountName" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapSourceAccountName" data-scan-label="Source Account Name" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Bank</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapDestBank" list="payCapDestBankList" style="flex:1;">
      <datalist id="payCapDestBankList"></datalist>
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapDestBank" data-scan-label="Destination Bank" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Account Number</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapDestAccountNumber" list="payCapDestAccountNumberList" style="flex:1;">
      <datalist id="payCapDestAccountNumberList"></datalist>
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapDestAccountNumber" data-scan-label="Destination Account Number" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Destination Account Name</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapDestAccountName" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapDestAccountName" data-scan-label="Destination Account Name" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Notes</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="payCapNotes" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="payCapNotes" data-scan-label="Notes" data-cap-group="payment">Scan</button>
    </div>
  </div>

  <div class="empty-sub" id="payCapError" style="display:none; color:var(--danger);"></div>

  <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
    <button type="button" class="btn btn-primary" id="btnPayCapSave">Save Payment</button>
  </div>
</div>


<!-- Refund — Transfer capture. Reuses the SAME upload/viewer/OCR engine as
     Disbursement/Invoice Payment above (capViewerWrap, capCanvas,
     capFieldPickerOverlay): only one wizard is ever open at a time, the
     shared viewer is simply repointed by activeCapGroup. Matches the
     SOURCE account number against Company Bank Accounts — same direction as
     Disbursement (this is money LEAVING the business), see ACCT_LOOKUP.refund
     below. No "Destination" fields: invoice_refunds has no destination_*
     columns, so the customer's own receiving account isn't captured
     structurally here, only on the proof image/PDF itself. Opened from the
     "Refund" button on a customer's Credit Balance row (Sales Transaction >
     Customers), after "Transfer" is picked in refundMethodChoiceOverlay.
     Posts to the SAME ajax/create_refund.php as the Cash form (refundOverlay
     above), with method fixed to "TRANSFER". Has an optional Bank Fee picker
     (0 / 2,500 / 6,500 / custom) — see the comment above that form-group —
     because the OCR-scanned Amount is the slip's gross total, which can
     include a transfer fee; the NET amount (gross minus fee) is what's sent
     as `amount` to create_refund.php, and the fee itself is sent separately
     as `bank_fee` to be stored in its own table (refund_bank_fees, 8 Nov
     2026, see PROJECT_NOTES.md). -->
<div class="card" id="viewRefundCapture" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Refund (Transfer) — <span id="refCapCustomerLabel"></span></div>
    <button type="button" class="btn btn-secondary" id="btnRefCapBack">Back</button>
  </div>

  <div class="empty-sub" id="refCapAvailable" style="margin-bottom:var(--space-3);"></div>

  <div class="form-group">
    <div class="label">Proof of Transfer (PDF or Image)</div>
    <input type="file" class="input" id="refCapFileInput" accept="application/pdf,image/*">
    <button type="button" class="btn btn-secondary" id="btnRefCapOpenViewer" style="display:none; margin-top:var(--space-2);">View Document</button>
  </div>

  <div class="form-group">
    <div class="label">Refund Date</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="date" class="input" id="refCapDate" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapDate" data-scan-label="Refund Date" data-cap-group="refund">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Amount (as shown on the transfer slip, incl. bank fee if any)</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" inputmode="decimal" class="input input-number-comma" id="refCapAmount" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapAmount" data-scan-label="Amount" data-cap-group="refund">Scan</button>
    </div>
    <!-- Read-only preview, NOT an input (can't be typed into/touched directly):
         plain gross amount when there's no fee, or "GROSS (NET)" when a fee
         is picked — e.g. "10,002,500 (10,000,000)". The NET figure in
         parentheses is what actually gets sent as `amount` to
         create_refund.php / posts to the customer's credit_balance; see
         recalcRefCapNet(). -->
    <div class="empty-sub" id="refCapAmountPreview" style="margin-top:var(--space-1);"></div>
  </div>

  <!-- Bank Fee — the slip's total (refCapAmount, possibly OCR-scanned) is what
       actually left the company account, which can include a transfer fee the
       bank deducted (e.g. a slip reading 6,002,500 where only 6,000,000 is the
       real refund and 2,500 is the fee). The fee is NOT part of what reduces
       the customer's credit_balance — see the NET figure in
       refCapAmountPreview above. Kept in a separate DB table
       (refund_bank_fees) rather than a plain column so Report can
       isolate/sum it independently later (user request, 8 Nov 2026). -->
  <div class="form-group">
    <div class="label">Bank Fee (transfer fee deducted by the bank, if any)</div>
    <div style="display:flex; gap:var(--space-2); flex-wrap:wrap;">
      <button type="button" class="btn btn-primary btn-ref-fee-opt" data-fee="0">None (Rp 0)</button>
      <button type="button" class="btn btn-secondary btn-ref-fee-opt" data-fee="2500">Rp 2,500</button>
      <button type="button" class="btn btn-secondary btn-ref-fee-opt" data-fee="6500">Rp 6,500</button>
      <button type="button" class="btn btn-secondary btn-ref-fee-opt" data-fee="custom">Custom</button>
    </div>
    <input type="text" inputmode="decimal" class="input input-number-comma" id="refCapBankFeeCustom" placeholder="Custom fee amount" style="display:none; margin-top:var(--space-2);">
  </div>

  <div class="form-group">
    <div class="label">Source Bank (your company account sending the refund)</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="refCapSourceBank" list="refCapSourceBankList" style="flex:1;">
      <datalist id="refCapSourceBankList"></datalist>
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapSourceBank" data-scan-label="Source Bank" data-cap-group="refund">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Account Number</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="refCapSourceAccountNumber" list="refCapSourceAccountNumberList" style="flex:1;">
      <datalist id="refCapSourceAccountNumberList"></datalist>
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapSourceAccountNumber" data-scan-label="Source Account Number" data-cap-group="refund">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Source Account Name</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="refCapSourceAccountName" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapSourceAccountName" data-scan-label="Source Account Name" data-cap-group="refund">Scan</button>
    </div>
  </div>

  <div class="form-group">
    <div class="label">Notes</div>
    <div style="display:flex; gap:var(--space-2);">
      <input type="text" class="input input-uppercase" id="refCapNotes" style="flex:1;">
      <button type="button" class="btn btn-secondary btn-cap-scan" data-scan-field="refCapNotes" data-scan-label="Notes" data-cap-group="refund">Scan</button>
    </div>
  </div>

  <div class="empty-sub" id="refCapError" style="display:none; color:var(--danger);"></div>

  <div style="display:flex; gap:var(--space-3); justify-content:flex-end; margin-top:var(--space-5);">
    <button type="button" class="btn btn-primary" id="btnRefCapSave">Save Refund</button>
  </div>
</div>


<!-- Sales Transaction — tabbed: New Order (paste the WhatsApp message) + Customers
     (per-customer totals and order history per invoice). Same placement pattern as
     viewCustomerList: a plain .card shown/hidden via showOnlyView(), not a modal. -->
<div class="card" id="viewSalesTransaction" style="width:100%; display:none;">
  <div class="panel-header">
    <div class="panel-title">Sales Transaction</div>
    <button type="button" class="btn btn-secondary" id="btnBackToEntryFromSales">Back</button>
  </div>

  <style>
    #stTabGroup {
      display: flex;
      width: 100%;
      gap: var(--space-2);
      margin-bottom: var(--space-4);
      background: none;
      padding: 0;
    }
    #stTabGroup .tab {
      flex: 1 1 0;
      text-align: center;
      padding: var(--space-3) var(--space-4);
      border-radius: var(--radius-md);
      background: var(--bg-recessed);
      box-shadow: inset 3px 3px 6px var(--shadow-dark), inset -2px -2px 5px var(--shadow-light);
      color: var(--text-secondary);
      font-size: var(--text-sm);
      font-weight: 600;
      cursor: pointer;
      transition: color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
    }
    #stTabGroup .tab:hover { color: var(--text-primary); }
    #stTabGroup .tab.active {
      background: var(--bg-surface);
      color: var(--accent);
      box-shadow: 5px 5px 10px var(--shadow-dark), -4px -4px 8px var(--shadow-light);
    }
    #viewSalesTransaction textarea.input { resize: vertical; min-height: 120px; line-height: 1.4; }
    #viewSalesTransaction .st-item-row {
      padding: var(--space-3) 0;
      border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    #viewSalesTransaction .st-item-row:last-child { border-bottom: none; }
    #viewSalesTransaction .st-item-line {
      font-size: var(--text-xs);
      color: var(--text-muted);
      margin-bottom: var(--space-1);
      word-break: break-word;
    }
    #viewSalesTransaction .st-item-main {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: var(--space-2);
    }
    #viewSalesTransaction .st-item-name {
      flex: 1 1 150px;
      font-size: var(--text-sm);
      font-weight: 600;
    }
    #viewSalesTransaction .st-item-name.unresolved { color: var(--warning); }
    #viewSalesTransaction .st-item-qty { width: 84px; flex: 0 0 auto; text-align: right; }
    #viewSalesTransaction .st-item-unit {
      min-width: 46px;
      font-size: var(--text-sm);
      color: var(--text-secondary);
    }
    #viewSalesTransaction .st-mini-btn { padding: var(--space-2) var(--space-3); }
    #viewSalesTransaction .st-section-label {
      margin-top: var(--space-3);
      padding-top: var(--space-3);
      border-top: 1px solid rgba(255,255,255,0.08);
      font-size: var(--text-sm);
      color: var(--text-muted);
    }
    #viewSalesTransaction .st-mov {
      padding: var(--space-2) 0;
      border-bottom: 1px solid rgba(255,255,255,0.03);
      font-size: var(--text-sm);
    }
    #viewSalesTransaction .st-mov:last-child { border-bottom: none; }
    #viewSalesTransaction .st-mov-top {
      display: flex;
      justify-content: space-between;
      gap: var(--space-3);
    }
    #viewSalesTransaction .st-mov-sub {
      font-size: var(--text-xs);
      color: var(--text-muted);
      margin-top: 2px;
      word-break: break-word;
    }
    #viewSalesTransaction .st-value { word-break: normal; }
    #viewSalesTransaction .rt-item-avail {
      font-size: var(--text-xs);
      color: var(--text-muted);
      margin-top: 2px;
    }
    #viewSalesTransaction .rt-item-avail.rt-item-avail-bad { color: var(--danger); }

    /* Lot-based return allocation rows (22 Sep 2026) — one per pickup a
       product line can be split against, shown under its item row. */
    #viewSalesTransaction .rt-alloc-box {
      display: flex;
      flex-direction: column;
      gap: var(--space-2, 6px);
      margin-top: var(--space-2, 6px);
      padding-left: var(--space-3, 12px);
      border-left: 2px solid rgba(255,255,255,0.08);
    }
    #viewSalesTransaction .rt-alloc-row {
      display: flex;
      align-items: center;
      gap: var(--space-2, 6px);
      flex-wrap: wrap;
    }
    #viewSalesTransaction .rt-alloc-row.rt-alloc-disabled { opacity: 0.45; }
    #viewSalesTransaction .rt-alloc-label {
      flex: 1 1 220px;
      font-size: var(--text-xs);
      color: var(--text-muted);
    }
    #viewSalesTransaction .rt-alloc-qty,
    #viewSalesTransaction .rt-alloc-price {
      width: 100px;
      flex: 0 0 auto;
      text-align: right;
    }
    #viewSalesTransaction .rt-alloc-total {
      font-size: var(--text-xs);
      color: var(--text-muted);
      margin-top: 2px;
    }
    #viewSalesTransaction .rt-alloc-total.rt-item-avail-bad { color: var(--danger); }

    /* Returns tab: one collapsible card per product line (accordion — only
       one open at a time), so a multi-product return doesn't turn into one
       long scroll. Must be marked "Reviewed" (see rt-line-review-row below)
       before Review Return is enabled. */
    #viewSalesTransaction .rt-line-card {
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: var(--radius-md, 10px);
      padding: var(--space-3);
      margin-bottom: var(--space-3);
      transition: border-color 0.15s ease, background 0.15s ease;
    }
    #viewSalesTransaction .rt-line-card:last-child { margin-bottom: 0; }
    #viewSalesTransaction .rt-line-card.st-open {
      border-color: var(--accent, #6b8afd);
      background: rgba(107,138,253,0.06);
    }
    #viewSalesTransaction .rt-line-card.rt-line-reviewed {
      border-color: var(--success, #3ecf8e);
    }
    #viewSalesTransaction .rt-line-card.rt-line-reviewed.st-open {
      background: rgba(62,207,142,0.07);
    }
    #viewSalesTransaction .rt-line-head-top {
      display: flex;
      align-items: center;
      gap: var(--space-2);
    }
    #viewSalesTransaction .rt-line-head-top .st-collapsible-title {
      flex: 1 1 auto;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    #viewSalesTransaction .rt-line-head-top .badge { flex-shrink: 0; }
    #viewSalesTransaction .rt-line-card .st-item-line {
      padding-top: var(--space-1);
    }
    #viewSalesTransaction .rt-line-status-msg {
      margin-top: var(--space-3);
      padding-top: var(--space-2);
      border-top: 1px dashed rgba(255,255,255,0.08);
      color: var(--warning);
    }

    /* Customers tab: per-product summary, three stacked lines (actual net,
       gross taken, returned) instead of one packed line. Collapsible —
       default collapsed, accordion (one open at a time); the header always
       shows the product name plus an Actual preview even while collapsed. */
    #viewSalesTransaction .st-product-summary-card {
      border: 1px solid rgba(255,255,255,0.06);
      border-radius: var(--radius-md, 10px);
      padding: var(--space-3);
      margin-bottom: var(--space-2);
    }
    #viewSalesTransaction .st-product-summary-card:last-child { margin-bottom: 0; }
    #viewSalesTransaction .st-product-summary-head-top {
      display: flex;
      align-items: center;
      gap: var(--space-2);
    }
    #viewSalesTransaction .st-product-summary-headtext {
      flex: 1 1 auto;
      min-width: 0;
    }
    #viewSalesTransaction .st-product-summary-name {
      font-weight: 600;
    }
    #viewSalesTransaction .st-product-summary-actual-preview {
      font-size: var(--text-xs);
      color: var(--text-muted);
      margin-top: 2px;
    }
    #viewSalesTransaction .st-product-summary-card .st-collapsible-body {
      margin-top: var(--space-3);
      padding-top: var(--space-2);
      border-top: 1px dashed rgba(255,255,255,0.08);
    }

    .st-order-pick-card {
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: var(--radius-md, 10px);
      padding: var(--space-3);
      margin-bottom: var(--space-3);
      cursor: pointer;
      transition: border-color 0.15s ease, background 0.15s ease;
    }
    .st-order-pick-card:hover,
    .st-order-pick-card:focus-visible {
      border-color: var(--accent, #6b8afd);
      background: rgba(255,255,255,0.03);
    }
    .st-order-pick-top {
      display: flex;
      justify-content: space-between;
      gap: var(--space-2);
      font-size: var(--text-sm);
      color: var(--text-secondary);
      margin-bottom: var(--space-2);
    }

    /* Customers tab > Invoices: one card per order (grouped from the flat
       logistic_movements rows), not one box per product line. Same visual
       language as .st-order-pick-card but not clickable — this is a read-
       only history list, not a picker. */
    .st-order-group-card {
      border: 1px solid rgba(255,255,255,0.08);
      border-radius: var(--radius-md, 10px);
      padding: var(--space-3);
      margin-bottom: var(--space-3);
    }
    .st-order-group-card:last-child { margin-bottom: 0; }
    .st-order-group-top {
      display: flex;
      justify-content: space-between;
      gap: var(--space-2);
      font-size: var(--text-sm);
      color: var(--text-secondary);
      margin-bottom: var(--space-2);
    }
    .st-order-group-card .st-mov:last-child { border-bottom: none; }

    /* Collapsible order cards (Customers history + Update Existing Order
       picker). Header is always visible; body shows only when .st-open.
       Single click = accordion (others close), double click = open without
       closing the others. */
    .st-collapsible .st-collapsible-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: var(--space-2);
      font-size: var(--text-sm);
      color: var(--text-secondary);
      cursor: pointer;
      user-select: none;
      -webkit-user-select: none;
    }
    .st-collapsible .st-collapsible-title { flex: 1; min-width: 0; }
    .st-collapsible .st-collapsible-chevron { flex-shrink: 0; transition: transform 0.15s ease; }
    .st-collapsible.st-open .st-collapsible-chevron { transform: rotate(180deg); }
    .st-collapsible .st-collapsible-body { display: none; margin-top: var(--space-2); }
    .st-collapsible.st-open .st-collapsible-body { display: block; }
    .st-order-pick-card.st-collapsible { cursor: default; }
  </style>
  <div class="tab-group" id="stTabGroup">
    <div class="tab active" data-st-tab="order">New Order</div>
    <div class="tab" data-st-tab="booking">Booking</div>
    <div class="tab" data-st-tab="returns">Returns</div>
    <div class="tab" data-st-tab="customers">Customers</div>
  </div>

  <!-- Tab 1: New Order -->
  <div id="stTabPanelOrder">
    <div class="empty-sub" id="stSuccessBox" style="display:none; color:var(--success); margin-bottom:var(--space-3);"></div>

    <div class="form-group">
      <div class="label">Customer</div>
      <select class="select" id="stCustomer">
        <option value="">-- select customer --</option>
      </select>
    </div>

    <div class="form-group">
      <div class="label">Order Message (WhatsApp)</div>
      <textarea class="input" id="stMessage" rows="6" placeholder="Paste the order message here"></textarea>
    </div>
    <div class="empty-sub" id="stReadError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
    <div style="display:flex; justify-content:flex-end; margin-bottom:var(--space-2);">
      <button type="button" class="btn btn-secondary" id="btnStRead">Read Message</button>
    </div>

    <div id="stParsedBox" style="display:none;">
      <div class="form-group">
        <div class="label">Driver</div>
        <input type="text" class="input input-uppercase" id="stDriver" maxlength="150" placeholder="e.g. PAK FADLUN" autocomplete="off">
      </div>
      <div class="form-group">
        <div class="label">Police Number</div>
        <input type="text" class="input input-uppercase" id="stPolice" maxlength="30" placeholder="e.g. BL 8392 N" autocomplete="off">
      </div>

      <div class="label">Products</div>
      <div id="stItemList"></div>
      <div class="empty-sub" id="stItemEmpty" style="display:none;">No product lines were found in this message.</div>
      <div class="empty-sub" id="stIgnoredBox" style="display:none; margin-top:var(--space-2);"></div>

      <div class="form-group" style="margin-top:var(--space-4);">
        <div class="label">Order Date</div>
        <input type="date" class="input" id="stOrderDate">
      </div>

      <div class="form-group">
        <label style="display:flex; align-items:center; gap:var(--space-2); font-size:var(--text-sm); color:var(--text-secondary);">
          <input type="checkbox" id="stForceNewInvoice">
          <span>Open as a new invoice (instead of adding to this customer's current open invoice)</span>
        </label>
      </div>

      <div class="empty-sub" id="stReviewError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
      <div style="display:flex; justify-content:flex-end; margin-top:var(--space-4);">
        <button type="button" class="btn btn-primary" id="btnStReview">Review Order</button>
      </div>
    </div>
  </div>

  <!-- Tab: Booking — customer pays DP (full or partial) for qty of specific
       products; stock is RESERVED immediately (remaining_primary_qty /
       defective_qty goes down) but nothing leaves the warehouse yet — no
       logistic_movements row, total_taken_qty unchanged. Releasing the
       reserved stock (partially or fully) is a separate feature, not built
       yet. See ajax/create_booking.php. -->
  <div id="stTabPanelBooking" style="display:none;">
    <div class="empty-sub" id="bkSuccessBox" style="display:none; color:var(--success); margin-bottom:var(--space-3);"></div>

    <div class="form-group">
      <div class="label">Customer</div>
      <select class="select" id="bkCustomer">
        <option value="">-- select customer --</option>
      </select>
    </div>

    <div class="form-group">
      <div class="label">Booking Date</div>
      <input type="date" class="input" id="bkDate">
    </div>

    <div class="label">Products</div>
    <div class="form-group" style="display:flex; gap:var(--space-2); align-items:flex-end; flex-wrap:wrap;">
      <div style="flex:2; min-width:180px;">
        <select class="select" id="bkProductSelect">
          <option value="">-- select product --</option>
        </select>
      </div>
      <div style="flex:1; min-width:100px;">
        <input type="text" inputmode="decimal" class="input input-number-comma" id="bkQtyInput" placeholder="Qty">
      </div>
      <button type="button" class="btn btn-secondary" id="btnBkAddItem">+ Add</button>
    </div>
    <div class="empty-sub" id="bkAddError" style="display:none; color:var(--danger);"></div>

    <div id="bkItemList"></div>
    <div class="empty-sub" id="bkItemEmpty">No products added yet.</div>
    <div class="empty-sub" style="margin-top:var(--space-2);">DP / payment is added afterwards from the Customers tab (+ Add Payment on this booking's invoice) — upload the slip there, same as any other invoice, and it can be paid in several installments.</div>

    <div class="empty-sub" id="bkReviewError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
    <div style="display:flex; justify-content:flex-end; margin-top:var(--space-4);">
      <button type="button" class="btn btn-primary" id="btnBkReview">Review Booking</button>
    </div>
  </div>

  <!-- Tab: Returns — same read-message flow as New Order, but the goods are
       coming BACK from the customer. Not tied to any specific order/invoice
       (bebas, per user decision 21 Sep 2026); price is picked/typed by hand
       per line instead of pulled from customer_item_prices. -->
  <div id="stTabPanelReturns" style="display:none;">
    <div class="empty-sub" id="rtSuccessBox" style="display:none; color:var(--success); margin-bottom:var(--space-3);"></div>

    <div class="form-group">
      <div class="label">Customer</div>
      <select class="select" id="rtCustomer">
        <option value="">-- select customer --</option>
      </select>
    </div>

    <div class="form-group">
      <div class="label">Return Message (WhatsApp)</div>
      <textarea class="input" id="rtMessage" rows="6" placeholder="Paste the return message here"></textarea>
    </div>
    <div class="empty-sub" id="rtReadError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
    <div style="display:flex; justify-content:flex-end; margin-bottom:var(--space-2);">
      <button type="button" class="btn btn-secondary" id="btnRtRead">Read Message</button>
    </div>

    <div id="rtParsedBox" style="display:none;">
      <div class="form-group">
        <div class="label">Driver</div>
        <input type="text" class="input input-uppercase" id="rtDriver" maxlength="150" placeholder="e.g. PAK FADLUN" autocomplete="off">
      </div>
      <div class="form-group">
        <div class="label">Police Number</div>
        <input type="text" class="input input-uppercase" id="rtPolice" maxlength="30" placeholder="e.g. BL 8392 N" autocomplete="off">
      </div>

      <div class="label">Products Returned</div>
      <div id="rtItemList"></div>
      <div class="empty-sub" id="rtItemEmpty" style="display:none;">No product lines were found in this message.</div>
      <div class="empty-sub" id="rtIgnoredBox" style="display:none; margin-top:var(--space-2);"></div>

      <div class="form-group" style="margin-top:var(--space-4);">
        <div class="label">Return Date</div>
        <input type="date" class="input" id="rtReturnDate">
      </div>

      <div class="form-group">
        <div class="label">Invoice</div>
        <select class="select" id="rtInvoiceSelect">
          <option value="">Auto (this customer's open invoice, or a new one)</option>
        </select>
        <div class="empty-sub">Only matters if this customer has more than one open invoice — pick which one this return/discount should post against.</div>
      </div>

      <div class="empty-sub" id="rtReviewError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
      <div style="display:flex; justify-content:flex-end; margin-top:var(--space-4);">
        <button type="button" class="btn btn-primary" id="btnRtReview">Review Return</button>
      </div>
    </div>
  </div>


  <!-- Tab 2: Customers — one collapsible card per customer, loaded when opened -->
  <div id="stTabPanelCustomers" style="display:none;">
    <div class="accordion-list" id="stCustList"></div>
    <div class="empty-state" id="stCustEmpty" style="display:none;">
      <div class="empty-title">No customers yet</div>
      <div class="empty-sub">Add customers from Customer List first.</div>
    </div>
  </div>
</div>

</div> <!-- /.menu-section[data-section="transactions"] -->

<!-- ============================================================
     Fly windows (modals) — deliberately OUTSIDE .menu-section above.
     If nested inside it, they'd stay unrenderable whenever the section
     itself is display:none (an ancestor's display:none hides descendants
     no matter what the child's own inline style says).
     ============================================================ -->

<div class="modal-overlay" id="txnEntryOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header" style="display:flex; align-items:center; justify-content:space-between;">
      <div class="modal-title">Transactions</div>
      <button type="button" class="btn-icon" id="btnCloseEntryOverlay" aria-label="Close" style="font-size:18px; line-height:1; font-weight:700;">
        &times;
      </button>
    </div>
    <div class="modal-body">
      <button type="button" class="btn btn-primary" id="btnOpenCreateActivityCode">
        Create Activity Code
      </button>
      <button type="button" class="btn btn-secondary" id="btnOpenInputTransaction">
        Input Transaction
      </button>
      <button type="button" class="btn btn-secondary" id="btnOpenCustomerList">
        Customer List
      </button>
    </div>
  </div>
</div>

<div class="modal-overlay" id="txnPasswordOverlay" style="display:none;">
  <div class="modal" style="max-width:360px;">
    <div class="modal-header">
      <div class="modal-title">Confirm Password</div>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Enter your password to continue</div>
        <input type="password" class="input" id="txnPasswordInput" autocomplete="current-password">
      </div>
      <div class="empty-sub" id="txnPasswordError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnPasswordCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnPasswordConfirm">Confirm</button>
    </div>
  </div>
</div>

<!-- Delete Customer — confirmation + data-loss warning + password re-check.
     Separate from txnPasswordOverlay on purpose: that one gates ENTRY into a
     flow (password checked once, then the whole form is usable), this one
     gates a single destructive action, so the password is checked directly
     against ajax/delete_customer.php at the moment of deletion. -->
<div class="modal-overlay" id="txnDeleteCustomerOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header">
      <div class="modal-title">Delete Customer</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="color:var(--danger); margin-bottom:var(--space-3);">
        You're about to permanently delete <strong id="delCustomerName">this customer</strong>.
        This cannot be undone and all associated data will be lost.
      </div>
      <div class="form-group">
        <div class="label">Enter your password to confirm</div>
        <input type="password" class="input" id="delCustomerPasswordInput" autocomplete="current-password">
      </div>
      <div class="empty-sub" id="delCustomerError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDeleteCustomerCancel">Cancel</button>
      <button type="button" class="btn btn-danger" id="btnDeleteCustomerConfirm">Delete</button>
    </div>
  </div>
</div>

<!-- Itemized Pricing — Add Price form. No reverify needed here (same as
     Create New Logistic): only Edit/Delete of an existing entry below are
     reverify-gated. Product dropdown lists every registered logistic
     (ajax/list_priceable_products.php), Unit auto-fills from the selected
     product and is NOT user-editable (snapshotted server-side too). -->
<div class="modal-overlay" id="itemPriceAddOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Add Itemized Price</div></div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Customer</div>
        <input type="text" class="input" id="itemPriceAddCustomerLabel" disabled>
      </div>
      <div class="form-group">
        <div class="label">Product</div>
        <select class="select" id="itemPriceAddProduct">
          <option value="">-- select product --</option>
        </select>
      </div>
      <div class="form-group">
        <div class="label">Price</div>
        <input type="text" inputmode="decimal" class="input input-number-comma" id="itemPriceAddPrice" placeholder="Price">
      </div>
      <div class="form-group">
        <div class="label">Date</div>
        <input type="date" class="input" id="itemPriceAddDate">
      </div>
      <div class="form-group">
        <div class="label">Unit</div>
        <input type="text" class="input" id="itemPriceAddUnit" disabled placeholder="-- select a product first --">
      </div>
      <div class="empty-sub" id="itemPriceAddError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnItemPriceAddCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnItemPriceAddSave">Save</button>
    </div>
  </div>
</div>

<!-- Sales Transaction > Customers > invoice "Print": pick which company bank
     accounts appear on the printed invoice BEFORE the invoice page opens.
     Grouped Rupiah / foreign currency, then by account name. -->
<div class="modal-overlay" id="invPrintOverlay" style="display:none;">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header"><div class="modal-title">Bank Accounts on Invoice</div></div>
    <div class="modal-body">
      <div class="empty-sub" style="margin-bottom:var(--space-3);">
        Tick the accounts the customer can transfer to. You can pick several, or none.
      </div>
      <div id="invPrintBody" style="max-height:55vh; overflow-y:auto;"></div>
      <div class="empty-sub" id="invPrintError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnInvPrintCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnInvPrintOpen">Open Invoice</button>
    </div>
  </div>
</div>

<!-- Refund — cash given back from a customer's credit_balance (credit comes
     from a return/price adjustment that had no open invoice to reduce, see
     PROJECT_NOTES.md 1 Okt 2026). Proof is OPTIONAL: sometimes it's a bank
     transfer with a slip, sometimes just a note — unlike Add Payment above,
     this does NOT reuse the OCR capture engine; it's a plain small form. -->
<div class="modal-overlay" id="refundOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Refund <span id="refundCustomerLabel"></span></div></div>
    <div class="modal-body">
      <div class="empty-sub" id="refundAvailable" style="margin-bottom:var(--space-2);"></div>
      <div class="form-group">
        <div class="label">Refund Date</div>
        <input type="date" class="input" id="refundDate">
      </div>
      <div class="form-group">
        <div class="label">Amount</div>
        <input type="text" inputmode="decimal" class="input input-number-comma" id="refundAmount">
      </div>
      <div class="form-group">
        <div class="label">Method</div>
        <input type="text" class="input input-uppercase" id="refundMethod" placeholder="e.g. CASH, TRANSFER BCA">
      </div>
      <div class="form-group">
        <div class="label">Source Account (optional — leave as "No account" if there's no transfer)</div>
        <select class="select" id="refundSourceAccount">
          <option value="">No account / no transfer proof</option>
        </select>
      </div>
      <div class="form-group">
        <div class="label">Notes</div>
        <input type="text" class="input input-uppercase" id="refundNotes">
      </div>
      <div class="form-group">
        <div class="label">Proof (optional)</div>
        <input type="file" class="input" id="refundProofFile" accept="application/pdf,image/*">
      </div>
      <div class="empty-sub" id="refundError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnRefundCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnRefundSave">Save Refund</button>
    </div>
  </div>
</div>

<!-- Refund — Cash vs Transfer choice, shown first whenever the "Refund"
     button on a customer's Credit Balance row is clicked. Cash goes to the
     plain form above (refundOverlay); Transfer goes to the OCR capture
     wizard (viewRefundCapture, further down). -->
<div class="modal-overlay" id="refundMethodChoiceOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header"><div class="modal-title">Refund <span id="refundChoiceCustomerLabel"></span></div></div>
    <div class="modal-body">
      <div class="empty-sub" id="refundChoiceIntro" style="margin-bottom:var(--space-3);"></div>
    </div>
    <div class="modal-footer" style="flex-wrap:wrap; gap:var(--space-2);">
      <button type="button" class="btn btn-ghost" id="btnRefundChoiceCancel">Cancel</button>
      <button type="button" class="btn btn-secondary" id="btnRefundChoiceCash">Cash</button>
      <button type="button" class="btn btn-primary" id="btnRefundChoiceTransfer">Transfer</button>
    </div>
  </div>
</div>

<!-- Apply Credit — move part/all of a customer's credit_balance onto one of
     their OPEN invoices (no file; nothing new was paid in, it's a
     reallocation). Appears as a payment in that invoice's history, method
     "CREDIT BALANCE" — see apply_customer_credit.php. -->
<div class="modal-overlay" id="applyCreditOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Apply Credit \u2014 <span id="applyCreditInvoiceLabel"></span></div></div>
    <div class="modal-body">
      <div class="empty-sub" id="applyCreditAvailable" style="margin-bottom:var(--space-2);"></div>
      <div class="form-group">
        <div class="label">Amount</div>
        <input type="text" inputmode="decimal" class="input input-number-comma" id="applyCreditAmount">
      </div>
      <div class="form-group">
        <div class="label">Notes</div>
        <input type="text" class="input input-uppercase" id="applyCreditNotes">
      </div>
      <div class="empty-sub" id="applyCreditError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnApplyCreditCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnApplyCreditSave">Apply</button>
    </div>
  </div>
</div>

<!-- Itemized Pricing — re-verify password: shared gate before Edit or
     Delete on a price entry, mirrors logReverifyOverlay in
     logistic_content.php (aos_require_recent_reverify(), 120s window). -->
<div class="modal-overlay" id="itemPriceReverifyOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Confirm Password</div></div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Enter your password to continue</div>
        <input type="password" class="input" id="itemPriceReverifyPassword" placeholder="Password">
      </div>
      <div class="empty-sub" id="itemPriceReverifyError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnItemPriceReverifyCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnItemPriceReverifyConfirm">Confirm</button>
    </div>
  </div>
</div>

<!-- Itemized Pricing — Edit: opens only after itemPriceReverifyOverlay
     succeeds. Product/Unit are fixed (see update_customer_item_price.php),
     only Price and Date can change. -->
<div class="modal-overlay" id="itemPriceEditOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Edit Itemized Price</div></div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Product</div>
        <input type="text" class="input" id="itemPriceEditProductLabel" disabled>
      </div>
      <div class="form-group">
        <div class="label">Price</div>
        <input type="text" inputmode="decimal" class="input input-number-comma" id="itemPriceEditPrice" placeholder="Price">
      </div>
      <div class="form-group">
        <div class="label">Date</div>
        <input type="date" class="input" id="itemPriceEditDate">
      </div>
      <div class="empty-sub" id="itemPriceEditError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnItemPriceEditCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnItemPriceEditSave">Save</button>
    </div>
  </div>
</div>

<!-- Itemized Pricing — Delete confirmation: opens only after
     itemPriceReverifyOverlay succeeds. -->
<div class="modal-overlay" id="itemPriceDeleteOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Delete Itemized Price</div></div>
    <div class="modal-body">
      <div class="empty-sub" id="itemPriceDeleteWarning" style="color:var(--danger);"></div>
      <div class="empty-sub" id="itemPriceDeleteError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnItemPriceDeleteCancel">Cancel</button>
      <button type="button" class="btn btn-danger" id="btnItemPriceDeleteConfirm">Delete</button>
    </div>
  </div>
</div>

<!-- Delete Activity Code — confirmation + data-loss warning + password
     re-check. Same pattern as txnDeleteCustomerOverlay above. -->
<div class="modal-overlay" id="txnDeleteActivityCodeOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header">
      <div class="modal-title">Delete Activity Code</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="color:var(--danger); margin-bottom:var(--space-3);">
        You're about to permanently delete <strong id="delActivityName">this activity code</strong>.
        This cannot be undone and all associated data will be lost.
      </div>
      <div class="form-group">
        <div class="label">Enter your password to confirm</div>
        <input type="password" class="input" id="delActivityPasswordInput" autocomplete="current-password">
      </div>
      <div class="empty-sub" id="delActivityError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDeleteActivityCancel">Cancel</button>
      <button type="button" class="btn btn-danger" id="btnDeleteActivityConfirm">Delete</button>
    </div>
  </div>
</div>

<!-- Manage Departments — add / edit / delete department options -->
<div class="modal-overlay" id="txnManageDeptOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header" style="display:flex; align-items:center; justify-content:space-between;">
      <div class="modal-title">Manage Departments</div>
      <button type="button" class="btn-icon" id="btnCloseManageDept" aria-label="Close" style="font-size:18px; line-height:1; font-weight:700;">
        &times;
      </button>
    </div>
    <div class="modal-body">
      <div id="deptList" style="display:flex; flex-direction:column; gap:var(--space-2);">
        <!-- rows injected by JS -->
      </div>

      <div class="empty-sub" id="deptManageError" style="display:none; color:var(--danger);"></div>

      <div class="form-group" style="margin-top:var(--space-3);">
        <div class="label">Add New Department</div>
        <div style="display:flex; gap:var(--space-2);">
          <input type="text" class="input" id="deptNewLabel" maxlength="50" placeholder="e.g. PACKING" style="flex:1; text-transform:uppercase;">
          <button type="button" class="btn btn-primary" id="btnDeptAdd">Add</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================
     Transaction Logging — category chooser + Disbursement wizard.
     Sales Transaction / Other flows are not built yet; their buttons
     below intentionally show a "coming soon" placeholder for now. -->
<div class="modal-overlay" id="txnCategoryOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header" style="display:flex; align-items:center; justify-content:space-between;">
      <div class="modal-title">Input Transaction</div>
      <button type="button" class="btn-icon" id="btnCloseTxnCategoryOverlay" aria-label="Close" style="font-size:18px; line-height:1; font-weight:700;">
        &times;
      </button>
    </div>
    <div class="modal-body">
      <button type="button" class="btn btn-primary" id="btnCategoryDisbursement">
        Disbursement
      </button>
      <button type="button" class="btn btn-secondary" id="btnCategorySales">
        Sales Transaction
      </button>
      <button type="button" class="btn btn-secondary" id="btnCategoryOther">
        Other
      </button>
    </div>
  </div>
</div>

<!-- Disbursement step 1: Department -->
<div class="modal-overlay" id="disbDepartmentOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header">
      <div class="modal-title">Disbursement — Department</div>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Department</div>
        <select class="select" id="disbDepartment">
          <?php foreach ($departments as $dept): ?>
            <option value="<?= htmlspecialchars($dept['key']) ?>"><?= htmlspecialchars($dept['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="empty-sub" id="disbDepartmentError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDisbDepartmentBack">Back</button>
      <button type="button" class="btn btn-primary" id="btnDisbDepartmentNext">Next</button>
    </div>
  </div>
</div>

<!-- Disbursement step 2: Activity Code (filtered by chosen department) -->
<div class="modal-overlay" id="disbActivityOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Disbursement — Activity Code</div>
    </div>
    <div class="modal-body">
      <div class="form-group" id="disbActivityGroup">
        <div class="label">Activity Code</div>
        <select class="select" id="disbActivitySelect">
          <option value="">-- select activity code --</option>
        </select>
      </div>
      <div class="empty-state" id="disbActivityEmpty" style="display:none;">
        <div class="empty-title">No activity codes</div>
        <div class="empty-sub">This department has no activity codes yet. Create one first.</div>
      </div>
      <div class="empty-sub" id="disbActivityError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDisbActivityBack">Back</button>
      <button type="button" class="btn btn-primary" id="btnDisbActivityNext">Next</button>
    </div>
  </div>
</div>

<!-- Disbursement step 3: Cashflow type (defaulted from activity) + Transaction Purpose -->
<div class="modal-overlay" id="disbDetailsOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Disbursement — Details</div>
    </div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Activity Code</div>
        <input type="text" class="input" id="disbSelectedActivityLabel" disabled>
      </div>
      <div class="form-group">
        <div class="label">Cashflow Type</div>
        <select class="select" id="disbCashflow">
          <option value="inflow">Cash Inflows</option>
          <option value="outflow">Cash Outflows</option>
          <option value="in-out">Cash In-Out</option>
        </select>
        <div class="empty-sub">Defaults from the Activity Code, but you can change it.</div>
      </div>
      <div class="form-group">
        <div style="display:flex; align-items:center; justify-content:space-between;">
          <div class="label">Disbursement Category</div>
          <button type="button" class="btn btn-secondary" id="btnDisbManageCategories" style="padding:2px 10px; font-size:12px;">Manage</button>
        </div>
        <select class="select" id="disbCategory">
          <option value="">-- select category --</option>
        </select>
        <div class="empty-sub">What this money is used for, in general terms. Pick "+ Add new category" if it is not listed.</div>
      </div>
      <div class="form-group" id="disbNewCategoryGroup" style="display:none;">
        <div class="label">New Category Name</div>
        <div style="display:flex; gap:8px;">
          <input type="text" class="input input-uppercase" id="disbNewCategoryName" maxlength="100" placeholder="e.g. TAXES" style="flex:1;">
          <button type="button" class="btn btn-secondary" id="btnDisbAddCategory">Add</button>
        </div>
      </div>
      <div class="form-group">
        <div class="label">Transaction Purpose</div>
        <textarea class="input input-uppercase" id="disbPurpose" rows="3" maxlength="255" placeholder="What is this disbursement actually for?"></textarea>
        <div class="empty-sub">This is the real purpose — separate from whatever notes end up on the bank slip.</div>
      </div>
      <div class="empty-sub" id="disbDetailsError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDisbDetailsBack">Back</button>
      <button type="button" class="btn btn-primary" id="btnDisbDetailsNext">Continue</button>
    </div>
  </div>
</div>

<!-- Disbursement — Manage Categories (rename / delete). Opened from the Details step. -->
<div class="modal-overlay" id="disbManageCategoryOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Manage Categories</div>
    </div>
    <div class="modal-body">
      <div id="disbManageCategoryList"></div>
      <div class="empty-sub" id="disbManageCategoryError" style="display:none; color:var(--danger);"></div>
      <div class="empty-sub">A category already used by a transaction cannot be deleted, but it can be renamed.</div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-primary" id="btnDisbManageCategoryClose">Done</button>
    </div>
  </div>
</div>

<!-- Disbursement — Storage Cost picker (21 Dec 2026, user request): opened
     automatically when Disbursement Category = STORAGE COST is selected on
     the Details step. Lists every outstanding Storage Cost period/bill
     across all products under the Activity Code already chosen, scoped by
     ajax/list_storage_cost_payable.php. Checking a row + confirming an
     amount (defaults to the full remaining balance, editable down for a
     partial payment) builds disbState.storageCostSelections and
     auto-fills Transaction Purpose; sent to create_disbursement.php as
     `storage_cost_payments` at Save time. -->
<div class="modal-overlay" id="disbScPickerOverlay" style="display:none;">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header">
      <div class="modal-title">Storage Cost — Select what to pay</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="margin-bottom:var(--space-2);">Outstanding Storage Cost for this Activity Code. Check a row to include it; the amount defaults to the full remaining balance but can be lowered for a partial payment.</div>
      <div id="disbScPickerList" style="max-height:420px; overflow-y:auto;"></div>
      <div class="empty-sub" id="disbScPickerTotal" style="margin-top:var(--space-2); font-weight:600;"></div>
      <div class="empty-sub" id="disbScPickerError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnDisbScPickerBack">Back</button>
      <button type="button" class="btn btn-primary" id="btnDisbScPickerConfirm">Confirm</button>
    </div>
  </div>
</div>

<!-- Disbursement — Field Picker: opens automatically right after a document
     is uploaded/rendered, and again after each field is scanned, so the
     user works through the field list one at a time without hunting for
     the right "Scan" button. Left = field name, right = current value
     (empty until scanned or typed). Click a row -> picker closes, canvas
     becomes draggable for that field -> OCR runs -> picker reopens. -->
<div class="modal-overlay" id="capFieldPickerOverlay" style="display:none;">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <div class="modal-title">Select a field to scan</div>
    </div>
    <div class="modal-body">
      <div class="accordion-list" id="capFieldPickerList" style="max-height:420px; overflow-y:auto;"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-primary" id="btnCapFieldPickerDone">Done</button>
    </div>
  </div>
</div>

<!-- OCR rescan of an Amount-type field (capAmount/capBankFeeCustom,
     payCapAmount, refCapAmount) that ALREADY has a value. Asks whether the
     newly-scanned number replaces it or is added to it — e.g. field already
     shows 5,000, new scan reads 1,000 -> "Add" makes it 6,000 (user
     request, 16 Nov 2026). Shared across all three wizards (only one is
     ever open at a time), same way capFieldPickerOverlay/capViewerWrap are
     shared. Skipped entirely when the field is empty (straight overwrite,
     same as every other OCR field). -->
<div class="modal-overlay" id="capScanAddOverlay" style="display:none;">
  <div class="modal" style="max-width:380px;">
    <div class="modal-header">
      <div class="modal-title">Add to existing value?</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="capScanAddIntro"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnCapScanAddReplace">Replace</button>
      <button type="button" class="btn btn-primary" id="btnCapScanAddSum">Add</button>
    </div>
  </div>
</div>

<!-- OCR account lookup — more than one company account matches the scanned
     number (e.g. same last 4 digits at different banks): pick the right one. -->
<div class="modal-overlay" id="acctPickOverlay" style="display:none;">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <div class="modal-title">Select Bank Account</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="acctPickIntro" style="margin-bottom:var(--space-3);"></div>
      <div id="acctPickList" style="display:flex; flex-direction:column; gap:var(--space-2); max-height:50vh; overflow-y:auto;"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnAcctPickCancel">Cancel</button>
    </div>
  </div>
</div>

<!-- OCR account lookup — no company account matches the scanned number:
     register it. Saved through ajax/save_bank_account.php (same bank_accounts.json
     as Settings > Company Bank Accounts); password required (pattern b). -->
<div class="modal-overlay" id="acctRegisterOverlay" style="display:none;">
  <div class="modal" style="max-width:440px;">
    <div class="modal-header">
      <div class="modal-title">Register Bank Account</div>
    </div>
    <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
      <div class="empty-sub" id="acctRegIntro" style="margin-bottom:var(--space-3);"></div>
      <div class="form-group">
        <div class="label">Bank Name</div>
        <input type="text" class="input input-uppercase" id="acctRegBank" list="acctRegBankList" autocomplete="off">
        <datalist id="acctRegBankList"></datalist>
      </div>
      <div class="form-group">
        <div class="label">Account Number</div>
        <input type="text" class="input input-uppercase" id="acctRegNumber" inputmode="numeric" autocomplete="off">
      </div>
      <div class="form-group">
        <div class="label">Account Name</div>
        <input type="text" class="input input-uppercase" id="acctRegName" autocomplete="off">
      </div>
      <div class="form-group">
        <div class="label">Currency</div>
        <select class="select" id="acctRegCurrency"></select>
      </div>
      <div id="acctRegIntlBox" style="display:none;">
        <div class="form-group">
          <div class="label">SWIFT Code</div>
          <input type="text" class="input input-uppercase" id="acctRegSwift" autocomplete="off">
        </div>
        <div class="form-group">
          <div class="label">Bank Address</div>
          <input type="text" class="input input-uppercase" id="acctRegAddress" autocomplete="off">
        </div>
      </div>
      <div class="form-group">
        <div class="label">Password</div>
        <input type="password" class="input" id="acctRegPassword" autocomplete="current-password" placeholder="Enter your password">
      </div>
      <div class="empty-sub" id="acctRegError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnAcctRegCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnAcctRegSave">Save Account</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — "Which product is this?" for a line the parser did not
     recognize. Saving with "Remember" adds the wording to
     json_file/order_patterns/{logistic_id}.json (ajax/save_order_alias.php). -->
<div class="modal-overlay" id="stProductOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Which product is this?</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="stProductLine" style="word-break:break-word; margin-bottom:var(--space-3);"></div>
      <div class="form-group">
        <div class="label">Product</div>
        <select class="select" id="stProductSelect">
          <option value="">-- select product --</option>
        </select>
      </div>
      <div class="form-group" id="stProductRememberBox">
        <label style="display:flex; align-items:center; gap:var(--space-2); font-size:var(--text-sm); color:var(--text-secondary);">
          <input type="checkbox" id="stProductRemember" checked>
          <span>Remember &ldquo;<span id="stProductWording"></span>&rdquo; as this product</span>
        </label>
      </div>
      <div class="empty-sub" id="stProductError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStProductSkip">Skip</button>
      <button type="button" class="btn btn-primary" id="btnStProductSave">Save</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — price for products this customer has no price for yet.
     Saved to customer_item_prices (price_date = order date) together with the order. -->
<div class="modal-overlay" id="stPriceOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Set Price</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="stPriceIntro" style="margin-bottom:var(--space-3);"></div>
      <div id="stPriceRows"></div>
      <div class="empty-sub" id="stPriceError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStPriceCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnStPriceContinue">Continue</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — shown after Review Order, BEFORE Confirm Order,
     ONLY when at least one product line has defective stock on hand (see
     "Kendala #1 & #2" in PROJECT_NOTES.md, 22 Sep 2026). Lets the user say,
     per line, whether that line is taken from normal stock or from
     defective stock. Once confirmed here, the order is reviewed again (a
     second dry_run) so Confirm Order shows the correct remaining-stock
     figures for whichever bucket was chosen. -->
<div class="modal-overlay" id="stStockSourceOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Stock Source</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="margin-bottom:var(--space-3);">
        Some products in this order have defective stock on hand. Choose which stock each one is taken from.
      </div>
      <div id="stStockSourceRows"></div>
      <div class="empty-sub" id="stStockSourceError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStStockSourceCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnStStockSourceContinue">Continue</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — order details to confirm. Nothing is saved until
     "Confirm & Save" (the preview comes from create_order.php with dry_run=1). -->
<div class="modal-overlay" id="stConfirmOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Confirm Order</div>
    </div>
    <div class="modal-body">
      <div id="stConfirmBody"></div>
      <div class="empty-sub" id="stConfirmError" style="display:none; color:var(--danger); white-space:pre-line; margin-top:var(--space-3);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStConfirmCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnStConfirmSave">Confirm &amp; Save</button>
    </div>
  </div>
</div>

<!-- Booking — price for products this customer has no price for yet, same
     pattern as stPriceOverlay. -->
<div class="modal-overlay" id="bkPriceOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Set Price</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="bkPriceIntro" style="margin-bottom:var(--space-3);"></div>
      <div id="bkPriceRows"></div>
      <div class="empty-sub" id="bkPriceError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkPriceCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnBkPriceContinue">Continue</button>
    </div>
  </div>
</div>

<!-- Booking — Apply Credit prompt. Shown after the dry_run review, before
     Confirm Booking, only when the customer has credit_balance > 0. Default
     and max both follow min(credit_balance, grand_total) — the user can
     lower it (or set it to 0 to skip) but never raise it past that cap.
     Chosen amount is carried through to Confirm Booking and applied in the
     same save as the booking itself (ajax/create_booking.php). -->
<div class="modal-overlay" id="bkApplyCreditOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Apply Credit Balance?</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="bkApplyCreditIntro" style="margin-bottom:var(--space-2);"></div>
      <div class="form-group">
        <div class="label">Amount to apply</div>
        <input type="text" inputmode="decimal" class="input input-number-comma" id="bkApplyCreditAmount">
        <div class="empty-sub" id="bkApplyCreditCap" style="margin-top:var(--space-1);"></div>
      </div>
      <div class="empty-sub" id="bkApplyCreditError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkApplyCreditSkip">Skip</button>
      <button type="button" class="btn btn-primary" id="btnBkApplyCreditContinue">Continue</button>
    </div>
  </div>
</div>

<!-- Booking — details to confirm before Confirm & Save (preview from
     create_booking.php with dry_run=1). Stock is already shown as reserved
     (remaining_before -> remaining_after) even though nothing has left the
     warehouse yet. -->
<div class="modal-overlay" id="bkConfirmOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Confirm Booking</div>
    </div>
    <div class="modal-body">
      <div id="bkConfirmBody"></div>
      <div class="empty-sub" id="bkConfirmError" style="display:none; color:var(--danger); white-space:pre-line; margin-top:var(--space-3);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkConfirmCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnBkConfirmSave">Confirm &amp; Save</button>
    </div>
  </div>
</div>

<!-- Release (reserved booking qty -> real stock-out). Opened from the
     "Active Bookings" section in the Customers tab. Quantity per line
     defaults to what's still reserved but is editable for a partial
     release. -->
<div class="modal-overlay" id="bkReleaseOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Release Booking</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="bkReleaseIntro" style="margin-bottom:var(--space-3);"></div>
      <div id="bkReleaseRows"></div>

      <div class="form-group" style="margin-top:var(--space-3);">
        <div class="label">Release Date</div>
        <input type="date" class="input" id="bkReleaseDate">
      </div>
      <div class="form-group">
        <div class="label">Driver (optional)</div>
        <input type="text" class="input" id="bkReleaseDriver">
      </div>
      <div class="form-group">
        <div class="label">Police Number (optional)</div>
        <input type="text" class="input" id="bkReleasePolice">
      </div>
      <div class="empty-sub" id="bkReleaseError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkReleaseCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnBkReleaseReview">Review Release</button>
    </div>
  </div>
</div>

<!-- Release — confirm step (preview from release_booking.php, dry_run=1). -->
<div class="modal-overlay" id="bkReleaseConfirmOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Confirm Release</div>
    </div>
    <div class="modal-body">
      <div id="bkReleaseConfirmBody"></div>
      <div class="empty-sub" id="bkReleaseConfirmError" style="display:none; color:var(--danger); white-space:pre-line; margin-top:var(--space-3);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkReleaseConfirmCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnBkReleaseConfirmSave">Confirm &amp; Release</button>
    </div>
  </div>
</div>

<!-- Edit Booking — change qty on existing lines (min = qty already
     released) AND/OR add products that were not part of the original
     booking (reserved + priced exactly like the Booking tab's Add, see
     edit_booking.php). Save does dry_run=1 then, if that comes back clean,
     immediately dry_run=0 — no separate confirm screen, the preview IS the
     validation. A new line missing a price comes back as code
     "missing_prices"; the price input for it is revealed inline under
     "Add a product" instead of a separate overlay. -->
<div class="modal-overlay" id="bkEditOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Edit Booking</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="bkEditIntro" style="margin-bottom:var(--space-3);"></div>
      <div id="bkEditRows"></div>

      <div class="label" style="margin-top:var(--space-4);">Add a product not in this booking</div>
      <div class="form-group" style="display:flex; gap:var(--space-2); align-items:flex-end; flex-wrap:wrap;">
        <div style="flex:2; min-width:160px;">
          <select class="select" id="bkEditProductSelect">
            <option value="">-- select product --</option>
          </select>
        </div>
        <div style="flex:1; min-width:90px;">
          <input type="text" inputmode="decimal" class="input input-number-comma" id="bkEditQtyInput" placeholder="Qty">
        </div>
        <button type="button" class="btn btn-secondary" id="btnBkEditAddItem">+ Add</button>
      </div>
      <div id="bkEditNewRows"></div>

      <div class="empty-sub" id="bkEditError" style="display:none; color:var(--danger); white-space:pre-line;"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkEditCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnBkEditSave">Save Changes</button>
    </div>
  </div>
</div>

<!-- Cancel Booking — cancels whatever is still reserved/not released, all
     lines at once. Preview (dry_run=1) is fetched the moment the window
     opens, so the person sees exactly what comes back to stock before
     confirming. -->
<div class="modal-overlay" id="bkCancelOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Cancel Booking</div>
    </div>
    <div class="modal-body">
      <div id="bkCancelBody"></div>
      <div class="empty-sub" id="bkCancelError" style="display:none; color:var(--danger); white-space:pre-line; margin-top:var(--space-3);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnBkCancelBack">Back</button>
      <button type="button" class="btn btn-danger" id="btnBkCancelConfirm">Confirm Cancel</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — shown after Read Message ONLY when the selected
     customer already has other order(s) on the same order date. Lets the
     user say whether this message is a standalone New Order, or should be
     merged into (Update) one of those existing orders — whether a given
     line ends up being a revision (qty replaced) or an addition (new line)
     is auto-detected per line once the target order is picked, so there is
     no separate "Add" vs "Revise" choice here. -->
<div class="modal-overlay" id="stOrderModeOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">This customer already has order(s) today</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="margin-bottom:var(--space-3);">
        Is this message a new, separate order — or does it add to / revise one already entered?
      </div>
      <div class="empty-sub" id="stOrderModeError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer" style="flex-wrap:wrap; gap:var(--space-2);">
      <button type="button" class="btn btn-secondary" id="btnStModeNew">New Order</button>
      <button type="button" class="btn btn-primary" id="btnStModeUpdate">Update Existing Order</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — pick WHICH existing order (of possibly several today)
     to merge this message into. Newest order first. Each card shows full
     detail (time, driver, police number, every product line) so the user
     can tell them apart. -->
<div class="modal-overlay" id="stOrderPickOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Which order?</div>
    </div>
    <div class="modal-body">
      <div id="stOrderPickList"></div>
      <div class="empty-sub" id="stOrderPickError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStOrderPickBack">Back</button>
    </div>
  </div>
</div>

<!-- Sales Transaction — blocking warning shown before Confirm Order when the
     driver and/or police number on this update differs from the target
     order's current value. Purely informational (the new value is still the
     one saved), but the user must acknowledge it before Confirm Order opens. -->
<div class="modal-overlay" id="stDriverWarnOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Driver / Police Number Changed</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" style="color:var(--warning); margin-bottom:var(--space-3);">
        This update changes the driver and/or police number on the existing order.
        The new value below will be saved for this order.
      </div>
      <div id="stDriverWarnBody"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnStDriverWarnCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnStDriverWarnOk">OK, Continue</button>
    </div>
  </div>
</div>

<!-- Returns — "Which product is this?" for a line the parser did not
     recognize. Same behaviour as stProductOverlay, kept separate so the
     Returns flow never shares state with the New Order flow. -->
<div class="modal-overlay" id="rtProductOverlay" style="display:none;">
  <div class="modal" style="max-width:420px;">
    <div class="modal-header">
      <div class="modal-title">Which product is this?</div>
    </div>
    <div class="modal-body">
      <div class="empty-sub" id="rtProductLine" style="word-break:break-word; margin-bottom:var(--space-3);"></div>
      <div class="form-group">
        <div class="label">Product</div>
        <select class="select" id="rtProductSelect">
          <option value="">-- select product --</option>
        </select>
      </div>
      <div class="form-group" id="rtProductRememberBox">
        <label style="display:flex; align-items:center; gap:var(--space-2); font-size:var(--text-sm); color:var(--text-secondary);">
          <input type="checkbox" id="rtProductRemember" checked>
          <span>Remember &ldquo;<span id="rtProductWording"></span>&rdquo; as this product</span>
        </label>
      </div>
      <div class="empty-sub" id="rtProductError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnRtProductSkip">Skip</button>
      <button type="button" class="btn btn-primary" id="btnRtProductSave">Save</button>
    </div>
  </div>
</div>

<!-- Returns — return details to confirm. Nothing is saved until the password
     re-check + "Confirm & Save" (the preview comes from create_return.php
     with dry_run=1). -->
<div class="modal-overlay" id="rtConfirmOverlay" style="display:none;">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <div class="modal-title">Confirm Return</div>
    </div>
    <div class="modal-body">
      <div id="rtConfirmBody"></div>
      <div class="empty-sub" id="rtConfirmError" style="display:none; color:var(--danger); white-space:pre-line; margin-top:var(--space-3);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnRtConfirmCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnRtConfirmSave">Confirm &amp; Save</button>
    </div>
  </div>
</div>

<!-- Returns — password re-check gate right before the return is actually
     written (goods + money moving back is treated like the other sensitive
     actions in this app), same pattern as itemPriceReverifyOverlay. -->
<div class="modal-overlay" id="rtReverifyOverlay" style="display:none;">
  <div class="modal">
    <div class="modal-header"><div class="modal-title">Confirm Password</div></div>
    <div class="modal-body">
      <div class="form-group">
        <div class="label">Enter your password to save this return</div>
        <input type="password" class="input" id="rtReverifyPassword" placeholder="Password">
      </div>
      <div class="empty-sub" id="rtReverifyError" style="display:none; color:var(--danger);"></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" id="btnRtReverifyCancel">Cancel</button>
      <button type="button" class="btn btn-primary" id="btnRtReverifyConfirm">Confirm</button>
    </div>
  </div>
</div>

<style>
  /* Visual side of the uppercase rule; the value itself is forced by JS + server. */
  .input-uppercase { text-transform: uppercase; }

  /* Fullscreen slip viewer. JS toggles display between none and flex. */
  .cap-viewer {
    position: fixed; top: 0; left: 0; right: 0; bottom: 0;
    z-index: 2000;
    flex-direction: column;
    background: var(--bg-recessed);
  }
  .cap-viewer-bar {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-3);
    padding-top: calc(var(--space-2) + env(safe-area-inset-top, 0px));
    background: var(--bg-surface);
  }
  .cap-viewer-info { font-weight: 600; font-size: var(--text-sm); }
  .cap-viewer-controls { display: flex; flex-wrap: wrap; gap: var(--space-2); }
  .cap-viewer-controls .btn {
    padding: var(--space-2) var(--space-3);
    font-size: var(--text-sm);
    justify-content: center;
  }
  .cap-viewer-hint {
    padding: var(--space-2) var(--space-3);
    font-size: var(--text-sm);
    color: var(--accent);
    background: var(--bg-surface);
  }
  /* Read/Redraw controls shown while the crop box is being nudged into
     place (enterAdjustMode). Sits right under capBlockHint's instruction text. */
  .cap-adjust-controls {
    display: none;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-3);
    background: var(--bg-surface);
  }
  .cap-adjust-controls .btn {
    padding: var(--space-2) var(--space-3);
    font-size: var(--text-sm);
    justify-content: center;
  }
  .cap-viewer-stage {
    flex: 1 1 auto; min-height: 0;
    overflow: auto; overscroll-behavior: contain;
    padding: 8px;
  }
  .cap-viewer-stage canvas {
    display: block; margin: 0 auto; max-width: none;
    cursor: crosshair; touch-action: manipulation;
  }
  /* The field picker must sit above the fullscreen viewer. */
  #capFieldPickerOverlay { z-index: 2100 !important; }
  /* Account lookup fly windows open right after an OCR scan, so they must sit
     above both the fullscreen viewer and the field picker. */
  #acctPickOverlay, #acctRegisterOverlay { z-index: 2200 !important; }
</style>

<script>
(function () {
  var section = document.querySelector('.menu-section[data-section="transactions"]');

  var entryOverlay             = document.getElementById('txnEntryOverlay');
  var passwordOverlay          = document.getElementById('txnPasswordOverlay');
  var manageDeptOverlay        = document.getElementById('txnManageDeptOverlay');
  var deleteCustomerOverlay    = document.getElementById('txnDeleteCustomerOverlay');
  var deleteActivityCodeOverlay = document.getElementById('txnDeleteActivityCodeOverlay');
  var itemPriceAddOverlay       = document.getElementById('itemPriceAddOverlay');
  var itemPriceReverifyOverlay  = document.getElementById('itemPriceReverifyOverlay');
  var itemPriceEditOverlay      = document.getElementById('itemPriceEditOverlay');
  var itemPriceDeleteOverlay    = document.getElementById('itemPriceDeleteOverlay');

  // Transaction Logging — category chooser + Disbursement wizard overlays.
  var txnCategoryOverlay   = document.getElementById('txnCategoryOverlay');
  var disbDepartmentOverlay = document.getElementById('disbDepartmentOverlay');
  var disbActivityOverlay   = document.getElementById('disbActivityOverlay');
  var disbDetailsOverlay    = document.getElementById('disbDetailsOverlay');
  var disbManageCategoryOverlay = document.getElementById('disbManageCategoryOverlay');
  var capFieldPickerOverlay = document.getElementById('capFieldPickerOverlay');

  // Sales Transaction fly windows.
  var stProductOverlay   = document.getElementById('stProductOverlay');
  var stPriceOverlay     = document.getElementById('stPriceOverlay');
  var stStockSourceOverlay = document.getElementById('stStockSourceOverlay');
  var stConfirmOverlay   = document.getElementById('stConfirmOverlay');
  var stOrderModeOverlay = document.getElementById('stOrderModeOverlay');
  var stOrderPickOverlay = document.getElementById('stOrderPickOverlay');
  var stDriverWarnOverlay = document.getElementById('stDriverWarnOverlay');

  // Booking tab fly windows.
  var bkPriceOverlay   = document.getElementById('bkPriceOverlay');
  var bkApplyCreditOverlay = document.getElementById('bkApplyCreditOverlay');
  var bkConfirmOverlay = document.getElementById('bkConfirmOverlay');
  var bkReleaseOverlay        = document.getElementById('bkReleaseOverlay');
  var bkReleaseConfirmOverlay = document.getElementById('bkReleaseConfirmOverlay');
  var bkEditOverlay   = document.getElementById('bkEditOverlay');
  var bkCancelOverlay = document.getElementById('bkCancelOverlay');

  // Returns tab fly windows.
  var rtProductOverlay  = document.getElementById('rtProductOverlay');
  var rtConfirmOverlay  = document.getElementById('rtConfirmOverlay');
  var rtReverifyOverlay = document.getElementById('rtReverifyOverlay');

  var viewEmpty        = document.getElementById('viewTransactionsEmpty');
  var viewForm         = document.getElementById('viewCreateActivityCode');
  var viewResult       = document.getElementById('viewActivityCodeResult');
  var viewCustomerList = document.getElementById('viewCustomerList');
  var viewDisbursementCapture = document.getElementById('viewDisbursementCapture');
  var viewInvoicePaymentCapture = document.getElementById('viewInvoicePaymentCapture');
  var viewSales        = document.getElementById('viewSalesTransaction');

  var refundOverlay = document.getElementById('refundOverlay');
  var applyCreditOverlay = document.getElementById('applyCreditOverlay');
  var viewRefundCapture = document.getElementById('viewRefundCapture');

  var flexOverlays = [entryOverlay, passwordOverlay, manageDeptOverlay, deleteCustomerOverlay,
    deleteActivityCodeOverlay, itemPriceAddOverlay, itemPriceReverifyOverlay,
    itemPriceEditOverlay, itemPriceDeleteOverlay,
    txnCategoryOverlay, disbDepartmentOverlay, disbActivityOverlay, disbDetailsOverlay, disbManageCategoryOverlay,
    document.getElementById('disbScPickerOverlay'),
    capFieldPickerOverlay, stProductOverlay, stPriceOverlay, stStockSourceOverlay, stConfirmOverlay,
    stOrderModeOverlay, stOrderPickOverlay, stDriverWarnOverlay,
    bkPriceOverlay, bkApplyCreditOverlay, bkConfirmOverlay, bkReleaseOverlay, bkReleaseConfirmOverlay,
    bkEditOverlay, bkCancelOverlay,
    rtProductOverlay, rtConfirmOverlay, rtReverifyOverlay,
    refundOverlay, applyCreditOverlay, document.getElementById('invPrintOverlay'),
    document.getElementById('acctPickOverlay'), document.getElementById('acctRegisterOverlay'),
    document.getElementById('refundMethodChoiceOverlay'), document.getElementById('capScanAddOverlay')];

  function show(el) {
    el.style.display = (flexOverlays.indexOf(el) !== -1) ? 'flex' : 'block';
  }
  function hide(el) { el.style.display = 'none'; }

  // ---------- Number inputs: thousand-comma formatting while typing ----------
  // Same helper as logistic_content.php (Price field in Itemized Pricing
  // reuses the .input-number-comma pattern) — duplicated here rather than
  // shared, since each *_content.php is its own self-contained IIFE.
  function formatNumberInput(raw) {
    if (raw === '') return '';
    var neg = raw.trim().charAt(0) === '-';
    var cleaned = raw.replace(/[^0-9.]/g, '');
    var firstDot = cleaned.indexOf('.');
    var intPart = firstDot === -1 ? cleaned : cleaned.slice(0, firstDot);
    var decPart = firstDot === -1 ? '' : cleaned.slice(firstDot + 1).replace(/\./g, '');
    intPart = intPart.replace(/^0+(?=\d)/, '');
    var grouped = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    var result = (neg ? '-' : '') + grouped + (firstDot === -1 ? '' : '.' + decPart);
    return result;
  }

  function parseNumberInput(raw) {
    if (raw === null || raw === undefined) return NaN;
    var cleaned = String(raw).replace(/,/g, '').trim();
    if (cleaned === '') return NaN;
    return parseFloat(cleaned);
  }

  // Amount text read off a scanned document does NOT follow this app's
  // manual-entry convention (",": thousands, ".": decimal — parseNumberInput
  // above). Printed slips mix both styles ("5.000" = five thousand, "5,000.50"
  // or "5.000,50" = five thousand point five zero) depending on the bank, so
  // feeding OCR text through parseNumberInput silently turned "5.000" into 5.
  // This disambiguates from whatever separators are actually present instead
  // of assuming either convention:
  //   - both "." and "," present -> whichever comes LAST is the decimal mark,
  //     everything before it (both symbols) is thousands grouping.
  //   - only one symbol present, used once, followed by 1-2 trailing digits
  //     -> treated as decimal ("5.50", "5,00").
  //   - only one symbol present but followed by 3 digits, or used more than
  //     once -> treated as thousands grouping and stripped ("5.000", "5.000.000").
  function parseOcrAmount(rawText) {
    var cleaned = String(rawText || '').replace(/[^0-9.,]/g, '');
    if (cleaned === '') return NaN;

    var lastDot = cleaned.lastIndexOf('.');
    var lastComma = cleaned.lastIndexOf(',');

    if (lastDot !== -1 && lastComma !== -1) {
      var decIndex = Math.max(lastDot, lastComma);
      var intPart = cleaned.slice(0, decIndex).replace(/[.,]/g, '');
      var decPart = cleaned.slice(decIndex + 1).replace(/[.,]/g, '');
      return parseFloat(intPart + '.' + decPart);
    }

    var sep = lastDot !== -1 ? '.' : (lastComma !== -1 ? ',' : '');
    if (sep === '') return parseFloat(cleaned); // digits only

    var parts = cleaned.split(sep);
    var lastGroup = parts[parts.length - 1];
    var looksDecimal = parts.length === 2 && lastGroup.length > 0 && lastGroup.length <= 2;
    return looksDecimal ? parseFloat(parts[0] + '.' + lastGroup) : parseFloat(parts.join(''));
  }

  function initNumberCommaInput(el) {
    el.addEventListener('input', function () {
      var before = el.value;
      var pos = el.selectionStart;
      var digitsBeforeCursor = before.slice(0, pos).replace(/[^0-9]/g, '').length;
      el.value = formatNumberInput(before);
      var count = 0, newPos = el.value.length;
      for (var i = 0; i < el.value.length; i++) {
        if (/[0-9]/.test(el.value.charAt(i))) count++;
        if (count === digitsBeforeCursor) { newPos = i + 1; break; }
      }
      if (digitsBeforeCursor === 0) newPos = 0;
      el.setSelectionRange(newPos, newPos);
    });
  }

  document.querySelectorAll('.input-number-comma').forEach(initNumberCommaInput);

  // ---------- Uppercase-while-typing for free-text fields ----------
  // Same pattern as logistic_content.php's .input-uppercase handling —
  // duplicated here since each *_content.php stays self-contained.
  document.querySelectorAll('.input-uppercase').forEach(function (el) {
    el.addEventListener('input', function () {
      var pos = el.selectionStart;
      el.value = el.value.toUpperCase();
      el.setSelectionRange(pos, pos);
    });
  });

  function showOnlyView(target) {
    [viewEmpty, viewForm, viewResult, viewCustomerList, viewDisbursementCapture, viewSales, viewInvoicePaymentCapture, viewRefundCapture].forEach(hide);
    show(target);
  }

  // Which flow the password overlay was opened for, so btnPasswordConfirm
  // knows where to land afterwards. Both Create Activity Code and Customer
  // List share the same password overlay/endpoint.
  var pendingPasswordTarget = 'activity_code'; // 'activity_code' | 'customer_list'

  // Only the entry fly window should ever appear unprompted, and only when
  // the Transactions section itself is actually opened (not on initial
  // page load with Dashboard active). We detect that by watching the
  // section's own style attribute instead of hooking footer.php's generic
  // [data-target] switcher, so this file stays self-contained.
  if (section) {
    var wasVisible = section.style.display !== 'none';

    var observer = new MutationObserver(function () {
      var isVisible = section.style.display !== 'none';
      if (isVisible && !wasVisible) {
        // Just switched INTO Transactions -> reset to the chooser fly window.
        showOnlyView(viewEmpty);
        hide(passwordOverlay);
        show(entryOverlay);
      } else if (!isVisible) {
        // Left the section -> close any open fly window.
        hide(entryOverlay);
        hide(passwordOverlay);
        hide(manageDeptOverlay);
        hide(deleteCustomerOverlay);
        hide(deleteActivityCodeOverlay);
        hide(itemPriceAddOverlay);
        hide(itemPriceReverifyOverlay);
        hide(itemPriceEditOverlay);
        hide(itemPriceDeleteOverlay);
        hide(txnCategoryOverlay);
        hide(disbDepartmentOverlay);
        hide(disbActivityOverlay);
        hide(disbDetailsOverlay);
        hide(disbManageCategoryOverlay);
        hide(document.getElementById('disbScPickerOverlay'));
        hide(capFieldPickerOverlay);
        if (typeof resetSalesForm === 'function') resetSalesForm();
        disbState = { department_key: null, department_label: null, activity_id: null,
          activity_name: null, activity_code: null, category_id: null, cashflow: null, purpose: '',
          storageCostSelections: null, storageCostTotal: 0 };
        if (document.getElementById('disbCashflow')) { document.getElementById('disbCashflow').disabled = false; }
        disbCashflowPrevValue = null;
        if (typeof resetCaptureForm === 'function') resetCaptureForm();
        if (typeof resetPayCaptureForm === 'function') resetPayCaptureForm();
      }
      wasVisible = isVisible;
    });
    observer.observe(section, { attributes: true, attributeFilter: ['style'] });
  }

  // --- Entry fly window ---
  document.getElementById('btnOpenCreateActivityCode').addEventListener('click', function () {
    pendingPasswordTarget = 'activity_code';
    hide(entryOverlay);
    document.getElementById('txnPasswordInput').value = '';
    document.getElementById('txnPasswordError').style.display = 'none';
    show(passwordOverlay);
  });

  document.getElementById('btnOpenInputTransaction').addEventListener('click', function () {
    hide(entryOverlay);
    show(txnCategoryOverlay);
  });

  // --- Transaction Category chooser ---
  document.getElementById('btnCloseTxnCategoryOverlay').addEventListener('click', function () {
    hide(txnCategoryOverlay);
    show(entryOverlay);
  });

  document.getElementById('btnCategorySales').addEventListener('click', function () {
    openSalesView();
  });

  document.getElementById('btnCategoryOther').addEventListener('click', function () {
    alert('Other: coming soon.');
  });

  // --- Disbursement wizard state (reset whenever the wizard is abandoned,
  // see the "left the Transactions section" branch above too) ---
  var disbState = { department_key: null, department_label: null, activity_id: null,
    activity_name: null, activity_code: null, category_id: null, cashflow: null, purpose: '',
    storageCostSelections: null, storageCostTotal: 0 };

  document.getElementById('btnCategoryDisbursement').addEventListener('click', function () {
    hide(txnCategoryOverlay);
    document.getElementById('disbDepartmentError').style.display = 'none';
    // Default the select to whatever was picked last time, if anything.
    if (disbState.department_key) {
      document.getElementById('disbDepartment').value = disbState.department_key;
    }
    show(disbDepartmentOverlay);
  });

  // --- Disbursement step 1: Department ---
  document.getElementById('btnDisbDepartmentBack').addEventListener('click', function () {
    hide(disbDepartmentOverlay);
    show(txnCategoryOverlay);
  });

  document.getElementById('btnDisbDepartmentNext').addEventListener('click', function () {
    var sel = document.getElementById('disbDepartment');
    disbState.department_key = sel.value;
    disbState.department_label = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text : sel.value;
    hide(disbDepartmentOverlay);
    renderDisbActivityList();
    show(disbActivityOverlay);
  });

  // --- Disbursement step 2: Activity Code list, filtered by department ---
  // Reuses loadActivityList()/activityListCache from the Create Activity
  // Code tab (same ajax/list_activity_codes.php, same row shape: id,
  // activity_name, activity_code, department, department_key, cashflow,
  // relative_path) instead of hitting a separate endpoint.
  function renderDisbActivityList() {
    var selectEl = document.getElementById('disbActivitySelect');
    var groupEl  = document.getElementById('disbActivityGroup');
    var emptyEl  = document.getElementById('disbActivityEmpty');
    var errEl    = document.getElementById('disbActivityError');
    var nextBtn  = document.getElementById('btnDisbActivityNext');
    errEl.style.display = 'none';
    selectEl.innerHTML = '<option value="">-- select activity code --</option>';
    disbActivityById = {};

    function paint(rows) {
      var filtered = (rows || []).filter(function (a) {
        return a.department_key === disbState.department_key;
      });
      if (filtered.length === 0) {
        groupEl.style.display = 'none';
        emptyEl.style.display = 'block';
        nextBtn.disabled = true;
        return;
      }
      groupEl.style.display = 'block';
      emptyEl.style.display = 'none';
      nextBtn.disabled = false;
      filtered.forEach(function (a) {
        disbActivityById[a.id] = a;
        var opt = document.createElement('option');
        opt.value = a.id;
        opt.textContent = a.activity_code + ' \u2014 ' + a.activity_name + ' (' + a.cashflow + ')';
        selectEl.appendChild(opt);
      });
      // Coming back from the next step -> keep what was chosen.
      if (disbState.activity_id && disbActivityById[disbState.activity_id]) {
        selectEl.value = String(disbState.activity_id);
      }
    }

    if (typeof activityListCache !== 'undefined' && activityListCache && activityListCache.length) {
      paint(activityListCache);
    } else {
      loadActivityList().then(function () { paint(activityListCache || []); });
    }
  }
  var disbActivityById = {};

  document.getElementById('btnDisbActivityNext').addEventListener('click', function () {
    var errEl = document.getElementById('disbActivityError');
    var a = disbActivityById[document.getElementById('disbActivitySelect').value];
    if (!a) {
      errEl.textContent = 'Please select an Activity Code.';
      errEl.style.display = 'block';
      return;
    }
    errEl.style.display = 'none';
    disbState.activity_id = a.id;
    disbState.activity_name = a.activity_name;
    disbState.activity_code = a.activity_code;
    disbState.cashflow = a.cashflow; // default, still editable in the next step
    hide(disbActivityOverlay);
    document.getElementById('disbSelectedActivityLabel').value = a.activity_code + ' \u2014 ' + a.activity_name;
    document.getElementById('disbCashflow').value = a.cashflow;
    document.getElementById('disbPurpose').value = disbState.purpose || '';
    document.getElementById('disbDetailsError').style.display = 'none';
    loadDisbCategories(disbState.category_id);
    show(disbDetailsOverlay);
  });

  document.getElementById('btnDisbActivityBack').addEventListener('click', function () {
    hide(disbActivityOverlay);
    show(disbDepartmentOverlay);
  });

  // --- Disbursement categories (list + inline "add new") ---
  // Plain grouping label for outgoing money (Purchase Payment, Clearance
  // Fees, ...). Stored per transaction in transaction_disbursements.category_id.
  var DISB_NEW_CATEGORY_VALUE = '__new__';
  var disbCategorySelect = document.getElementById('disbCategory');

  function fillDisbCategories(rows, selectedId) {
    disbCategorySelect.innerHTML = '<option value="">-- select category --</option>';
    (rows || []).forEach(function (c) {
      var opt = document.createElement('option');
      opt.value = c.id;
      opt.textContent = c.category_name;
      disbCategorySelect.appendChild(opt);
    });
    var addOpt = document.createElement('option');
    addOpt.value = DISB_NEW_CATEGORY_VALUE;
    addOpt.textContent = '+ Add new category\u2026';
    disbCategorySelect.appendChild(addOpt);
    if (selectedId) { disbCategorySelect.value = String(selectedId); }
    if (disbCategorySelect.selectedIndex < 0) { disbCategorySelect.value = ''; }
    // Coming back with STORAGE COST already selected (Back/forward through
    // the wizard) — lock Cashflow again, but DON'T reopen the picker; the
    // previous selections are still sitting in disbState.storageCostSelections.
    if (disbSelectedCategoryIsStorageCost()) {
      if (disbCashflowPrevValue === null) { disbCashflowPrevValue = disbCashflowSelect.value; }
      disbCashflowSelect.value = 'outflow';
      disbCashflowSelect.disabled = true;
    } else if (disbCashflowSelect) {
      disbCashflowSelect.disabled = false;
    }
  }

  // onLoaded (optional): called after a SUCCESSFUL fillDisbCategories, e.g.
  // so a caller that jumped straight to the Details step (Storage Cost ->
  // Disbursement shortcut from Logistic List, see
  // window.aosOpenStorageCostDisbursement below) can select a specific
  // category once the <option> list actually exists.
  function loadDisbCategories(selectedId, onLoaded) {
    var errBox = document.getElementById('disbDetailsError');
    document.getElementById('disbNewCategoryGroup').style.display = 'none';
    fetch('ajax/list_disbursement_categories.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          fillDisbCategories([], null);
          errBox.textContent = res.message || 'Failed to load categories.';
          errBox.style.display = 'block';
          return;
        }
        fillDisbCategories(res.data, selectedId);
        if (typeof onLoaded === 'function') onLoaded();
      })
      .catch(function () {
        fillDisbCategories([], null);
        errBox.textContent = 'Could not load the category list.';
        errBox.style.display = 'block';
      });
  }

  disbCategorySelect.addEventListener('change', function () {
    var isNew = disbCategorySelect.value === DISB_NEW_CATEGORY_VALUE;
    var group = document.getElementById('disbNewCategoryGroup');
    var nameEl = document.getElementById('disbNewCategoryName');
    group.style.display = isNew ? 'block' : 'none';
    if (isNew) {
      nameEl.value = '';
      nameEl.focus();
    }
    disbHandleCategoryChange();
  });

  // --- Storage Cost link (21 Dec 2026, user request) ---
  // Selecting the "STORAGE COST" category (seeded by
  // migration_storage_cost_disbursements.sql; matched by NAME, not a
  // hardcoded id, since ids aren't portable across installs) forces
  // Cashflow Type to Cash Outflows (disabled, can't be changed back while
  // this category is picked) and opens the Storage Cost picker fly window,
  // scoped to the Activity Code already chosen in the previous step
  // (disbState.activity_id). Confirming the picker fills Transaction
  // Purpose automatically and stashes the chosen periods in
  // disbState.storageCostSelections, sent to create_disbursement.php as
  // `storage_cost_payments` at Save time (see btnCapSave below).
  var disbCashflowSelect = document.getElementById('disbCashflow');
  var disbCashflowPrevValue = null;

  function disbSelectedCategoryIsStorageCost() {
    var opt = disbCategorySelect.options[disbCategorySelect.selectedIndex];
    return !!opt && opt.textContent.trim().toUpperCase() === 'STORAGE COST';
  }

  function disbHandleCategoryChange() {
    if (disbSelectedCategoryIsStorageCost()) {
      if (disbCashflowPrevValue === null) { disbCashflowPrevValue = disbCashflowSelect.value; }
      disbCashflowSelect.value = 'outflow';
      disbCashflowSelect.disabled = true;
      disbOpenStorageCostPicker();
    } else {
      disbCashflowSelect.disabled = false;
      if (disbCashflowPrevValue !== null) {
        disbCashflowSelect.value = disbCashflowPrevValue;
        disbCashflowPrevValue = null;
      }
      disbState.storageCostSelections = null;
    }
  }

  var scPickerAllItems = [];   // raw items from list_storage_cost_payable.php
  var scPickerChosen = {};     // "logisticId|batchType|batchRefId|periodIndex" -> { item, amount }

  function scPickerKey(it) {
    return it.logistic_id + '|' + it.batch_type + '|' + it.batch_ref_id + '|' + it.period_index;
  }

  function disbOpenStorageCostPicker() {
    var listEl = document.getElementById('disbScPickerList');
    var errEl = document.getElementById('disbScPickerError');
    var totalEl = document.getElementById('disbScPickerTotal');
    errEl.style.display = 'none';
    listEl.innerHTML = '<div class="empty-sub">Loading\u2026</div>';
    totalEl.textContent = '';
    scPickerAllItems = [];
    // Keep previously-confirmed selections (coming back to re-edit) so the
    // user doesn't lose their picks just by reopening the picker.
    scPickerChosen = {};
    (disbState.storageCostSelections || []).forEach(function (s) {
      scPickerChosen[s.logistic_id + '|' + s.batch_type + '|' + s.batch_ref_id + '|' + s.period_index] = s;
    });
    hide(disbDetailsOverlay);
    show(disbScPickerOverlay);

    fetch('ajax/list_storage_cost_payable.php?activity_id=' + encodeURIComponent(disbState.activity_id))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          listEl.innerHTML = '';
          errEl.textContent = res.message || 'Failed to load Storage Cost.';
          errEl.style.display = 'block';
          return;
        }
        scPickerAllItems = res.data.items || [];
        scRenderPicker();
      })
      .catch(function () {
        listEl.innerHTML = '';
        errEl.textContent = 'Connection error while loading Storage Cost.';
        errEl.style.display = 'block';
      });
  }

  function scPickerUpdateTotal() {
    var total = 0;
    Object.keys(scPickerChosen).forEach(function (k) { total += scPickerChosen[k].amount; });
    document.getElementById('disbScPickerTotal').textContent =
      total > 0 ? ('Total selected: ' + formatIDR(total)) : '';
  }

  function scRenderPicker() {
    var listEl = document.getElementById('disbScPickerList');
    listEl.innerHTML = '';
    if (!scPickerAllItems.length) {
      listEl.innerHTML = '<div class="empty-state">No outstanding Storage Cost for this Activity Code.</div>';
      scPickerUpdateTotal();
      return;
    }
    scPickerAllItems.forEach(function (it) {
      var key = scPickerKey(it);
      var existing = scPickerChosen[key];

      var row = document.createElement('div');
      row.className = 'card';
      row.style.cssText = 'padding:10px 12px; margin-bottom:8px;';

      var top = document.createElement('div');
      top.style.cssText = 'display:flex; align-items:center; gap:8px;';

      var cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.checked = !!existing;

      var labelWrap = document.createElement('div');
      labelWrap.style.flex = '1';
      var nameLine = document.createElement('div');
      nameLine.textContent = it.product_name + ' \u2014 ' + it.label;
      var subLine = document.createElement('div');
      subLine.className = 'empty-sub';
      subLine.textContent = it.date_range + ' \u00b7 Remaining: ' + formatIDR(it.remaining) +
        (it.paid_so_far > 0 ? ' (of ' + formatIDR(it.total_cost) + ', ' + formatIDR(it.paid_so_far) + ' already paid)' : '');
      labelWrap.appendChild(nameLine);
      labelWrap.appendChild(subLine);

      var amtInput = document.createElement('input');
      amtInput.type = 'text';
      amtInput.className = 'input input-number-comma';
      amtInput.style.width = '140px';
      amtInput.placeholder = 'Amount';
      amtInput.value = existing ? fmtPlainAmount(existing.amount) : fmtPlainAmount(it.remaining);
      amtInput.disabled = !cb.checked;

      function commit() {
        if (!cb.checked) {
          delete scPickerChosen[key];
          scPickerUpdateTotal();
          return;
        }
        var amt = parseNumberInput(amtInput.value);
        if (isNaN(amt) || amt <= 0) amt = it.remaining;
        if (amt > it.remaining) amt = it.remaining;
        amtInput.value = fmtPlainAmount(amt);
        scPickerChosen[key] = {
          logistic_id: it.logistic_id, batch_type: it.batch_type, batch_ref_id: it.batch_ref_id,
          period_index: it.period_index, amount: amt,
          label: it.product_name + ' \u2014 ' + it.label, date_range: it.date_range
        };
        scPickerUpdateTotal();
      }

      cb.addEventListener('change', function () {
        amtInput.disabled = !cb.checked;
        if (cb.checked && !amtInput.value) amtInput.value = fmtPlainAmount(it.remaining);
        commit();
      });
      amtInput.addEventListener('change', commit);

      top.appendChild(cb);
      top.appendChild(labelWrap);
      top.appendChild(amtInput);
      row.appendChild(top);
      listEl.appendChild(row);
    });
    scPickerUpdateTotal();
  }

  document.getElementById('btnDisbScPickerBack').addEventListener('click', function () {
    hide(disbScPickerOverlay);
    // Going back drops the whole Storage Cost category pick (there's
    // nothing sensible to fall back to) — same as picking another category.
    disbCategorySelect.value = '';
    disbHandleCategoryChange();
    show(disbDetailsOverlay);
  });

  // --- Storage Cost -> Disbursement shortcut from Logistic List (21 Dec
  // 2026, user request) ---
  // logistic_content.php's Storage Cost card (logDetailOverlay) lets the
  // user tick several periods/bills of ONE product and calls this global
  // entry point with { activity_id, preselect: [...] } — preselect items
  // use the EXACT same shape as disbState.storageCostSelections (logistic_id,
  // batch_type, batch_ref_id, period_index, amount, label, date_range), so
  // they're just handed straight to it and the picker (opened below) reuses
  // them as its starting scPickerChosen with zero extra plumbing. Both
  // *_content.php are separate IIFEs sharing nothing but `window` (see
  // PROJECT_NOTES.md §3, all sections are one page, shown/hidden via
  // footer.php's [data-target] switcher) — so this jumps to the Transactions
  // section the SAME way a sidebar click would (simulated .click() on the
  // matching [data-target] element), then waits one tick (setTimeout 0) so
  // this runs AFTER the section's own "just switched in -> reset to entry
  // fly window" MutationObserver handler (see the `observer` above) instead
  // of racing it — that handler's showOnlyView()/show(entryOverlay) would
  // otherwise stack right on top of what this sets up.
  window.aosOpenStorageCostDisbursement = function (opts) {
    opts = opts || {};
    var preselect = opts.preselect || [];
    var navEl = document.querySelector('[data-target="transactions"]');
    if (navEl) { navEl.click(); }

    setTimeout(function () {
      function proceed(a) {
        disbState.department_key = a.department_key;
        disbState.department_label = a.department || a.department_key;
        disbState.activity_id = a.id;
        disbState.activity_name = a.activity_name;
        disbState.activity_code = a.activity_code;
        disbState.cashflow = a.cashflow;
        disbState.storageCostSelections = preselect.length ? preselect : null;
        var preselectTotal = 0;
        for (var i = 0; i < preselect.length; i++) { preselectTotal += preselect[i].amount; }
        disbState.storageCostTotal = preselectTotal;

        hide(entryOverlay);
        hide(passwordOverlay);
        hide(disbDepartmentOverlay);
        hide(disbActivityOverlay);
        document.getElementById('disbSelectedActivityLabel').value = a.activity_code + ' \u2014 ' + a.activity_name;
        document.getElementById('disbCashflow').value = a.cashflow;
        document.getElementById('disbPurpose').value = '';
        document.getElementById('disbDetailsError').style.display = 'none';
        show(disbDetailsOverlay);

        loadDisbCategories(null, function () {
          var opts2 = disbCategorySelect.options;
          var scOption = null;
          for (var j = 0; j < opts2.length; j++) {
            if (opts2[j].textContent.trim().toUpperCase() === 'STORAGE COST') { scOption = opts2[j]; break; }
          }
          if (scOption) {
            disbCategorySelect.value = scOption.value;
            disbHandleCategoryChange(); // locks Cashflow + opens the picker, which reads disbState.storageCostSelections above as its starting selection
          }
        });
      }

      if (typeof activityListCache !== 'undefined' && activityListCache && activityListCache.length) {
        var found = null;
        for (var k = 0; k < activityListCache.length; k++) {
          if (String(activityListCache[k].id) === String(opts.activity_id)) { found = activityListCache[k]; break; }
        }
        if (found) { proceed(found); }
      } else {
        loadActivityList().then(function () {
          var found2 = null;
          for (var m = 0; m < (activityListCache || []).length; m++) {
            if (String(activityListCache[m].id) === String(opts.activity_id)) { found2 = activityListCache[m]; break; }
          }
          if (found2) { proceed(found2); }
        });
      }
    }, 0);
  };

  document.getElementById('btnDisbScPickerConfirm').addEventListener('click', function () {
    var errEl = document.getElementById('disbScPickerError');
    var selections = Object.keys(scPickerChosen).map(function (k) { return scPickerChosen[k]; });
    if (!selections.length) {
      errEl.textContent = 'Select at least one Storage Cost period to pay.';
      errEl.style.display = 'block';
      return;
    }
    errEl.style.display = 'none';
    disbState.storageCostSelections = selections;
    // Auto-build the Transaction Purpose in English, from the periods
    // actually picked — this REPLACES manual typing for this category
    // (user request): "STORAGE COST FOR <product> - <batch/period label>
    // (<date range>)", one clause per selection, joined with "; ".
    var purposeText = 'STORAGE COST FOR ' + selections.map(function (s) {
      return s.label + ' (' + s.date_range + ')';
    }).join('; ');
    if (purposeText.length > 255) purposeText = purposeText.substring(0, 255);
    document.getElementById('disbPurpose').value = purposeText.toUpperCase();
    var total = 0;
    selections.forEach(function (s) { total += s.amount; });
    disbState.storageCostTotal = total;
    hide(disbScPickerOverlay);
    show(disbDetailsOverlay);
  });

  document.getElementById('btnDisbAddCategory').addEventListener('click', function () {
    var btn = this;
    var errBox = document.getElementById('disbDetailsError');
    var nameEl = document.getElementById('disbNewCategoryName');
    var name = nameEl.value.trim().toUpperCase();
    if (!name) {
      errBox.textContent = 'Category name is required.';
      errBox.style.display = 'block';
      return;
    }
    errBox.style.display = 'none';
    btn.disabled = true;
    var fd = new FormData();
    fd.append('category_name', name);
    fetch('ajax/save_disbursement_category.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok) {
          errBox.textContent = res.message || 'Failed to save the category.';
          errBox.style.display = 'block';
          return;
        }
        // Reload the list and select the new (or already existing) category.
        loadDisbCategories(res.data.id);
      })
      .catch(function () {
        btn.disabled = false;
        errBox.textContent = 'Connection error while saving the category.';
        errBox.style.display = 'block';
      });
  });

  // --- Manage categories (rename / delete, no password) ---
  function disbManageError(msg) {
    var errBox = document.getElementById('disbManageCategoryError');
    if (!msg) { errBox.style.display = 'none'; return; }
    errBox.textContent = msg;
    errBox.style.display = 'block';
  }

  function disbCategoryAction(url, fields) {
    disbManageError('');
    var fd = new FormData();
    Object.keys(fields).forEach(function (k) { fd.append(k, fields[k]); });
    fetch(url, { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          disbManageError(res.message || 'Action failed.');
          return;
        }
        loadManageCategories();
      })
      .catch(function () { disbManageError('Connection error.'); });
  }

  function renderManageCategories(rows) {
    var list = document.getElementById('disbManageCategoryList');
    list.innerHTML = '';
    if (!rows.length) {
      list.innerHTML = '<div class="empty-sub">No categories yet.</div>';
      return;
    }
    rows.forEach(function (c) {
      var row = document.createElement('div');
      row.style.cssText = 'display:flex; gap:8px; align-items:center; margin-bottom:8px;';

      var input = document.createElement('input');
      input.type = 'text';
      input.className = 'input input-uppercase';
      input.maxLength = 100;
      input.value = c.category_name;
      input.style.flex = '1';

      var renameBtn = document.createElement('button');
      renameBtn.type = 'button';
      renameBtn.className = 'btn btn-secondary';
      renameBtn.textContent = 'Rename';
      renameBtn.addEventListener('click', function () {
        var name = input.value.trim().toUpperCase();
        if (!name) { disbManageError('Category name is required.'); return; }
        disbCategoryAction('ajax/update_disbursement_category.php', { id: c.id, category_name: name });
      });

      var delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'btn btn-danger';
      delBtn.textContent = 'Delete';
      delBtn.addEventListener('click', function () {
        if (!confirm('Delete category "' + c.category_name + '"?')) { return; }
        disbCategoryAction('ajax/delete_disbursement_category.php', { id: c.id });
      });

      row.appendChild(input);
      row.appendChild(renameBtn);
      row.appendChild(delBtn);
      list.appendChild(row);
    });
  }

  function loadManageCategories() {
    fetch('ajax/list_disbursement_categories.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) { disbManageError(res.message || 'Failed to load categories.'); return; }
        renderManageCategories(res.data || []);
      })
      .catch(function () { disbManageError('Could not load the category list.'); });
  }

  document.getElementById('btnDisbManageCategories').addEventListener('click', function () {
    disbManageError('');
    document.getElementById('disbManageCategoryList').innerHTML = '<div class="empty-sub">Loading...</div>';
    show(disbManageCategoryOverlay);
    loadManageCategories();
  });

  document.getElementById('btnDisbManageCategoryClose').addEventListener('click', function () {
    hide(disbManageCategoryOverlay);
    // Refresh the dropdown, keeping the current pick if it still exists.
    var cur = disbCategorySelect.value;
    var keepId = (cur && cur !== DISB_NEW_CATEGORY_VALUE) ? parseInt(cur, 10) : disbState.category_id;
    loadDisbCategories(keepId);
  });

  // --- Disbursement step 3: Cashflow + Purpose ---
  document.getElementById('btnDisbDetailsBack').addEventListener('click', function () {
    hide(disbDetailsOverlay);
    renderDisbActivityList();
    show(disbActivityOverlay);
  });

  document.getElementById('btnDisbDetailsNext').addEventListener('click', function () {
    var errBox = document.getElementById('disbDetailsError');
    var catVal = disbCategorySelect.value;
    if (!catVal || catVal === DISB_NEW_CATEGORY_VALUE) {
      errBox.textContent = 'Disbursement Category is required.';
      errBox.style.display = 'block';
      return;
    }
    var purpose = document.getElementById('disbPurpose').value.trim();
    if (!purpose) {
      errBox.textContent = 'Transaction Purpose is required.';
      errBox.style.display = 'block';
      return;
    }
    if (disbSelectedCategoryIsStorageCost() && !(disbState.storageCostSelections && disbState.storageCostSelections.length)) {
      errBox.textContent = 'Select at least one Storage Cost period to pay.';
      errBox.style.display = 'block';
      return;
    }
    disbState.cashflow = document.getElementById('disbCashflow').value;
    disbState.category_id = parseInt(catVal, 10);
    disbState.purpose = purpose.toUpperCase();
    hide(disbDetailsOverlay);
    resetCaptureForm();
    if (disbState.storageCostSelections && disbState.storageCostSelections.length) {
      // Pre-fill the Transaction Amount with the sum confirmed in the
      // picker — this IS the money being paid out, nothing to OCR/guess.
      // Still editable/re-scannable like any other capAmount value; the
      // Save step below re-checks it matches the Storage Cost total.
      capAmount.value = fmtPlainAmount(disbState.storageCostTotal || 0);
      recalcCapAmountPreview();
    }
    showOnlyView(viewDisbursementCapture);
  });

  document.getElementById('btnDisbCaptureBack').addEventListener('click', function () {
    showOnlyView(viewEmpty);
    show(entryOverlay);
  });

  // ==========================================================
  // Disbursement — Document capture (upload, viewer, semi-automatic
  // block-to-OCR via Tesseract.js, manual entry, save).
  // ==========================================================

  // pdf.js / Tesseract.js are loaded lazily (only once, only when this
  // section is actually used) rather than unconditionally in <head>, so
  // pages that never touch Transactions don't pay for them.
  var libLoadPromise = null;
  function ensureCaptureLibs() {
    if (libLoadPromise) return libLoadPromise;
    libLoadPromise = new Promise(function (resolve, reject) {
      var pending = 2;
      function done() { pending--; if (pending === 0) resolve(); }
      function fail(src) { return function () { reject(new Error('Failed to load ' + src)); }; }

      if (window.pdfjsLib) {
        done();
      } else {
        var s1 = document.createElement('script');
        s1.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
        s1.onload = function () {
          window.pdfjsLib.GlobalWorkerOptions.workerSrc =
            'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
          done();
        };
        s1.onerror = fail('pdf.js');
        document.head.appendChild(s1);
      }

      if (window.Tesseract) {
        done();
      } else {
        var s2 = document.createElement('script');
        s2.src = 'https://cdnjs.cloudflare.com/ajax/libs/tesseract.js/5.0.4/tesseract.min.js';
        s2.onload = done;
        s2.onerror = fail('tesseract.js');
        document.head.appendChild(s2);
      }
    });
    return libLoadPromise;
  }

  var capFileInput   = document.getElementById('capFileInput');
  // Additional Documents (Disbursement only) — optional, 0+ files, no
  // OCR/viewer engine involved; just held in memory until Save.
  var capAdditionalDocsInput = document.getElementById('capAdditionalDocsInput');
  var capAdditionalDocsList  = document.getElementById('capAdditionalDocsList');
  var capAdditionalFiles = []; // File[] currently selected
  var capViewerWrap  = document.getElementById('capViewerWrap');
  document.body.appendChild(capViewerWrap); // fullscreen: keep it out of any clipped/transformed ancestor
  var capStage       = document.getElementById('capStage');
  var capZoomLabel   = document.getElementById('capZoomLabel');
  var btnCapOpenViewer = document.getElementById('btnCapOpenViewer');
  var capCanvas      = document.getElementById('capCanvas');
  var capCtx         = capCanvas.getContext('2d');
  var capPageInfo    = document.getElementById('capPageInfo');
  var btnCapPrevPage = document.getElementById('btnCapPrevPage');
  var btnCapNextPage = document.getElementById('btnCapNextPage');
  var capBlockHint   = document.getElementById('capBlockHint');
  var capOcrBusy     = document.getElementById('capOcrBusy');
  var capExchangeRateGroup = document.getElementById('capExchangeRateGroup');
  var capCurrency    = document.getElementById('capCurrency');
  var capAmount      = document.getElementById('capAmount');
  var capAmountPreview = document.getElementById('capAmountPreview');
  var capBankFeeButtons   = Array.prototype.slice.call(document.querySelectorAll('.btn-cap-fee-opt'));
  var capBankFeeCustomRow = document.getElementById('capBankFeeCustomRow');
  var capBankFeeCustom    = document.getElementById('capBankFeeCustom');
  var capBankFeeSelected  = '0'; // '0' | '2500' | '6500' | 'custom'
  var capExchangeRate = document.getElementById('capExchangeRate');
  var capFinalAmountIdr = document.getElementById('capFinalAmountIdr');
  var capFinalAmountPreview = document.getElementById('capFinalAmountPreview');

  var capDoc = null;       // pdf.js document instance, null if a plain image
  var capNumPages = 1;
  var capCurrentPage = 1;
  var capUploadedFile = null; // the raw File, sent as-is on Save
  var armedScanField = null;  // field id currently waiting for a drag-box, or null
  var scanTriggerSource = null; // 'picker' | 'manual' — decides what happens after OCR finishes
  var blockModeArmed = false; // false = user can still scroll/pan freely; true = next drag on canvas draws the crop box
  // Which wizard currently owns the shared viewer/canvas/field-picker above:
  // 'disbursement' (capDate, capAmount, ...) or 'payment' (payCapDate, payCapAmount, ...).
  // Only one wizard is ever open at a time, so one viewer instance is reused — this just
  // decides which fields openFieldPicker() lists. See data-cap-group on each Scan button.
  var activeCapGroup = 'disbursement';

  function capBlockHintArmingText(label) {
    return 'Field: "' + label + '". Scroll/zoom to find it, then double-tap (or double-click) the spot to start blocking. Triple-tap to skip this field.';
  }
  function capBlockHintDraggingText(label) {
    return 'Field: "' + label + '". Now drag a box around the value.';
  }

  function renderCapAdditionalDocsList() {
    if (!capAdditionalDocsList) return;
    if (!capAdditionalFiles.length) {
      capAdditionalDocsList.textContent = '';
      return;
    }
    capAdditionalDocsList.textContent = capAdditionalFiles.length + ' file(s) selected: ' +
      capAdditionalFiles.map(function (f) { return f.name; }).join(', ');
  }

  function resetCaptureForm() {
    activeCapGroup = 'disbursement';
    capFileInput.value = '';
    capUploadedFile = null;
    if (capAdditionalDocsInput) capAdditionalDocsInput.value = '';
    capAdditionalFiles = [];
    renderCapAdditionalDocsList();
    capDoc = null;
    capNumPages = 1;
    capCurrentPage = 1;
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    tapCount = 0;
    if (tapTimer) clearTimeout(tapTimer);
    capViewerWrap.style.display = 'none';
    capBlockHint.style.display = 'none';
    capZoom = 1;
    btnCapOpenViewer.style.display = 'none';
    hide(capFieldPickerOverlay);
    capCtx.clearRect(0, 0, capCanvas.width, capCanvas.height);
    ['capDate', 'capSourceBank', 'capDestBank', 'capSourceAccountNumber',
     'capSourceAccountName', 'capDestAccountNumber', 'capDestAccountName',
     'capNotes', 'capAmount', 'capExchangeRate', 'capBankFeeCustom'].forEach(function (id) {
      document.getElementById(id).value = '';
    });
    capFields.forEach(function (f) { updateScanButtonVisibility(f.id); });
    capCurrency.value = 'IDR';
    capFinalAmountIdr.value = '';
    capFinalAmountPreview.textContent = '';
    capAmountPreview.textContent = '';
    setCapFeeSelected('0');
    capExchangeRateGroup.style.display = 'none';
    document.getElementById('capError').style.display = 'none';
  }

  // Shared by the Disbursement file input (capFileInput) AND the Invoice
  // Payment file input (payCapFileInput) — both just hand their File off to
  // this one loader; which "Open Document"/error box it affects is decided
  // by openViewerBtn/errorBoxId since the two wizards otherwise share the
  // exact same viewer/canvas/field-picker (only one wizard runs at a time).
  function loadCapturedFile(file, openViewerBtn, errorBoxId) {
    if (!file) return;
    capUploadedFile = file;
    capZoom = 1;
    openViewerBtn.style.display = 'inline-flex';
    document.getElementById(errorBoxId).style.display = 'none';

    ensureCaptureLibs().then(function () {
      if (file.type === 'application/pdf') {
        var reader = new FileReader();
        reader.onload = function () {
          window.pdfjsLib.getDocument({ data: new Uint8Array(reader.result) }).promise
            .then(function (pdf) {
              capDoc = pdf;
              capNumPages = pdf.numPages;
              capCurrentPage = 1;
              renderCapPage(true);
            })
            .catch(function () {
              document.getElementById(errorBoxId).textContent = 'Could not read this PDF.';
              document.getElementById(errorBoxId).style.display = 'block';
            });
        };
        reader.readAsArrayBuffer(file);
      } else {
        capDoc = null;
        capNumPages = 1;
        capCurrentPage = 1;
        var img = new Image();
        img.onload = function () {
          capCanvas.width = img.naturalWidth;
          capCanvas.height = img.naturalHeight;
          capCtx.drawImage(img, 0, 0);
          openCapViewer();
          updateCapPageControls();
          openFieldPicker();
        };
        img.src = URL.createObjectURL(file);
      }
    }).catch(function (err) {
      document.getElementById(errorBoxId).textContent = 'Could not load the document viewer (' + err.message + ').';
      document.getElementById(errorBoxId).style.display = 'block';
    });
  }

  capFileInput.addEventListener('change', function () {
    loadCapturedFile(capFileInput.files[0], btnCapOpenViewer, 'capError');
  });

  // Additional Documents — plain multi-file attach, appended to whatever
  // was already picked (so the user can add more across several clicks
  // instead of the selection being replaced each time).
  if (capAdditionalDocsInput) {
    capAdditionalDocsInput.addEventListener('change', function () {
      Array.prototype.slice.call(capAdditionalDocsInput.files).forEach(function (f) {
        capAdditionalFiles.push(f);
      });
      capAdditionalDocsInput.value = ''; // allow picking the same file name again later
      renderCapAdditionalDocsList();
    });
  }

  // ---- Fullscreen viewer: open / zoom / close ----
  var capZoom = 1; // 1 = fit to viewer width
  var CAP_ZOOM_MIN = 0.5, CAP_ZOOM_MAX = 4, CAP_ZOOM_STEP = 0.25;

  function applyCapZoom() {
    var stageW = capStage.clientWidth;
    if (!stageW) return; // viewer is hidden, nothing to size yet
    var fitW = Math.max(200, stageW - 16);
    capCanvas.style.width = Math.round(fitW * capZoom) + 'px';
    capCanvas.style.height = 'auto';
    capZoomLabel.textContent = Math.round(capZoom * 100) + '%';
    if (adjustBox) renderAdjustUI(); // zoom changed the canvas's on-screen rect, resync the overlay
  }

  function openCapViewer() {
    capViewerWrap.style.display = 'flex';
    applyCapZoom();
  }

  function setCapZoom(next) {
    next = Math.min(CAP_ZOOM_MAX, Math.max(CAP_ZOOM_MIN, next));
    if (next === capZoom) return;
    // Keep whatever is at the centre of the view roughly in place.
    var cx = (capStage.scrollLeft + capStage.clientWidth / 2) / Math.max(1, capStage.scrollWidth);
    var cy = (capStage.scrollTop + capStage.clientHeight / 2) / Math.max(1, capStage.scrollHeight);
    capZoom = next;
    applyCapZoom();
    capStage.scrollLeft = cx * capStage.scrollWidth - capStage.clientWidth / 2;
    capStage.scrollTop = cy * capStage.scrollHeight - capStage.clientHeight / 2;
  }

  document.getElementById('btnCapZoomIn').addEventListener('click', function () { setCapZoom(capZoom + CAP_ZOOM_STEP); });
  document.getElementById('btnCapZoomOut').addEventListener('click', function () { setCapZoom(capZoom - CAP_ZOOM_STEP); });
  document.getElementById('btnCapZoomFit').addEventListener('click', function () { setCapZoom(1); });
  window.addEventListener('resize', function () {
    if (capViewerWrap.style.display === 'flex') applyCapZoom();
  });

  // Closes the viewer and cancels any half-finished "arm a field" state.
  function closeCapViewer() {
    exitAdjustMode();
    hide(capFieldPickerOverlay);
    capViewerWrap.style.display = 'none';
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    tapCount = 0;
    if (tapTimer) clearTimeout(tapTimer);
    capBlockHint.style.display = 'none';
  }
  document.getElementById('btnCapViewerClose').addEventListener('click', closeCapViewer);
  btnCapOpenViewer.addEventListener('click', function () { if (capUploadedFile) openCapViewer(); });
  document.getElementById('btnCapFields').addEventListener('click', function () {
    if (!armedScanField) openFieldPicker();
  });

  function renderCapPage(openPickerAfter) {
    if (!capDoc) return;
    capDoc.getPage(capCurrentPage).then(function (page) {
      var viewport = page.getViewport({ scale: 2 }); // higher native resolution: sharper zoom + better OCR crops
      capCanvas.width = viewport.width;
      capCanvas.height = viewport.height;
      page.render({ canvasContext: capCtx, viewport: viewport }).promise.then(function () {
        openCapViewer();
        updateCapPageControls();
        if (openPickerAfter) openFieldPicker();
      });
    });
  }

  function updateCapPageControls() {
    if (capNumPages > 1) {
      capPageInfo.textContent = 'Page ' + capCurrentPage + ' of ' + capNumPages;
      btnCapPrevPage.style.display = capCurrentPage > 1 ? 'inline-block' : 'none';
      btnCapNextPage.style.display = capCurrentPage < capNumPages ? 'inline-block' : 'none';
    } else {
      capPageInfo.textContent = '';
      btnCapPrevPage.style.display = 'none';
      btnCapNextPage.style.display = 'none';
    }
  }

  btnCapPrevPage.addEventListener('click', function () {
    if (capCurrentPage > 1) { exitAdjustMode(); capCurrentPage--; renderCapPage(); }
  });
  btnCapNextPage.addEventListener('click', function () {
    if (capCurrentPage < capNumPages) { exitAdjustMode(); capCurrentPage++; renderCapPage(); }
  });

  // --- Field metadata, built from the Scan buttons' own data attributes so
  // there's a single source of truth (HTML) instead of a duplicate JS list.
  var capFields = Array.prototype.map.call(document.querySelectorAll('.btn-cap-scan'), function (btn) {
    return { id: btn.getAttribute('data-scan-field'), label: btn.getAttribute('data-scan-label'), btn: btn };
  });

  function scanButtonFor(fieldId) {
    var f = capFields.filter(function (f) { return f.id === fieldId; })[0];
    return f ? f.btn : null;
  }

  // Scan buttons are no longer tied to "field has a value". Every field has
  // one, but it stays hidden until the user focuses that field to type
  // manually (see focus/blur handlers below). This function now just hides it.
  function updateScanButtonVisibility(fieldId) {
    var btn = scanButtonFor(fieldId);
    if (btn) btn.classList.remove('visible');
  }

  // Reveal each field's Scan button the moment it has a value — whether
  // typed manually or filled by OCR — and keep it hidden while empty
  // (nothing to re-block yet).
  capFields.forEach(function (f) {
    var el = document.getElementById(f.id);
    el.addEventListener('focus', function () {
      capFields.forEach(function (o) { if (o.id !== f.id) o.btn.classList.remove('visible'); });
      delete f.btn.dataset.keep;
      f.btn.classList.add('visible');
    });
    el.addEventListener('blur', function () {
      // Small delay + "keep" flag so tapping the Scan button itself (which
      // blurs the input first) doesn't make the button vanish before the click lands.
      setTimeout(function () {
        if (!f.btn.dataset.keep && document.activeElement !== el) f.btn.classList.remove('visible');
      }, 250);
    });
    f.btn.addEventListener('pointerdown', function () { f.btn.dataset.keep = '1'; });
  });

  // --- Field Picker: opens right after upload, and again after each scan,
  // so the whole field list can be worked through without hunting for
  // individual Scan buttons. ---
  function openFieldPicker() {
    var listEl = document.getElementById('capFieldPickerList');
    listEl.innerHTML = '';
    capFields.filter(function (f) {
      return f.btn.getAttribute('data-cap-group') === activeCapGroup;
    }).forEach(function (f) {
      var val = document.getElementById(f.id).value;
      var row = document.createElement('div');
      row.className = 'accordion-row';
      row.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:var(--space-3); padding:var(--space-3) 0; cursor:pointer; border-bottom:1px solid var(--shadow-dark);';

      var label = document.createElement('div');
      label.style.fontWeight = '600';
      label.textContent = f.label;

      var value = document.createElement('div');
      value.className = 'empty-sub';
      value.style.cssText = 'max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; text-align:right;';
      value.textContent = val ? val : '— empty —';

      row.appendChild(label);
      row.appendChild(value);
      row.addEventListener('click', function () {
        hide(capFieldPickerOverlay);
        scanTriggerSource = 'picker';
        armedScanField = f.id;
        blockModeArmed = false;
        capCanvas.style.cursor = '';
        capBlockHint.textContent = capBlockHintArmingText(f.label);
        capBlockHint.style.display = 'block';
      });
      listEl.appendChild(row);
    });
    show(capFieldPickerOverlay);
  }

  document.getElementById('btnCapFieldPickerDone').addEventListener('click', closeCapViewer);

  // --- Scan buttons next to each field: a targeted re-scan outside the
  // picker flow (e.g. fixing one field that OCR misread). Only visible
  // once that field has a value (see updateScanButtonVisibility above). ---
  capFields.forEach(function (f) {
    f.btn.addEventListener('click', function () {
      delete f.btn.dataset.keep;
      f.btn.classList.remove('visible');
      if (!capUploadedFile) {
        document.getElementById('capError').textContent = 'Upload a document first.';
        document.getElementById('capError').style.display = 'block';
        return;
      }
      scanTriggerSource = 'manual';
      armedScanField = f.id;
      blockModeArmed = false;
      capCanvas.style.cursor = '';
      capBlockHint.textContent = capBlockHintArmingText(f.label);
      capBlockHint.style.display = 'block';
      openCapViewer(); // re-open the document for reblocking
    });
  });

  // --- Tap/click counting: arms the actual block-drag mode after a
  // double-tap (so a single tap/scroll while hunting for the right spot
  // doesn't accidentally start drawing a box), and skips the current field
  // after a triple-tap (nothing found here, move on). Counted only while a
  // field is armed but block mode isn't ready yet — once dragging starts,
  // this is inert.
  var tapCount = 0;
  var tapTimer = null;
  var TAP_WINDOW_MS = 400;

  capCanvas.addEventListener('click', function () {
    if (!armedScanField || blockModeArmed) return;
    tapCount++;
    if (tapTimer) clearTimeout(tapTimer);
    tapTimer = setTimeout(function () {
      if (tapCount === 2) {
        blockModeArmed = true;
        capCanvas.style.cursor = 'crosshair';
        capBlockHint.textContent = capBlockHintDraggingText(currentArmedFieldLabel());
      } else if (tapCount >= 3) {
        skipCurrentField();
      }
      tapCount = 0;
    }, TAP_WINDOW_MS);
  });

  function currentArmedFieldLabel() {
    var f = capFields.filter(function (f) { return f.id === armedScanField; })[0];
    return f ? f.label : '';
  }

  function skipCurrentField() {
    var source = scanTriggerSource;
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    capBlockHint.style.display = 'none';
    afterScanCompleted(source);
  }

  // Rubber-band selection directly on the canvas, in canvas pixel space
  // (accounting for CSS scaling since the canvas is displayed at
  // max-width:100% but keeps its native pixel dimensions).
  var dragStart = null;
  var dragBox = null; // floating div drawn over the canvas while dragging

  function canvasPointFromEvent(e) {
    var rect = capCanvas.getBoundingClientRect();
    var scaleX = capCanvas.width / rect.width;
    var scaleY = capCanvas.height / rect.height;
    return {
      x: (e.clientX - rect.left) * scaleX,
      y: (e.clientY - rect.top) * scaleY,
      clientX: e.clientX,
      clientY: e.clientY
    };
  }

  // Shared drag logic: mouse and touch both feed beginDrag/moveDrag/endDrag,
  // so the rubber-band box behaves the same on desktop and on a phone.
  function beginDrag(pt) {
    dragStart = pt;
    dragBox = document.createElement('div');
    dragBox.style.cssText = 'position:fixed; border:2px dashed var(--accent); background:rgba(0,120,255,0.15); pointer-events:none; z-index:9999;';
    document.body.appendChild(dragBox);
    positionDragBox(pt.clientX, pt.clientY, pt.clientX, pt.clientY);
  }

  function moveDrag(clientX, clientY) {
    if (!dragStart || !dragBox) return;
    positionDragBox(dragStart.clientX, dragStart.clientY, clientX, clientY);
  }

  function cancelDrag() {
    if (dragBox && dragBox.parentNode) dragBox.parentNode.removeChild(dragBox);
    dragBox = null;
    dragStart = null;
  }

  function endDrag(end) {
    if (!dragStart || !dragBox) return;
    document.body.removeChild(dragBox);
    dragBox = null;

    var x = Math.max(0, Math.min(dragStart.x, end.x));
    var y = Math.max(0, Math.min(dragStart.y, end.y));
    var w = Math.abs(end.x - dragStart.x);
    var h = Math.abs(end.y - dragStart.y);
    dragStart = null;

    if (w < 6 || h < 6) return; // treat as an accidental click/tap, not a real box
    enterAdjustMode(x, y, w, h);
  }

  // ---- Adjustable crop box: after the initial drag, the box stays on
  // screen with 8 resize handles so a slightly-off selection can be nudged
  // into place before OCR actually runs. User taps "Read" when happy, or
  // "Redraw" to throw the box away and drag a fresh one.
  var adjustBox = null;       // {x,y,w,h} in canvas pixel space, or null when not adjusting
  var adjustBoxEl = null;     // fixed-position dashed outline (visual only)
  var adjustHandleEls = [];   // the 8 fixed-position resize handles
  var activeHandleDir = null; // which handle is currently being dragged, or null
  var ADJUST_MIN = 6;         // minimum box side, in canvas pixels (same floor as the initial drag)
  var ADJUST_HANDLE_DIRS = ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'];
  var ADJUST_HANDLE_CURSOR = {
    nw: 'nwse-resize', n: 'ns-resize', ne: 'nesw-resize', e: 'ew-resize',
    se: 'nwse-resize', s: 'ns-resize', sw: 'nesw-resize', w: 'ew-resize'
  };

  // canvas pixel space -> on-screen fixed-position rect, using the canvas's
  // current CSS size (same scale math as canvasPointFromEvent, inverted).
  function canvasRectToClient(box) {
    var rect = capCanvas.getBoundingClientRect();
    var scaleX = rect.width / capCanvas.width;
    var scaleY = rect.height / capCanvas.height;
    return {
      left: rect.left + box.x * scaleX,
      top: rect.top + box.y * scaleY,
      width: box.w * scaleX,
      height: box.h * scaleY
    };
  }

  function handlePositionFor(dir, r) {
    var x = dir.indexOf('w') !== -1 ? r.left : dir.indexOf('e') !== -1 ? r.left + r.width : r.left + r.width / 2;
    var y = dir.indexOf('n') !== -1 ? r.top : dir.indexOf('s') !== -1 ? r.top + r.height : r.top + r.height / 2;
    return { x: x, y: y };
  }

  // Re-syncs the on-screen box + handles to adjustBox. Called after every
  // resize, and also on zoom/scroll since those change the canvas's CSS
  // rect without changing adjustBox's own (canvas-pixel) coordinates.
  function renderAdjustUI() {
    if (!adjustBox || !adjustBoxEl) return;
    var r = canvasRectToClient(adjustBox);
    adjustBoxEl.style.left = r.left + 'px';
    adjustBoxEl.style.top = r.top + 'px';
    adjustBoxEl.style.width = r.width + 'px';
    adjustBoxEl.style.height = r.height + 'px';
    adjustHandleEls.forEach(function (el) {
      var p = handlePositionFor(el.dataset.dir, r);
      el.style.left = p.x + 'px';
      el.style.top = p.y + 'px';
    });
  }

  function createAdjustHandle(dir) {
    var el = document.createElement('div');
    el.dataset.dir = dir;
    el.style.cssText = 'position:fixed; width:16px; height:16px; margin:-8px 0 0 -8px; border-radius:50%; ' +
      'background:var(--accent); border:2px solid #fff; z-index:10000; touch-action:none; cursor:' + ADJUST_HANDLE_CURSOR[dir] + ';';
    document.body.appendChild(el);
    el.addEventListener('mousedown', function (e) { e.preventDefault(); e.stopPropagation(); activeHandleDir = dir; });
    el.addEventListener('touchstart', function (e) { e.preventDefault(); e.stopPropagation(); activeHandleDir = dir; }, { passive: false });
    return el;
  }

  function enterAdjustMode(x, y, w, h) {
    adjustBox = { x: x, y: y, w: w, h: h };
    adjustBoxEl = document.createElement('div');
    adjustBoxEl.style.cssText = 'position:fixed; border:2px dashed var(--accent); background:rgba(0,120,255,0.1); pointer-events:none; z-index:9999;';
    document.body.appendChild(adjustBoxEl);
    adjustHandleEls = ADJUST_HANDLE_DIRS.map(createAdjustHandle);

    capBlockHint.textContent = 'Field: "' + currentArmedFieldLabel() + '". Geser titik di tiap sisi untuk merapikan blok, lalu tap Read (atau ketuk dua kali = Read, tiga kali = Redraw).';
    capBlockHint.style.display = 'block';
    capAdjustControls.style.display = 'flex'; // grows the hint bar, which can push capStage/canvas down — show it BEFORE measuring

    renderAdjustUI(); // measured only now, after the layout above has settled, so the box lines up with the (possibly shifted) canvas
  }

  function exitAdjustMode() {
    adjustBox = null;
    activeHandleDir = null;
    if (adjustBoxEl && adjustBoxEl.parentNode) adjustBoxEl.parentNode.removeChild(adjustBoxEl);
    adjustBoxEl = null;
    adjustHandleEls.forEach(function (el) { if (el.parentNode) el.parentNode.removeChild(el); });
    adjustHandleEls = [];
    capAdjustControls.style.display = 'none';
  }

  function resizeAdjustBox(clientX, clientY) {
    if (!adjustBox || !activeHandleDir) return;
    var pt = canvasPointFromEvent({ clientX: clientX, clientY: clientY });
    var left = adjustBox.x, top = adjustBox.y, right = adjustBox.x + adjustBox.w, bottom = adjustBox.y + adjustBox.h;
    var dir = activeHandleDir;
    var px = Math.max(0, Math.min(capCanvas.width, pt.x));
    var py = Math.max(0, Math.min(capCanvas.height, pt.y));

    if (dir.indexOf('w') !== -1) left = Math.min(px, right - ADJUST_MIN);
    if (dir.indexOf('e') !== -1) right = Math.max(px, left + ADJUST_MIN);
    if (dir.indexOf('n') !== -1) top = Math.min(py, bottom - ADJUST_MIN);
    if (dir.indexOf('s') !== -1) bottom = Math.max(py, top + ADJUST_MIN);

    adjustBox = { x: left, y: top, w: right - left, h: bottom - top };
    renderAdjustUI();
  }

  document.addEventListener('mousemove', function (e) { resizeAdjustBox(e.clientX, e.clientY); });
  document.addEventListener('mouseup', function () { activeHandleDir = null; });
  document.addEventListener('touchmove', function (e) {
    if (!activeHandleDir || e.touches.length < 1) return;
    resizeAdjustBox(e.touches[0].clientX, e.touches[0].clientY);
    e.preventDefault();
  }, { passive: false });
  document.addEventListener('touchend', function () { activeHandleDir = null; });
  document.addEventListener('touchcancel', function () { activeHandleDir = null; });

  // Zoom and scrolling move the canvas's on-screen rect without touching
  // adjustBox's own (canvas-pixel) coordinates, so the overlay needs a resync.
  capStage.addEventListener('scroll', function () { if (adjustBox) renderAdjustUI(); });

  var capAdjustControls    = document.getElementById('capAdjustControls');
  var btnCapReadSelection  = document.getElementById('btnCapReadSelection');
  var btnCapRedrawSelection = document.getElementById('btnCapRedrawSelection');

  btnCapReadSelection.addEventListener('click', function () {
    if (!adjustBox) return;
    var box = adjustBox;
    exitAdjustMode();
    runOcrOnRegion(box.x, box.y, box.w, box.h);
  });
  btnCapRedrawSelection.addEventListener('click', function () {
    exitAdjustMode();
    blockModeArmed = true;
    capCanvas.style.cursor = 'crosshair';
    capBlockHint.textContent = capBlockHintDraggingText(currentArmedFieldLabel());
    capBlockHint.style.display = 'block';
  });

  // Shortcut for the same two actions: double-tap anywhere in the document
  // area = Read, triple-tap = Redraw (same TAP_WINDOW_MS/counting pattern as
  // the arming tap-counter above, but only live while a box is being adjusted).
  var adjustTapCount = 0;
  var adjustTapTimer = null;
  capStage.addEventListener('click', function (e) {
    if (!adjustBox) return;
    if (e.target && e.target.dataset && e.target.dataset.dir) return; // landed on a resize handle, not a confirm tap
    adjustTapCount++;
    if (adjustTapTimer) clearTimeout(adjustTapTimer);
    adjustTapTimer = setTimeout(function () {
      if (adjustTapCount === 2) btnCapReadSelection.click();
      else if (adjustTapCount >= 3) btnCapRedrawSelection.click();
      adjustTapCount = 0;
    }, TAP_WINDOW_MS);
  });

  function positionDragBox(x1, y1, x2, y2) {
    var left = Math.min(x1, x2), top = Math.min(y1, y2);
    dragBox.style.left = left + 'px';
    dragBox.style.top = top + 'px';
    dragBox.style.width = Math.abs(x2 - x1) + 'px';
    dragBox.style.height = Math.abs(y2 - y1) + 'px';
  }

  // --- Mouse ---
  capCanvas.addEventListener('mousedown', function (e) {
    if (!armedScanField || !blockModeArmed || adjustBox) return; // still scrolling/hunting, or already adjusting a box
    beginDrag(canvasPointFromEvent(e));
    e.preventDefault();
  });
  document.addEventListener('mousemove', function (e) { moveDrag(e.clientX, e.clientY); });
  document.addEventListener('mouseup', function (e) {
    if (!dragStart || !dragBox) return;
    endDrag(canvasPointFromEvent(e));
  });

  // --- Touch ---
  // Before block mode is armed (double-tap), touches are left alone so the
  // page/viewer can still scroll and pinch-zoom. Once armed, touchstart is
  // preventDefault()'d (needs passive:false) so the drag draws a box instead
  // of scrolling the page.
  capCanvas.addEventListener('touchstart', function (e) {
    if (!armedScanField || !blockModeArmed || adjustBox || e.touches.length !== 1) return;
    beginDrag(canvasPointFromEvent(e.touches[0]));
    e.preventDefault();
  }, { passive: false });

  document.addEventListener('touchmove', function (e) {
    if (!dragStart || !dragBox || e.touches.length < 1) return;
    moveDrag(e.touches[0].clientX, e.touches[0].clientY);
    e.preventDefault(); // stop the page from scrolling while a box is being drawn
  }, { passive: false });

  document.addEventListener('touchend', function (e) {
    if (!dragStart || !dragBox) return;
    var t = e.changedTouches && e.changedTouches[0];
    if (!t) { cancelDrag(); return; }
    endDrag(canvasPointFromEvent(t));
  });

  document.addEventListener('touchcancel', cancelDrag);

  function runOcrOnRegion(x, y, w, h) {
    var fieldId = armedScanField;
    var source = scanTriggerSource;
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    capBlockHint.style.display = 'none';

    var crop = document.createElement('canvas');
    crop.width = w;
    crop.height = h;
    crop.getContext('2d').drawImage(capCanvas, x, y, w, h, 0, 0, w, h);

    capOcrBusy.style.display = 'block';
    ensureCaptureLibs().then(function () {
      return window.Tesseract.recognize(crop, 'eng');
    }).then(function (result) {
      capOcrBusy.style.display = 'none';
      applyOcrResult(fieldId, (result.data.text || '').trim());
      afterScanCompleted(source);
    }).catch(function () {
      capOcrBusy.style.display = 'none';
      document.getElementById('capError').textContent = 'OCR failed on that selection — try again or type it manually.';
      document.getElementById('capError').style.display = 'block';
      afterScanCompleted(source);
    });
  }

  // Picker flow -> reopen the picker so the user can continue through the
  // rest of the list. Manual re-scan flow -> just close the document back
  // up, nothing else changes.
  //
  // BUG FIX (16 Nov 2026 test): when the scanned field already had a value,
  // applyOcrResult() -> handleAmountOcrScan() opens capScanAddOverlay ("Add
  // to existing value?") and is still WAITING for the user to pick
  // Replace/Add. This function used to run right after that anyway and,
  // for the picker flow, immediately reopened capFieldPickerOverlay — which
  // sits on top of capScanAddOverlay and hid it, so the confirmation looked
  // like it never appeared (it only showed up once the picker was closed
  // via Done). Now: if a scan-add confirmation is pending, don't reopen the
  // picker (or close the viewer) yet — just remember which one to resume,
  // and let resolvePendingScanAdd() call this again once the user answers.
  function afterScanCompleted(source) {
    if (pendingScanAdd) {
      pendingScanAdd.resumeSource = source;
      return;
    }
    if (source === 'picker') {
      openFieldPicker();
    } else {
      capViewerWrap.style.display = 'none';
    }
  }

  // ---- Date parsing for OCR text -------------------------------------------
  // Banks print dates in many shapes: 15-06-2026, 15-Jun-2026, 15 June 2026,
  // September 25, 2026, 2026/06/15, 15JUN2026 ... Returns "YYYY-MM-DD" or ''.
  // Month names are matched on their first 3 letters, English + Indonesian +
  // Malay (Agu/Ags/Ogos, Mei, Mac, Okt, Des, ...).
  var MONTH_BY_PREFIX = {
    jan: 1, feb: 2, mar: 3, mac: 3, apr: 4, may: 5, mei: 5, jun: 6, jul: 7,
    aug: 8, agu: 8, ags: 8, ogo: 8, sep: 9, oct: 10, okt: 10, nov: 11, dec: 12, des: 12
  };

  function parseOcrDate(raw) {
    var t = String(raw || '');

    // OCR often reads digits as letters inside number-like tokens (2O26, 1l).
    t = t.replace(/\b(?=[0-9OolI]*\d)[0-9OolI]+\b/g, function (tok) {
      return tok.replace(/[Oo]/g, '0').replace(/[lI]/g, '1');
    });
    t = t.toLowerCase()
         .replace(/(\d)(st|nd|rd|th)\b/g, '$1') // 25th -> 25
         .replace(/[\r\n,]+/g, ' ');

    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function build(y, m, d) {
      y = Number(y); m = Number(m); d = Number(d);
      if (y < 100) y += 2000;
      if (y < 1990 || y > 2100 || m < 1 || m > 12 || d < 1) return '';
      if (d > new Date(y, m, 0).getDate()) return '';
      return y + '-' + pad(m) + '-' + pad(d);
    }

    // 1) Month written as a word.
    var month = 0;
    var words = t.match(/[a-z]{3,}/g) || [];
    for (var i = 0; i < words.length && !month; i++) {
      month = MONTH_BY_PREFIX[words[i].slice(0, 3)] || 0;
    }
    if (month) {
      // Also splits glued forms like 15jun2026 because \d+ ignores the letters.
      var nums = t.match(/\d+/g) || [];
      if (nums.length >= 2) {
        var first = nums[0], second = nums[1];
        var res = (first.length === 4 || Number(first) > 31)
          ? build(first, month, second)   // 2026 Jun 15
          : build(second, month, first);  // 15 Jun 2026 / Sep 25 2026
        if (res) return res;
      }
    }

    // 2) All numeric with separators. Day-first unless the numbers say otherwise.
    var m = t.match(/(\d{1,4})\s*[\/\-. ]\s*(\d{1,2})\s*[\/\-. ]\s*(\d{2,4})/);
    if (m) {
      var a = m[1], b = m[2], c = m[3], out = '';
      if (a.length === 4) {
        out = build(a, b, c);                                  // 2026-06-15
      } else if (c.length === 4 || c.length === 2) {
        out = (Number(b) > 12 && Number(a) <= 12)
          ? build(c, a, b)                                     // 06/25/2026 (month-first)
          : build(c, b, a);                                    // 15/06/2026 (day-first)
      }
      if (out) return out;
    }

    // 3) Compact 8 digits: 20260615 or 15062026.
    var compact = t.match(/\b(\d{8})\b/);
    if (compact) {
      var s = compact[1];
      return /^(19|20)/.test(s)
        ? build(s.slice(0, 4), s.slice(4, 6), s.slice(6, 8))
        : build(s.slice(4, 8), s.slice(2, 4), s.slice(0, 2));
    }
    return '';
  }

  // ==========================================================
  // OCR account lookup — after the account number is scanned, match it to
  // Company Bank Accounts (ajax/list_bank_accounts.php -> bank_accounts.json)
  // and fill bank name / account name (/ currency). Disbursement matches the
  // SOURCE account number, Add Payment the DESTINATION account number.
  //   - Full number scanned    -> exact match on the number (spaces/dashes ignored).
  //   - Masked (*******8673)   -> match on the last 4 digits. OCR never reads the
  //                               "*" correctly (it comes back as letters, e.g.
  //                               "SSSSSSSSS8393"), so ANY non-digit in the scanned
  //                               value means "masked": real account numbers are digits.
  //   - Several matches        -> pick one (acctPickOverlay).
  //   - No match               -> register a new account (acctRegisterOverlay,
  //                               password required, saved via save_bank_account.php).
  // Runs right after an OCR scan of that field, and when the user finishes typing
  // it manually (the field's 'change' event = blur/Enter, NOT every keystroke, so a
  // half-typed number is never mistaken for a 4-digit tail).
  // On a match the number field is replaced with the full number as stored,
  // because get_finance_report.php joins transactions to bank_accounts.json by
  // bank_name + account_number — a masked number would never join.
  // ==========================================================
  var ACCT_LOOKUP = {
    disbursement: { numberId: 'capSourceAccountNumber', bankId: 'capSourceBank',
                    nameId: 'capSourceAccountName', currencyId: 'capCurrency', label: 'source' },
    payment:      { numberId: 'payCapDestAccountNumber', bankId: 'payCapDestBank',
                    nameId: 'payCapDestAccountName', currencyId: null, label: 'destination' },
    refund:       { numberId: 'refCapSourceAccountNumber', bankId: 'refCapSourceBank',
                    nameId: 'refCapSourceAccountName', currencyId: null, label: 'source' }
  };
  var acctPickOverlay     = document.getElementById('acctPickOverlay');
  var acctRegisterOverlay = document.getElementById('acctRegisterOverlay');
  var acctPickList        = document.getElementById('acctPickList');
  var acctRegBank         = document.getElementById('acctRegBank');
  var acctRegNumber       = document.getElementById('acctRegNumber');
  var acctRegName         = document.getElementById('acctRegName');
  var acctRegCurrency     = document.getElementById('acctRegCurrency');
  var acctRegIntlBox      = document.getElementById('acctRegIntlBox');
  var acctRegSwift        = document.getElementById('acctRegSwift');
  var acctRegAddress      = document.getElementById('acctRegAddress');
  var acctRegPassword     = document.getElementById('acctRegPassword');
  var acctRegError        = document.getElementById('acctRegError');
  var btnAcctRegSave      = document.getElementById('btnAcctRegSave');
  var acctLookupSeq = 0;      // a newer scan supersedes an older, slower lookup
  var acctPendingGroup = null; // which wizard the open fly window belongs to

  function acctNormalize(s) { return String(s || '').toUpperCase().replace(/[^A-Z0-9]/g, ''); }

  function acctHasMaskChars(s) {
    return /[*#•●]|X{2,}/.test(String(s || '').toUpperCase().replace(/\s+/g, ''));
  }

  // Same 4-character grouping as Settings > Company Bank Accounts.
  function acctGroupNumber(raw) {
    var clean = acctNormalize(raw);
    var groups = clean.match(/.{1,4}/g);
    return groups ? groups.join(' ') : '';
  }

  // -> null when too short to identify anything, else {alnum, masked, tail}.
  function parseScannedAccount(raw) {
    // Spaces, dots and dashes are formatting, not mask. Trailing noise is dropped.
    var body = String(raw || '').toUpperCase().replace(/[\s.\-]+/g, '').replace(/\D+$/, '');
    var m = body.match(/(\d{4})$/);
    if (!m) return null; // fewer than 4 trailing digits: too short to identify anything
    return {
      alnum: body,
      masked: /\D/.test(body) || body.length <= 4,
      tail: m[1]
    };
  }

  function acctFindMatches(accounts, parsed) {
    return accounts.filter(function (a) {
      var n = acctNormalize(a.account_number);
      if (!n) return false;
      return parsed.masked ? n.slice(-4) === parsed.tail : n === parsed.alnum;
    });
  }

  function acctGroupForField(fieldId) {
    for (var g in ACCT_LOOKUP) {
      if (ACCT_LOOKUP.hasOwnProperty(g) && ACCT_LOOKUP[g].numberId === fieldId) return g;
    }
    return null;
  }

  function acctGroupForBankField(fieldId) {
    for (var g in ACCT_LOOKUP) {
      if (ACCT_LOOKUP.hasOwnProperty(g) && ACCT_LOOKUP[g].bankId === fieldId) return g;
    }
    return null;
  }

  function acctSetField(id, value) {
    var el = document.getElementById(id);
    if (!el) return;
    el.value = value;
    updateScanButtonVisibility(id);
  }

  function applyMatchedAccount(group, acc) {
    var cfg = ACCT_LOOKUP[group];
    acctSetField(cfg.bankId, String(acc.bank_name || '').toUpperCase());
    acctSetField(cfg.nameId, String(acc.account_name || '').toUpperCase());
    acctSetField(cfg.numberId, String(acc.account_number || '').toUpperCase());
    if (cfg.currencyId) {
      capCurrency.value = normalizeCurrency(acc.currency) || 'IDR';
      toggleExchangeRateVisibility();
    }
    // The picker (if open) was rendered before these values were filled in.
    if (capFieldPickerOverlay.style.display === 'flex') openFieldPicker();
  }

  function lookupAccount(group) {
    var cfg = ACCT_LOOKUP[group];
    var parsed = parseScannedAccount(document.getElementById(cfg.numberId).value);
    if (!parsed) return;
    var token = ++acctLookupSeq;

    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (token !== acctLookupSeq || activeCapGroup !== group) return;
        // Best-effort: if the list can't be read, say nothing and leave the form as scanned.
        if (!res || !res.success || !Array.isArray(res.accounts)) return;
        var hits = acctFindMatches(res.accounts, parsed);
        if (hits.length === 1) {
          applyMatchedAccount(group, hits[0]);
        } else if (hits.length > 1) {
          openAcctPicker(group, hits,
            'The scanned ' + ACCT_LOOKUP[group].label + ' account number matches more than one bank account. Select the right one.');
        } else {
          openAcctRegister(group, parsed, res.accounts);
        }
      })
      .catch(function () { /* best-effort only */ });
  }

  // ==========================================================
  // Bank-only lookup: sometimes the slip only shows the bank's NAME (no
  // account number or holder name legible at all). Runs after the bank field
  // is scanned/typed, but only while the account number field for that
  // wizard is still empty — the number-based lookup above always wins once
  // a number shows up (see applyOcrResult / the 'change' listeners below).
  // ==========================================================
  function acctBankMatches(accounts, bankValue) {
    var norm = String(bankValue || '').trim().toUpperCase();
    if (!norm) return [];
    return accounts.filter(function (a) {
      return String(a.bank_name || '').trim().toUpperCase() === norm;
    });
  }

  function lookupAccountByBank(group) {
    var cfg = ACCT_LOOKUP[group];
    var bankVal = document.getElementById(cfg.bankId).value.trim();
    if (!bankVal || document.getElementById(cfg.numberId).value.trim()) return;
    var token = ++acctLookupSeq;

    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (token !== acctLookupSeq || activeCapGroup !== group) return;
        if (!res || !res.success || !Array.isArray(res.accounts)) return;
        // The number field may have been filled while this request was in flight.
        if (document.getElementById(cfg.numberId).value.trim()) return;
        var hits = acctBankMatches(res.accounts, bankVal);
        var bankUpper = bankVal.toUpperCase();
        if (hits.length === 1) {
          applyMatchedAccount(group, hits[0]);
        } else if (hits.length > 1) {
          openAcctPicker(group, hits,
            '"' + bankUpper + '" matches more than one bank account. Select the right one.');
        } else {
          openAcctRegisterByBank(group, bankUpper, res.accounts);
        }
      })
      .catch(function () { /* best-effort only */ });
  }

  // ---- Several accounts match: choose one ----
  function openAcctPicker(group, hits, introText) {
    document.getElementById('acctPickIntro').textContent = introText;
    acctPickList.innerHTML = '';
    hits.forEach(function (acc) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn btn-secondary';
      btn.style.cssText = 'text-align:left; white-space:normal; justify-content:flex-start;';
      var cur = acc.currency && acc.currency !== 'IDR' ? ' (' + acc.currency + ')' : '';
      btn.textContent = (acc.bank_name || '-') + ' · ' + (acc.account_number || '-') +
        ' · ' + (acc.account_name || '-') + cur;
      btn.addEventListener('click', function () {
        hide(acctPickOverlay);
        if (activeCapGroup === group) applyMatchedAccount(group, acc);
      });
      acctPickList.appendChild(btn);
    });
    show(acctPickOverlay);
  }
  document.getElementById('btnAcctPickCancel').addEventListener('click', function () {
    hide(acctPickOverlay);
  });

  // ---- No match: register a new account ----
  function toggleAcctRegIntl() {
    acctRegIntlBox.style.display = acctRegCurrency.value && acctRegCurrency.value !== 'IDR' ? 'block' : 'none';
  }
  acctRegCurrency.addEventListener('change', toggleAcctRegIntl);

  function acctShowRegError(msg) {
    acctRegError.textContent = msg;
    acctRegError.style.display = 'block';
  }

  function openAcctRegister(group, parsed, knownAccounts) {
    var cfg = ACCT_LOOKUP[group];
    var intro = 'No bank account matches the scanned ' + cfg.label + ' account number "' +
      document.getElementById(cfg.numberId).value + '". Register it as a new account.' +
      (parsed.masked ? ' Only the last 4 digits were scanned, so type the full account number.' : '');
    openAcctRegisterCore(group, knownAccounts, intro,
      parsed.masked ? '' : acctGroupNumber(parsed.alnum),
      parsed.masked ? acctRegNumber : acctRegBank);
  }

  // Bank known, number/name not — e.g. the slip only shows the bank's name.
  // Number and name stay blank for the user to fill in; bank is prefilled
  // (acctRegBank reads it straight from the wizard's bank field, same as above).
  function openAcctRegisterByBank(group, bankValue, knownAccounts) {
    var cfg = ACCT_LOOKUP[group];
    var intro = 'No account found for bank "' + bankValue + '" — only the bank is known. ' +
      'Register the ' + cfg.label + ' account number and name to continue.';
    openAcctRegisterCore(group, knownAccounts, intro, '', acctRegNumber);
  }

  // Shared by openAcctRegister (number scanned, no match) and
  // openAcctRegisterByBank (only the bank is known). prefillNumber is already
  // grouped/formatted (or '' to leave it for the user); focusEl is whichever
  // field the user should fill in first.
  function openAcctRegisterCore(group, knownAccounts, introText, prefillNumber, focusEl) {
    var cfg = ACCT_LOOKUP[group];
    acctPendingGroup = group;

    document.getElementById('acctRegIntro').textContent = introText;

    var bankNames = [];
    (knownAccounts || []).forEach(function (a) {
      if (a.bank_name && bankNames.indexOf(a.bank_name) === -1) bankNames.push(a.bank_name);
    });
    document.getElementById('acctRegBankList').innerHTML = bankNames.map(function (b) {
      return '<option value="' + String(b).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;') + '"></option>';
    }).join('');

    // Prefill from whatever the slip already gave us.
    acctRegBank.value = document.getElementById(cfg.bankId).value.toUpperCase();
    acctRegName.value = document.getElementById(cfg.nameId).value.toUpperCase();
    acctRegNumber.value = prefillNumber;
    acctRegSwift.value = '';
    acctRegAddress.value = '';
    acctRegPassword.value = '';
    acctRegError.style.display = 'none';
    btnAcctRegSave.disabled = false;

    var wantCurrency = cfg.currencyId ? (normalizeCurrency(capCurrency.value) || 'IDR') : 'IDR';
    fetch('ajax/manage_currencies.php?action=list')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        return (data && data.success && Array.isArray(data.currencies) && data.currencies.length)
          ? data.currencies : ['IDR'];
      })
      .catch(function () { return ['IDR']; })
      .then(function (codes) {
        acctRegCurrency.innerHTML = '';
        codes.forEach(function (code) {
          var opt = document.createElement('option');
          opt.value = code;
          opt.textContent = code;
          acctRegCurrency.appendChild(opt);
        });
        acctRegCurrency.value = codes.indexOf(wantCurrency) !== -1 ? wantCurrency : codes[0];
        toggleAcctRegIntl();
      });

    show(acctRegisterOverlay);
    focusEl.focus();
  }

  document.getElementById('btnAcctRegCancel').addEventListener('click', function () {
    hide(acctRegisterOverlay);
    acctPendingGroup = null;
  });

  // Password first (ajax/verify_password.php sets the 120 s re-verify window),
  // then save_bank_account.php with require_reverify=1 — pattern (b), same as
  // Settings. Pattern (b) answers {success:false,...} when the window expired,
  // so check res.success on the save response.
  function submitAcctRegister() {
    acctRegError.style.display = 'none';

    var bank = acctRegBank.value.trim().toUpperCase();
    var number = acctRegNumber.value.trim().toUpperCase();
    var name = acctRegName.value.trim().toUpperCase();
    var currency = acctRegCurrency.value;
    var swift = acctRegSwift.value.trim().toUpperCase();
    var address = acctRegAddress.value.trim().toUpperCase();
    var pwd = acctRegPassword.value;

    if (!bank || !number || !name || !currency) {
      acctShowRegError('Bank name, account number, account name, and currency are required.');
      return;
    }
    if (acctHasMaskChars(number) || acctNormalize(number).length <= 4) {
      acctShowRegError('Type the full account number (not only the last 4 digits).');
      return;
    }
    if (currency !== 'IDR' && (!swift || !address)) {
      acctShowRegError('SWIFT code and address are required for non-IDR currency.');
      return;
    }
    if (!pwd) {
      acctShowRegError('Password is required.');
      return;
    }

    btnAcctRegSave.disabled = true;
    fetch('ajax/verify_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ password: pwd }).toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          btnAcctRegSave.disabled = false;
          acctShowRegError(res.message || 'Wrong password.');
          return null;
        }
        var fd = new FormData();
        fd.append('bank_name', bank);
        fd.append('account_number', number);
        fd.append('account_name', name);
        fd.append('currency', currency);
        fd.append('swift_code', currency !== 'IDR' ? swift : '');
        fd.append('address', currency !== 'IDR' ? address : '');
        fd.append('require_reverify', '1');
        return fetch('ajax/save_bank_account.php', { method: 'POST', body: fd })
          .then(function (r) { return r.json(); });
      })
      .then(function (res) {
        if (res === null) return; // password step already reported its error
        btnAcctRegSave.disabled = false;
        if (!res || !res.success) {
          acctShowRegError((res && res.message) || 'Failed to save account.');
          return;
        }
        hide(acctRegisterOverlay);
        var group = acctPendingGroup;
        acctPendingGroup = null;
        acctRegPassword.value = '';
        loadDestBankAccounts(); // refresh the Add Payment datalists with the new account
        if (group && activeCapGroup === group) {
          applyMatchedAccount(group, {
            bank_name: bank, account_number: number, account_name: name, currency: currency
          });
        }
      })
      .catch(function () {
        btnAcctRegSave.disabled = false;
        acctShowRegError('Connection error.');
      });
  }
  btnAcctRegSave.addEventListener('click', submitAcctRegister);
  acctRegPassword.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); submitAcctRegister(); }
  });

  // ---------- Amount-field OCR rescan: Replace vs Add ----------
  // Shared by every Amount-type field across all three wizards (capAmount,
  // capBankFeeCustom, payCapAmount, refCapAmount) — NOT capExchangeRate,
  // which is a rate, not money to sum. If the field is still empty (or
  // holds something unparseable), the scan just fills it in as before. If
  // it already holds a valid number, capScanAddOverlay asks whether the new
  // reading replaces it or is added to it (user request, 16 Nov 2026 —
  // "scan dua kali untuk menyatakan itu dijumlahkan", e.g. 5,000 then 1,000
  // scanned again -> 6,000 on Add). `afterSet` is whatever field-specific
  // follow-up (preview/recalc) the caller needs run once the final value is in.
  var pendingScanAdd = null;
  function handleAmountOcrScan(fieldId, rawText, afterSet) {
    var el = document.getElementById(fieldId);
    var parsed = parseOcrAmount(rawText);
    if (isNaN(parsed)) {
      el.value = '';
      afterSet();
      return;
    }
    var existing = parseNumberInput(el.value);
    if (isNaN(existing)) {
      el.value = formatNumberInput(String(parsed));
      afterSet();
      return;
    }
    pendingScanAdd = { fieldId: fieldId, existing: existing, parsed: parsed, afterSet: afterSet };
    document.getElementById('capScanAddIntro').textContent =
      'This field already shows ' + fmtPlainAmount(existing) + '. The new scan read ' +
      fmtPlainAmount(parsed) + '. Add them together to get ' +
      fmtPlainAmount(existing + parsed) + ', or replace the old value with the new reading?';
    // capViewerWrap is moved to <body> with a z-index above every
    // .modal-overlay (so it can never be clipped by an ancestor), which
    // means it also sits visually on top of THIS modal while still open —
    // show() alone wasn't enough, the confirmation was hidden behind the
    // still-open document until the user closed it manually (16 Nov 2026
    // test). Close the document viewer first so the confirmation is
    // actually visible; resolvePendingScanAdd() reopens it afterwards.
    capViewerWrap.style.display = 'none';
    show(document.getElementById('capScanAddOverlay'));
  }
  function resolvePendingScanAdd(sum) {
    if (!pendingScanAdd) return;
    var el = document.getElementById(pendingScanAdd.fieldId);
    var finalVal = sum ? (pendingScanAdd.existing + pendingScanAdd.parsed) : pendingScanAdd.parsed;
    el.value = formatNumberInput(String(finalVal));
    var after = pendingScanAdd.afterSet;
    var resumeSource = pendingScanAdd.resumeSource;
    pendingScanAdd = null;
    hide(document.getElementById('capScanAddOverlay'));
    // Bring the document viewer back before handing off to afterScanCompleted:
    // for the picker flow it needs to be visible again (same as every other
    // field) before the picker reopens on top of it; for a manual re-scan,
    // afterScanCompleted's else-branch below will close it right back down
    // anyway, so reopening it here first is harmless.
    capViewerWrap.style.display = 'flex';
    after();
    // Now that the Add/Replace choice is settled, continue whatever
    // afterScanCompleted() had deferred (reopen the field picker, or close
    // the viewer for a manual re-scan) — see the bug-fix note above it.
    afterScanCompleted(resumeSource);
  }
  document.getElementById('btnCapScanAddSum').addEventListener('click', function () { resolvePendingScanAdd(true); });
  document.getElementById('btnCapScanAddReplace').addEventListener('click', function () { resolvePendingScanAdd(false); });

  // Scanning the Bank Fee (Disbursement only — the only wizard with a
  // scannable fee field right now) also bumps Transaction Amount by the
  // SAME reading, one-way only (user request, 16 Nov 2026): the slip's
  // printed Amount is read first, then its separate Bank Fee line is read,
  // and the fee needs folding into the gross Transaction Amount so
  // recalcCapAmountPreview's Net (= Amount − Bank Fee) still lands on the
  // ORIGINAL amount, with the fee tracked separately rather than coming out
  // of it. No Add/Replace confirmation here — unlike re-scanning the SAME
  // field (handleAmountOcrScan above), this always just adds, silently.
  // Only runs if Transaction Amount already holds a number; if it's still
  // empty, the fee is left to apply to Bank Fee's own field only (see the
  // handleAmountOcrScan call for capBankFeeCustom above) and nothing is
  // bumped here. Uses the freshly-read OCR number itself, not whatever
  // capBankFeeCustom ends up storing (which may itself have gone through
  // an Add/Replace choice for ITS OWN value) — those are independent.
  // After a Bank Fee OCR scan settles (direct fill, or the Add/Replace
  // choice if it already had a value), auto-pick the matching preset
  // button — 2,500 -> "Rp 2,500", 6,500 -> "Rp 6,500", anything else ->
  // "Custom" (so the scanned amount stays visible/editable). Only runs once
  // a number was actually read; if OCR failed (field left empty), the fee
  // selection is left exactly as it was — it only ever starts at "None" on
  // its own (resetDisbursementCapture / setCapFeeSelected('0')), never
  // forced back there by a scan (user request, 16 Nov 2026).
  function autoSelectCapFeeOption() {
    var v = parseNumberInput(capBankFeeCustom.value);
    if (isNaN(v)) return;
    if (v === 2500 || v === 6500) {
      setCapFeeSelected(String(v));
    } else {
      setCapFeeSelected('custom');
    }
  }

  function bumpCapAmountByScannedFee(rawText) {
    var feeParsed = parseOcrAmount(rawText);
    if (isNaN(feeParsed)) return;
    var amountExisting = parseNumberInput(capAmount.value);
    if (isNaN(amountExisting)) return;
    capAmount.value = formatNumberInput(String(amountExisting + feeParsed));
    recalcCapAmountPreview();
  }

  // Best-effort cleanup per field type. The result is ALWAYS left editable
  // afterwards — this just saves typing when OCR reads cleanly.
  function applyOcrResult(fieldId, rawText) {
    var el = document.getElementById(fieldId);
    if (!el) return;

    if (fieldId === 'capDate') {
      var iso = parseOcrDate(rawText);
      var errEl = document.getElementById('capError');
      if (iso) {
        el.value = iso;
        if (errEl.textContent.indexOf('Could not read the date') === 0) errEl.style.display = 'none';
      } else {
        // A <input type="date"> silently drops invalid text, so say what happened.
        el.value = '';
        errEl.textContent = 'Could not read the date from "' + rawText.replace(/\s+/g, ' ').slice(0, 40) + '" — please pick it manually.';
        errEl.style.display = 'block';
      }
    } else if (fieldId === 'capAmount') {
      handleAmountOcrScan(fieldId, rawText, recalcCapAmountPreview);
    } else if (fieldId === 'capBankFeeCustom') {
      handleAmountOcrScan(fieldId, rawText, function () {
        autoSelectCapFeeOption();
        recalcCapAmountPreview();
      });
      bumpCapAmountByScannedFee(rawText);
    } else if (fieldId === 'capExchangeRate') {
      var parsed = parseOcrAmount(rawText);
      el.value = isNaN(parsed) ? '' : formatNumberInput(String(parsed));
      recalcFinalAmount();
    } else if (fieldId === 'capCurrency') {
      el.value = normalizeCurrency(rawText);
      toggleExchangeRateVisibility();
    } else if (fieldId === 'payCapDate') {
      var payIso = parseOcrDate(rawText);
      var payErrEl = document.getElementById('payCapError');
      if (payIso) {
        el.value = payIso;
        if (payErrEl.textContent.indexOf('Could not read the date') === 0) payErrEl.style.display = 'none';
      } else {
        el.value = '';
        payErrEl.textContent = 'Could not read the date from "' + rawText.replace(/\s+/g, ' ').slice(0, 40) + '" — please pick it manually.';
        payErrEl.style.display = 'block';
      }
    } else if (fieldId === 'payCapAmount') {
      // recalcPayCapNotes() is handleAmountOcrScan's afterSet here — same
      // reason as before, applyOcrResult sets .value directly so no 'input' event fires.
      handleAmountOcrScan(fieldId, rawText, recalcPayCapNotes);
    } else if (fieldId === 'refCapAmount') {
      handleAmountOcrScan(fieldId, rawText, recalcRefCapNet);
    } else if (fieldId === 'refCapDate') {
      var refIso = parseOcrDate(rawText);
      var refErrEl = document.getElementById('refCapError');
      if (refIso) {
        el.value = refIso;
        if (refErrEl && refErrEl.textContent.indexOf('Could not read the date') === 0) refErrEl.style.display = 'none';
      } else {
        el.value = '';
        if (refErrEl) {
          refErrEl.textContent = 'Could not read the date from "' + rawText.replace(/\s+/g, ' ').slice(0, 40) + '" — please pick it manually.';
          refErrEl.style.display = 'block';
        }
      }
    } else {
      el.value = rawText.replace(/\s+/g, ' ').trim().toUpperCase();
    }
    updateScanButtonVisibility(fieldId);

    // Source (Disbursement) / destination (Add Payment) account number just
    // scanned -> look it up in Company Bank Accounts. See "OCR account lookup".
    var acctGroup = acctGroupForField(fieldId);
    if (acctGroup && el.value) lookupAccount(acctGroup);

    // Same field's BANK just scanned (number still empty, e.g. only the bank's
    // name is legible on the slip) -> try matching on bank name alone.
    var acctBankGroup = acctGroupForBankField(fieldId);
    if (acctBankGroup && el.value) lookupAccountByBank(acctBankGroup);
  }

  // Manual typing: look up once the user leaves the field / presses Enter.
  // (OCR and applyMatchedAccount set .value directly, which fires no 'change'.)
  Object.keys(ACCT_LOOKUP).forEach(function (group) {
    var numEl = document.getElementById(ACCT_LOOKUP[group].numberId);
    numEl.addEventListener('change', function () {
      if (activeCapGroup === group && numEl.value) lookupAccount(group);
    });
    var bankEl = document.getElementById(ACCT_LOOKUP[group].bankId);
    bankEl.addEventListener('change', function () {
      if (activeCapGroup === group && bankEl.value) lookupAccountByBank(group);
    });
  });

  // --- Currency / amount / final amount interplay ---
  // Slips print local symbols (RM, Rp); we always store the ISO 4217 code.
  var CURRENCY_ALIASES = {
    'RM': 'MYR', 'RINGGIT': 'MYR', 'MYR': 'MYR',
    'RP': 'IDR', 'RUPIAH': 'IDR', 'IDR': 'IDR',
    'US$': 'USD', 'USD': 'USD'
  };
  function normalizeCurrency(raw) {
    var key = String(raw || '').toUpperCase().replace(/[\s.]/g, '');
    if (CURRENCY_ALIASES[key]) return CURRENCY_ALIASES[key];
    return key.replace(/[^A-Z]/g, '').slice(0, 10);
  }
  function toggleExchangeRateVisibility() {
    var isIdr = normalizeCurrency(capCurrency.value) === 'IDR';
    capExchangeRateGroup.style.display = isIdr ? 'none' : 'block';
    recalcFinalAmount();
  }

  // Bank Fee — see the HTML comments above capAmount/Bank Fee form-groups.
  // capAmount holds the slip's GROSS total (what left the company account,
  // possibly OCR-scanned); the NET amount (gross minus the picked fee) is
  // what actually gets saved as the transaction's amount/final_amount_idr,
  // so a bank fee never inflates what Disbursement records as spent.
  function getCapBankFee() {
    if (capBankFeeSelected === 'custom') {
      var v = parseNumberInput(capBankFeeCustom.value);
      return isNaN(v) || v < 0 ? 0 : v;
    }
    var n = parseFloat(capBankFeeSelected);
    return isNaN(n) ? 0 : n;
  }
  function setCapFeeSelected(fee) {
    capBankFeeSelected = fee;
    capBankFeeButtons.forEach(function (btn) {
      var isActive = btn.getAttribute('data-fee') === fee;
      btn.classList.toggle('btn-primary', isActive);
      btn.classList.toggle('btn-secondary', !isActive);
    });
    capBankFeeCustomRow.style.display = (fee === 'custom') ? 'flex' : 'none';
    recalcCapAmountPreview();
  }
  capBankFeeButtons.forEach(function (btn) {
    btn.addEventListener('click', function () { setCapFeeSelected(btn.getAttribute('data-fee')); });
  });
  capBankFeeCustom.addEventListener('input', recalcCapAmountPreview);
  // Reuses fmtPlainAmount(), defined further below alongside the Refund
  // wizard's own Bank Fee preview (hoisted function declaration, same scope).
  function recalcCapAmountPreview() {
    var gross = parseNumberInput(capAmount.value);
    if (isNaN(gross)) { capAmountPreview.textContent = ''; recalcFinalAmount(); return; }
    var fee = getCapBankFee();
    if (fee > 0.0001) {
      capAmountPreview.textContent = fmtPlainAmount(gross) + ' (' + fmtPlainAmount(gross - fee) + ')';
    } else {
      capAmountPreview.textContent = fmtPlainAmount(gross);
    }
    recalcFinalAmount();
  }

  function recalcFinalAmount() {
    var gross = parseNumberInput(capAmount.value);
    if (isNaN(gross)) { capFinalAmountPreview.textContent = ''; return; }
    var fee = getCapBankFee();
    var net = gross - fee;
    var isIdr = normalizeCurrency(capCurrency.value) === 'IDR';
    // netIdr/grossIdr stay undefined if we're waiting on Exchange Rate below
    // (non-IDR, not filled in yet) — the preview is cleared in that case too,
    // same reasoning as recalcCapAmountPreview's own isNaN(gross) bail-out.
    var netIdr, grossIdr;
    if (isIdr) {
      netIdr = net;
      grossIdr = gross;
      capFinalAmountIdr.value = formatNumberInput(String(net));
    } else {
      var rate = parseNumberInput(capExchangeRate.value);
      if (!isNaN(rate)) {
        netIdr = net * rate;
        grossIdr = gross * rate;
        capFinalAmountIdr.value = formatNumberInput(String(netIdr));
      }
    }
    // Same "gross (net)" pattern as capAmountPreview — only shown when
    // there's actually a bank fee (user request, 16 Nov 2026); otherwise
    // the input's own value is the only number that matters here.
    if (fee > 0.0001 && netIdr !== undefined && grossIdr !== undefined) {
      capFinalAmountPreview.textContent = fmtPlainAmount(grossIdr) + ' (' + fmtPlainAmount(netIdr) + ')';
    } else {
      capFinalAmountPreview.textContent = '';
    }
  }

  capCurrency.addEventListener('input', toggleExchangeRateVisibility);
  // Manual typing: convert RM -> MYR, Rp -> IDR once the user leaves the field
  // (not per keystroke, so e.g. typing "RMB" isn't hijacked at "RM").
  capCurrency.addEventListener('change', function () {
    capCurrency.value = normalizeCurrency(capCurrency.value);
    toggleExchangeRateVisibility();
  });
  capAmount.addEventListener('input', recalcCapAmountPreview);
  capExchangeRate.addEventListener('input', recalcFinalAmount);

  // --- Save ---
  document.getElementById('btnCapSave').addEventListener('click', function () {
    var errBox = document.getElementById('capError');
    errBox.style.display = 'none';

    if (!capUploadedFile) {
      errBox.textContent = 'Upload the bank slip first.';
      errBox.style.display = 'block';
      return;
    }
    if (!document.getElementById('capDate').value) {
      errBox.textContent = 'Date is required.';
      errBox.style.display = 'block';
      return;
    }
    var grossAmount = parseNumberInput(capAmount.value);
    if (isNaN(grossAmount) || grossAmount <= 0) {
      errBox.textContent = 'Transaction Amount is not valid.';
      errBox.style.display = 'block';
      return;
    }
    var bankFee = getCapBankFee();
    var amount = grossAmount - bankFee;
    if (amount <= 0) {
      errBox.textContent = 'Bank Fee cannot be greater than or equal to the Transaction Amount.';
      errBox.style.display = 'block';
      return;
    }
    var finalAmount = parseNumberInput(capFinalAmountIdr.value);
    if (isNaN(finalAmount) || finalAmount <= 0) {
      errBox.textContent = 'Final Amount (IDR) is not valid.';
      errBox.style.display = 'block';
      return;
    }

    // Storage Cost link: the NET amount actually being saved must still
    // match what was confirmed in the picker — if the user rescanned/edited
    // the Amount field afterwards and it no longer adds up, stop here
    // rather than silently saving a mismatched allocation (server re-checks
    // this too, this is just a friendlier earlier error).
    if (disbState.storageCostSelections && disbState.storageCostSelections.length) {
      if (Math.abs(amount - (disbState.storageCostTotal || 0)) > 1) {
        errBox.textContent = 'Transaction Amount (' + fmtPlainAmount(amount) + ') no longer matches the Storage Cost total selected (' +
          fmtPlainAmount(disbState.storageCostTotal || 0) + '). Reopen the Storage Cost picker or adjust the amount.';
        errBox.style.display = 'block';
        return;
      }
    }

    var payload = new FormData();
    payload.append('activity_id', disbState.activity_id);
    payload.append('cashflow_type', disbState.cashflow);
    payload.append('category_id', disbState.category_id);
    payload.append('transaction_purpose', disbState.purpose);
    if (disbState.storageCostSelections && disbState.storageCostSelections.length) {
      payload.append('storage_cost_payments', JSON.stringify(disbState.storageCostSelections.map(function (s) {
        return { logistic_id: s.logistic_id, batch_type: s.batch_type, batch_ref_id: s.batch_ref_id, period_index: s.period_index, amount: s.amount };
      })));
    }
    payload.append('transaction_date', document.getElementById('capDate').value);
    payload.append('source_bank', document.getElementById('capSourceBank').value);
    payload.append('destination_bank', document.getElementById('capDestBank').value);
    payload.append('source_account_number', document.getElementById('capSourceAccountNumber').value);
    payload.append('source_account_name', document.getElementById('capSourceAccountName').value);
    payload.append('destination_account_number', document.getElementById('capDestAccountNumber').value);
    payload.append('destination_account_name', document.getElementById('capDestAccountName').value);
    payload.append('notes', document.getElementById('capNotes').value);
    payload.append('currency', normalizeCurrency(capCurrency.value) || 'IDR');
    // `amount` is NET (gross minus bank fee) — the fee itself is sent
    // separately and stored in its own table (disbursement_bank_fees), same
    // pattern as refund_bank_fees; see PROJECT_NOTES.md (bank fee feature).
    payload.append('amount', String(amount));
    payload.append('bank_fee', String(bankFee));
    var rate = parseNumberInput(capExchangeRate.value);
    payload.append('exchange_rate', isNaN(rate) ? '' : String(rate));
    payload.append('final_amount_idr', String(finalAmount));
    payload.append('document', capUploadedFile);
    capAdditionalFiles.forEach(function (f) {
      payload.append('additional_documents[]', f);
    });

    var saveBtn = document.getElementById('btnCapSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving…';

    fetch('ajax/create_disbursement.php', { method: 'POST', body: payload })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Transaction';
        if (!res.ok) {
          errBox.textContent = res.message || 'Failed to save the transaction.';
          errBox.style.display = 'block';
          return;
        }
        alert('Disbursement saved.');
        showOnlyView(viewEmpty);
        show(entryOverlay);
      })
      .catch(function () {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Transaction';
        errBox.textContent = 'Connection error while saving.';
        errBox.style.display = 'block';
      });
  });

  // ==========================================================
  // Invoice Payment — Document capture. Same engine as Disbursement above
  // (upload, fullscreen viewer, semi-automatic block-to-OCR via Tesseract.js,
  // manual entry, save) — only the field set and the save endpoint differ.
  // Opened from the "+ Add Payment" button on an invoice in Sales
  // Transaction > Customers (see buildStInvoiceItem below).
  // ==========================================================
  var payCapFileInput     = document.getElementById('payCapFileInput');
  var btnPayCapOpenViewer = document.getElementById('btnPayCapOpenViewer');
  var payCapDate   = document.getElementById('payCapDate');
  var payCapAmount = document.getElementById('payCapAmount');
  var payCapSourceBank            = document.getElementById('payCapSourceBank');
  var payCapSourceAccountName     = document.getElementById('payCapSourceAccountName');
  var payCapDestBank              = document.getElementById('payCapDestBank');
  var payCapDestAccountNumber     = document.getElementById('payCapDestAccountNumber');
  var payCapDestAccountName       = document.getElementById('payCapDestAccountName');
  var payCapNotes  = document.getElementById('payCapNotes');
  // Auto-fill state for Notes — see recalcPayCapNotes(). Reset per invoice.
  var payCapNotesEdited = false;     // true once the user types in Notes themselves
  var payCapSettingNotes = false;    // guards the listener above while WE set .value
  var payCapOutstandingAmount = 0;   // outstanding balance when the form was opened
  var payCapInvoiceNumber = '';
  var payCapExistingPayments = [];   // inv.payments at the moment the form was opened
  var payCapInvoiceLabel  = document.getElementById('payCapInvoiceLabel');
  var payCapOutstandingEl = document.getElementById('payCapOutstanding');
  var payCapError  = document.getElementById('payCapError');

  var payCapInvoiceId = null; // invoice this payment will be attached to
  var payCapCustomerId = null; // which customer card to refresh after a successful save

  // Destination bank/account datalist, sourced from Company Bank Accounts
  // (ajax/list_bank_accounts.php -> json_file/bank_accounts.json). Fetched
  // once, lazily, the first time the payment form opens.
  // NOTE: bank_accounts.json's exact field names weren't confirmed (only the
  // endpoint's PHP was available, not a sample record), so this reads several
  // likely key spellings per field and falls back to '' — please test and
  // report if the datalist stays empty / shows the wrong text so the real
  // key names can be fixed here.
  var destBankAccounts = [];
  function pickField(acc, keys) {
    for (var i = 0; i < keys.length; i++) {
      if (acc[keys[i]] !== undefined && acc[keys[i]] !== null && acc[keys[i]] !== '') return String(acc[keys[i]]);
    }
    return '';
  }
  // Reloaded every time the payment form opens, and after a new account is
  // registered from the OCR lookup, so the datalists never go stale.
  function loadDestBankAccounts() {
    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success || !Array.isArray(res.accounts)) return;
        destBankAccounts = res.accounts.map(function (a) {
          return {
            bank: pickField(a, ['bank_name', 'bank', 'bankName']),
            account_number: pickField(a, ['account_number', 'number', 'accountNumber']),
            account_name: pickField(a, ['account_name', 'holder_name', 'name', 'accountName'])
          };
        }).filter(function (a) { return a.bank || a.account_number; });

        var bankList = document.getElementById('payCapDestBankList');
        var numList = document.getElementById('payCapDestAccountNumberList');
        bankList.innerHTML = '';
        numList.innerHTML = '';
        var seenBanks = {};
        destBankAccounts.forEach(function (a) {
          if (a.bank && !seenBanks[a.bank]) {
            seenBanks[a.bank] = true;
            var opt = document.createElement('option');
            opt.value = a.bank;
            bankList.appendChild(opt);
          }
          if (a.account_number) {
            var opt2 = document.createElement('option');
            opt2.value = a.account_number;
            if (a.bank || a.account_name) {
              opt2.label = [a.bank, a.account_name].filter(Boolean).join(' - ');
            }
            numList.appendChild(opt2);
          }
        });
      })
      .catch(function () { /* best-effort only — form stays plain editable text */ });
  }
  // Selecting an account number from the datalist also fills bank + name,
  // since a datalist pick fires a normal 'input' event with the exact value.
  payCapDestAccountNumber.addEventListener('input', function () {
    for (var i = 0; i < destBankAccounts.length; i++) {
      if (destBankAccounts[i].account_number === payCapDestAccountNumber.value) {
        payCapDestBank.value = destBankAccounts[i].bank;
        payCapDestAccountName.value = destBankAccounts[i].account_name;
        break;
      }
    }
  });

  function resetPayCaptureForm() {
    activeCapGroup = 'payment';
    payCapFileInput.value = '';
    capUploadedFile = null;
    capDoc = null;
    capNumPages = 1;
    capCurrentPage = 1;
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    tapCount = 0;
    if (tapTimer) clearTimeout(tapTimer);
    capViewerWrap.style.display = 'none';
    capBlockHint.style.display = 'none';
    capZoom = 1;
    btnPayCapOpenViewer.style.display = 'none';
    hide(capFieldPickerOverlay);
    capCtx.clearRect(0, 0, capCanvas.width, capCanvas.height);
    payCapDate.value = '';
    payCapAmount.value = '';
    payCapSourceBank.value = '';
    payCapSourceAccountName.value = '';
    payCapDestBank.value = '';
    payCapDestAccountNumber.value = '';
    payCapDestAccountName.value = '';
    payCapNotes.value = '';
    payCapNotesEdited = false;
    payCapOutstandingAmount = 0;
    payCapInvoiceNumber = '';
    payCapExistingPayments = [];
    payCapCustomerId = null;
    capFields.forEach(function (f) { updateScanButtonVisibility(f.id); });
    payCapError.style.display = 'none';
  }

  // One listener drives the Notes auto-fill: "PAYMENT FOR INVOICE [no]" when
  // this single payment fully settles the outstanding balance, otherwise
  // "FIRST/SECOND/... PAYMENT FOR INVOICE [no]" by position among this
  // invoice's payments (existing ones from inv.payments + this new one).
  // Stops touching Notes the moment the user edits it themselves.
  var ORDINAL_WORDS = ['First', 'Second', 'Third', 'Fourth', 'Fifth', 'Sixth', 'Seventh', 'Eighth', 'Ninth', 'Tenth'];
  function ordinalWord(n) {
    if (n >= 1 && n <= ORDINAL_WORDS.length) return ORDINAL_WORDS[n - 1];
    var suffix = 'th';
    if (n % 100 < 11 || n % 100 > 13) {
      if (n % 10 === 1) suffix = 'st';
      else if (n % 10 === 2) suffix = 'nd';
      else if (n % 10 === 3) suffix = 'rd';
    }
    return n + suffix;
  }
  function setPayCapNotesValue(text) {
    payCapSettingNotes = true;
    payCapNotes.value = text;
    payCapSettingNotes = false;
  }
  function recalcPayCapNotes() {
    if (payCapNotesEdited || !payCapInvoiceId) return;
    var amount = parseNumberInput(payCapAmount.value);
    if (isNaN(amount) || amount <= 0) return;
    var existingCount = payCapExistingPayments.length;
    var isFinal = amount >= (payCapOutstandingAmount - 0.01);
    var text = (existingCount === 0 && isFinal)
      ? ('Payment for invoice ' + payCapInvoiceNumber)
      : (ordinalWord(existingCount + 1) + ' payment for invoice ' + payCapInvoiceNumber);
    setPayCapNotesValue(text);
  }
  payCapNotes.addEventListener('input', function () {
    if (!payCapSettingNotes) payCapNotesEdited = true;
  });
  payCapAmount.addEventListener('input', recalcPayCapNotes);

  // inv = one invoice object from list_customer_orders.php (id, invoice_number,
  // total_amount, paid_amount). Called from the "+ Add Payment" button.
  function openPayCaptureView(inv, customer) {
    resetPayCaptureForm();
    loadDestBankAccounts();
    payCapCustomerId = customer ? customer.id : null;
    payCapInvoiceId = inv.id;
    payCapInvoiceLabel.textContent = inv.invoice_number;
    var outstanding = round2(parseFloat(inv.total_amount) - parseFloat(inv.paid_amount));
    payCapOutstandingEl.textContent = 'Total ' + formatIDR(inv.total_amount)
      + ' \u00b7 Paid ' + formatIDR(inv.paid_amount)
      + ' \u00b7 Outstanding ' + formatIDR(outstanding);
    payCapOutstandingAmount = outstanding;
    payCapInvoiceNumber = inv.invoice_number;
    payCapExistingPayments = inv.payments || [];
    payCapDate.value = todayISO();
    showOnlyView(viewInvoicePaymentCapture);
  }

  function backFromPayCapture() {
    resetPayCaptureForm();
    showOnlyView(viewSales);
    setActiveStTab('customers');
  }
  document.getElementById('btnPayCapBack').addEventListener('click', backFromPayCapture);

  payCapFileInput.addEventListener('change', function () {
    loadCapturedFile(payCapFileInput.files[0], btnPayCapOpenViewer, 'payCapError');
  });
  btnPayCapOpenViewer.addEventListener('click', function () { if (capUploadedFile) openCapViewer(); });

  document.getElementById('btnPayCapSave').addEventListener('click', function () {
    payCapError.style.display = 'none';

    if (!payCapInvoiceId) {
      payCapError.textContent = 'No invoice selected.';
      payCapError.style.display = 'block';
      return;
    }
    if (!capUploadedFile) {
      payCapError.textContent = 'Upload the proof of payment first.';
      payCapError.style.display = 'block';
      return;
    }
    if (!payCapDate.value) {
      payCapError.textContent = 'Payment Date is required.';
      payCapError.style.display = 'block';
      return;
    }
    var amount = parseNumberInput(payCapAmount.value);
    if (isNaN(amount) || amount <= 0) {
      payCapError.textContent = 'Amount is not valid.';
      payCapError.style.display = 'block';
      return;
    }

    var payload = new FormData();
    payload.append('invoice_id', payCapInvoiceId);
    payload.append('payment_date', payCapDate.value);
    payload.append('amount', String(amount));
    payload.append('source_bank', payCapSourceBank.value);
    payload.append('source_account_name', payCapSourceAccountName.value);
    payload.append('destination_bank', payCapDestBank.value);
    payload.append('destination_account_number', payCapDestAccountNumber.value);
    payload.append('destination_account_name', payCapDestAccountName.value);
    payload.append('notes', payCapNotes.value);
    payload.append('proof', capUploadedFile);

    var saveBtn = document.getElementById('btnPayCapSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving…';

    fetch('ajax/create_invoice_payment.php', { method: 'POST', body: payload })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Payment';
        if (!res.ok) {
          payCapError.textContent = res.message || 'Failed to save the payment.';
          payCapError.style.display = 'block';
          return;
        }
        alert('Payment saved.');
        var savedCustomerId = payCapCustomerId;
        backFromPayCapture();
        if (savedCustomerId) refreshStCustomerCard(savedCustomerId);
      })
      .catch(function () {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Payment';
        payCapError.textContent = 'Connection error while saving.';
        payCapError.style.display = 'block';
      });
  });

  // ==========================================================
  // Refund — Transfer capture (OCR), shares the same upload/viewer/Tesseract
  // engine as Disbursement/Invoice Payment above. Matches the SOURCE account
  // number against Company Bank Accounts (money leaving the business — same
  // direction as Disbursement, see ACCT_LOOKUP.refund). Posts to the SAME
  // ajax/create_refund.php as the Cash form (openRefundView above), with
  // method fixed to "TRANSFER". Opened via openRefCaptureView(), called from
  // btnRefundChoiceTransfer above.
  // ==========================================================
  var refCapFileInput     = document.getElementById('refCapFileInput');
  var btnRefCapOpenViewer = document.getElementById('btnRefCapOpenViewer');
  var refCapDate   = document.getElementById('refCapDate');
  var refCapAmount = document.getElementById('refCapAmount');
  var refCapFeeButtons     = Array.prototype.slice.call(document.querySelectorAll('.btn-ref-fee-opt'));
  var refCapBankFeeCustom  = document.getElementById('refCapBankFeeCustom');
  var refCapAmountPreview  = document.getElementById('refCapAmountPreview');
  var refCapFeeSelected    = '0'; // '0' | '2500' | '6500' | 'custom'
  var refCapSourceBank          = document.getElementById('refCapSourceBank');
  var refCapSourceAccountNumber = document.getElementById('refCapSourceAccountNumber');
  var refCapSourceAccountName   = document.getElementById('refCapSourceAccountName');
  var refCapNotes  = document.getElementById('refCapNotes');
  var refCapCustomerLabel = document.getElementById('refCapCustomerLabel');
  var refCapAvailableEl   = document.getElementById('refCapAvailable');
  var refCapError  = document.getElementById('refCapError');
  var refCapCustomerId = null; // which customer card to refresh after a successful save

  // Source bank/account datalist, same Company Bank Accounts source as
  // loadRefundSourceAccounts() above, but kept as a separate plain-object
  // list (not <option> elements) because this feeds <datalist>s instead of
  // a <select>. Reloaded every time the form opens, and after a new account
  // is registered from the OCR lookup, so the datalists never go stale.
  var refSourceBankAccounts = [];
  function loadRefCapSourceAccounts() {
    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success || !Array.isArray(res.accounts)) return;
        refSourceBankAccounts = res.accounts.map(function (a) {
          return {
            bank: pickField(a, ['bank_name', 'bank', 'bankName']),
            account_number: pickField(a, ['account_number', 'number', 'accountNumber']),
            account_name: pickField(a, ['account_name', 'holder_name', 'name', 'accountName'])
          };
        }).filter(function (a) { return a.bank || a.account_number; });

        var bankList = document.getElementById('refCapSourceBankList');
        var numList = document.getElementById('refCapSourceAccountNumberList');
        bankList.innerHTML = '';
        numList.innerHTML = '';
        var seenBanks = {};
        refSourceBankAccounts.forEach(function (a) {
          if (a.bank && !seenBanks[a.bank]) {
            seenBanks[a.bank] = true;
            var opt = document.createElement('option');
            opt.value = a.bank;
            bankList.appendChild(opt);
          }
          if (a.account_number) {
            var opt2 = document.createElement('option');
            opt2.value = a.account_number;
            if (a.bank || a.account_name) {
              opt2.label = [a.bank, a.account_name].filter(Boolean).join(' - ');
            }
            numList.appendChild(opt2);
          }
        });
      })
      .catch(function () { /* best-effort only — form stays plain editable text */ });
  }
  // Selecting an account number from the datalist also fills bank + name,
  // since a datalist pick fires a normal 'input' event with the exact value.
  refCapSourceAccountNumber.addEventListener('input', function () {
    for (var i = 0; i < refSourceBankAccounts.length; i++) {
      if (refSourceBankAccounts[i].account_number === refCapSourceAccountNumber.value) {
        refCapSourceBank.value = refSourceBankAccounts[i].bank;
        refCapSourceAccountName.value = refSourceBankAccounts[i].account_name;
        break;
      }
    }
  });

  // Bank Fee — see the HTML comments above viewRefundCapture's Amount and
  // Bank Fee form-groups. refCapAmount holds the slip's GROSS total (what
  // left the company account, possibly OCR-scanned); the NET amount (gross
  // minus the picked fee) is what actually gets sent to create_refund.php
  // as `amount` (same field the server validates against credit_balance,
  // unchanged from before this feature), so a bank fee never reduces the
  // customer's refund. refCapAmountPreview is a plain read-only text line
  // (not an input — can't be typed into), not a separate editable field.
  function getRefCapBankFee() {
    if (refCapFeeSelected === 'custom') {
      var v = parseNumberInput(refCapBankFeeCustom.value);
      return isNaN(v) || v < 0 ? 0 : v;
    }
    var n = parseFloat(refCapFeeSelected);
    return isNaN(n) ? 0 : n;
  }
  // Comma-grouped number, no "IDR" prefix (unlike formatIDR) — matches the
  // plain style of the Amount input itself, e.g. "10,002,500 (10,000,000)".
  function fmtPlainAmount(n) {
    var hasCents = Math.round(n * 100) % 100 !== 0;
    return n.toLocaleString('en-US', { minimumFractionDigits: hasCents ? 2 : 0, maximumFractionDigits: 2 });
  }
  function recalcRefCapNet() {
    var gross = parseNumberInput(refCapAmount.value);
    if (isNaN(gross)) { refCapAmountPreview.textContent = ''; return; }
    var fee = getRefCapBankFee();
    if (fee > 0.0001) {
      refCapAmountPreview.textContent = fmtPlainAmount(gross) + ' (' + fmtPlainAmount(gross - fee) + ')';
    } else {
      refCapAmountPreview.textContent = fmtPlainAmount(gross);
    }
  }
  function setRefCapFeeSelected(fee) {
    refCapFeeSelected = fee;
    refCapFeeButtons.forEach(function (btn) {
      var isActive = btn.getAttribute('data-fee') === fee;
      btn.classList.toggle('btn-primary', isActive);
      btn.classList.toggle('btn-secondary', !isActive);
    });
    refCapBankFeeCustom.style.display = (fee === 'custom') ? 'block' : 'none';
    recalcRefCapNet();
  }
  refCapFeeButtons.forEach(function (btn) {
    btn.addEventListener('click', function () { setRefCapFeeSelected(btn.getAttribute('data-fee')); });
  });
  refCapBankFeeCustom.addEventListener('input', recalcRefCapNet);
  refCapAmount.addEventListener('input', recalcRefCapNet);

  function resetRefCaptureForm() {
    activeCapGroup = 'refund';
    refCapFileInput.value = '';
    capUploadedFile = null;
    capDoc = null;
    capNumPages = 1;
    capCurrentPage = 1;
    armedScanField = null;
    scanTriggerSource = null;
    blockModeArmed = false;
    capCanvas.style.cursor = '';
    tapCount = 0;
    if (tapTimer) clearTimeout(tapTimer);
    capViewerWrap.style.display = 'none';
    capBlockHint.style.display = 'none';
    capZoom = 1;
    btnRefCapOpenViewer.style.display = 'none';
    hide(capFieldPickerOverlay);
    capCtx.clearRect(0, 0, capCanvas.width, capCanvas.height);
    refCapDate.value = '';
    refCapAmount.value = '';
    refCapBankFeeCustom.value = '';
    setRefCapFeeSelected('0');
    refCapAmountPreview.textContent = '';
    refCapSourceBank.value = '';
    refCapSourceAccountNumber.value = '';
    refCapSourceAccountName.value = '';
    refCapNotes.value = '';
    refCapCustomerId = null;
    capFields.forEach(function (f) { updateScanButtonVisibility(f.id); });
    refCapError.style.display = 'none';
  }

  // customer = the same customer object openRefundMethodChoice() received
  // (id, customer_name, credit_balance). Called from btnRefundChoiceTransfer.
  function openRefCaptureView(customer) {
    resetRefCaptureForm();
    loadRefCapSourceAccounts();
    refCapCustomerId = customer.id;
    refCapCustomerLabel.textContent = customer.customer_name;
    refCapAvailableEl.textContent = 'Available credit: ' + formatIDR(customer.credit_balance);
    refCapDate.value = todayISO();
    showOnlyView(viewRefundCapture);
  }

  function backFromRefCapture() {
    resetRefCaptureForm();
    showOnlyView(viewSales);
    setActiveStTab('customers');
  }
  document.getElementById('btnRefCapBack').addEventListener('click', backFromRefCapture);

  refCapFileInput.addEventListener('change', function () {
    loadCapturedFile(refCapFileInput.files[0], btnRefCapOpenViewer, 'refCapError');
  });
  btnRefCapOpenViewer.addEventListener('click', function () { if (capUploadedFile) openCapViewer(); });

  document.getElementById('btnRefCapSave').addEventListener('click', function () {
    refCapError.style.display = 'none';

    if (!refCapCustomerId) {
      refCapError.textContent = 'No customer selected.';
      refCapError.style.display = 'block';
      return;
    }
    if (!capUploadedFile) {
      refCapError.textContent = 'Upload the proof of transfer first.';
      refCapError.style.display = 'block';
      return;
    }
    if (!refCapDate.value) {
      refCapError.textContent = 'Refund Date is required.';
      refCapError.style.display = 'block';
      return;
    }
    var grossAmount = parseNumberInput(refCapAmount.value);
    if (isNaN(grossAmount) || grossAmount <= 0) {
      refCapError.textContent = 'Amount is not valid.';
      refCapError.style.display = 'block';
      return;
    }
    var bankFee = getRefCapBankFee();
    var netAmount = grossAmount - bankFee;
    if (netAmount <= 0) {
      refCapError.textContent = 'Bank Fee cannot be greater than or equal to the Amount.';
      refCapError.style.display = 'block';
      return;
    }

    var payload = new FormData();
    payload.append('customer_id', refCapCustomerId);
    payload.append('refund_date', refCapDate.value);
    payload.append('amount', String(netAmount));
    payload.append('bank_fee', String(bankFee));
    payload.append('method', 'TRANSFER');
    payload.append('source_bank', refCapSourceBank.value);
    payload.append('source_account_number', refCapSourceAccountNumber.value);
    payload.append('source_account_name', refCapSourceAccountName.value);
    payload.append('notes', refCapNotes.value);
    payload.append('proof', capUploadedFile);

    var saveBtn = document.getElementById('btnRefCapSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving…';

    fetch('ajax/create_refund.php', { method: 'POST', body: payload })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Refund';
        if (!res.ok) {
          refCapError.textContent = res.message || 'Failed to save the refund.';
          refCapError.style.display = 'block';
          return;
        }
        var savedCustomerId = refCapCustomerId;
        backFromRefCapture();
        if (savedCustomerId) refreshStCustomerCard(savedCustomerId);
      })
      .catch(function () {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Refund';
        refCapError.textContent = 'Connection error while saving.';
        refCapError.style.display = 'block';
      });
  });

  // ==========================================================
  // Refund — cash given back from a customer's credit_balance. Plain small
  // form, proof optional (unlike Add Payment, no OCR/viewer engine here).
  // ==========================================================
  var refundCustomerLabel = document.getElementById('refundCustomerLabel');
  var refundAvailable = document.getElementById('refundAvailable');
  var refundDateEl = document.getElementById('refundDate');
  var refundAmountEl = document.getElementById('refundAmount');
  var refundMethodEl = document.getElementById('refundMethod');
  var refundNotesEl = document.getElementById('refundNotes');
  var refundProofFile = document.getElementById('refundProofFile');
  var refundSourceAccount = document.getElementById('refundSourceAccount');
  var refundError = document.getElementById('refundError');
  var refundCustomerId = null;
  var refundAccountsLoaded = false;

  // Lazy-loaded once per page load — reuses the same bank_accounts.json the
  // Settings > Company Bank Accounts card manages. Kept simple: no currency
  // grouping here, refunds are always settled in IDR terms like the slip.
  // Default pick for the Cash path (see openRefundView): the "UNSUPPORTED
  // TRANSACTION" / 0000 0000 0000 placeholder account the user already keeps
  // in Company Bank Accounts, for refunds with no clear real account behind
  // them (plain cash, or a management write-off). Matches by account number
  // (digits only) OR by name, whichever is present, so it still finds the
  // row if one of the two fields was left blank when it was registered.
  function selectRefundDefaultAccount() {
    var opts = refundSourceAccount.options;
    for (var i = 0; i < opts.length; i++) {
      var accNum = String(opts[i].dataset.accountNumber || '').replace(/\D/g, '');
      var accName = String(opts[i].dataset.accountName || '').trim().toUpperCase();
      if (accNum === '000000000000' || accName === 'UNSUPPORTED TRANSACTION') {
        refundSourceAccount.value = opts[i].value;
        return;
      }
    }
  }

  function loadRefundSourceAccounts() {
    if (refundAccountsLoaded) { selectRefundDefaultAccount(); return; }
    refundAccountsLoaded = true;
    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.success || !Array.isArray(res.accounts)) return;
        res.accounts.forEach(function (acc) {
          var opt = document.createElement('option');
          opt.value = acc.id;
          opt.textContent = acc.bank_name + ' · ' + acc.account_number + ' · ' + acc.account_name + ' (' + acc.currency + ')';
          opt.dataset.bank = acc.bank_name;
          opt.dataset.accountNumber = acc.account_number;
          opt.dataset.accountName = acc.account_name;
          refundSourceAccount.appendChild(opt);
        });
        selectRefundDefaultAccount();
      })
      .catch(function () { /* dropdown just stays at "No account" */ });
  }

  // method/source account default to CASH / the "UNSUPPORTED TRANSACTION"
  // account (0000 0000 0000, already registered under Company Bank Accounts
  // — see selectRefundDefaultAccount above) — this is the Cash path (see
  // refundMethodChoiceOverlay / openRefundMethodChoice below), both stay
  // editable in case the real company account turns out to matter after all.
  function openRefundView(customer) {
    refundCustomerId = customer.id;
    refundCustomerLabel.textContent = customer.customer_name;
    refundAvailable.textContent = 'Available credit: ' + formatIDR(customer.credit_balance);
    refundDateEl.value = todayISO();
    refundAmountEl.value = '';
    refundMethodEl.value = 'CASH';
    refundNotesEl.value = '';
    refundProofFile.value = '';
    refundSourceAccount.value = '';
    loadRefundSourceAccounts(); // also re-selects the default account, see above
    refundError.style.display = 'none';
    show(refundOverlay);
  }
  document.getElementById('btnRefundCancel').addEventListener('click', function () { hide(refundOverlay); });

  document.getElementById('btnRefundSave').addEventListener('click', function () {
    refundError.style.display = 'none';
    var amount = parseNumberInput(refundAmountEl.value);
    if (!refundDateEl.value) {
      refundError.textContent = 'Refund Date is required.';
      refundError.style.display = 'block';
      return;
    }
    if (isNaN(amount) || amount <= 0) {
      refundError.textContent = 'Amount is not valid.';
      refundError.style.display = 'block';
      return;
    }

    var payload = new FormData();
    payload.append('customer_id', refundCustomerId);
    payload.append('refund_date', refundDateEl.value);
    payload.append('amount', String(amount));
    payload.append('method', refundMethodEl.value);
    var selectedOpt = refundSourceAccount.options[refundSourceAccount.selectedIndex];
    if (refundSourceAccount.value) {
      payload.append('source_bank', selectedOpt.dataset.bank || '');
      payload.append('source_account_number', selectedOpt.dataset.accountNumber || '');
      payload.append('source_account_name', selectedOpt.dataset.accountName || '');
    }
    payload.append('notes', refundNotesEl.value);
    if (refundProofFile.files[0]) payload.append('proof', refundProofFile.files[0]);

    var saveBtn = document.getElementById('btnRefundSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving…';

    fetch('ajax/create_refund.php', { method: 'POST', body: payload })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Refund';
        if (!res.ok) {
          refundError.textContent = res.message || 'Failed to save the refund.';
          refundError.style.display = 'block';
          return;
        }
        hide(refundOverlay);
        refreshStCustomerCard(refundCustomerId);
      })
      .catch(function () {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Save Refund';
        refundError.textContent = 'Connection error while saving.';
        refundError.style.display = 'block';
      });
  });

  // ==========================================================
  // Refund — Cash vs Transfer choice. The "Refund" button on a customer's
  // Credit Balance row opens this first; Cash goes to openRefundView() above,
  // Transfer goes to openRefCaptureView() (OCR wizard) further below.
  // ==========================================================
  var refundMethodChoiceOverlay = document.getElementById('refundMethodChoiceOverlay');
  var refundChoiceCustomerLabel = document.getElementById('refundChoiceCustomerLabel');
  var refundChoiceIntro = document.getElementById('refundChoiceIntro');
  var refundChoiceCustomer = null;

  function openRefundMethodChoice(customer) {
    refundChoiceCustomer = customer;
    refundChoiceCustomerLabel.textContent = customer.customer_name;
    refundChoiceIntro.textContent = 'Available credit: ' + formatIDR(customer.credit_balance)
      + '. How is this refund being paid out?';
    show(refundMethodChoiceOverlay);
  }
  document.getElementById('btnRefundChoiceCancel').addEventListener('click', function () {
    hide(refundMethodChoiceOverlay);
    refundChoiceCustomer = null;
  });
  document.getElementById('btnRefundChoiceCash').addEventListener('click', function () {
    hide(refundMethodChoiceOverlay);
    if (refundChoiceCustomer) openRefundView(refundChoiceCustomer);
    refundChoiceCustomer = null;
  });
  document.getElementById('btnRefundChoiceTransfer').addEventListener('click', function () {
    hide(refundMethodChoiceOverlay);
    if (refundChoiceCustomer) openRefCaptureView(refundChoiceCustomer);
    refundChoiceCustomer = null;
  });

  // ==========================================================
  // Apply Credit — move part/all of a customer's credit_balance onto one of
  // their OPEN invoices. No file (nothing new was paid in).
  // ==========================================================
  var applyCreditInvoiceLabel = document.getElementById('applyCreditInvoiceLabel');
  var applyCreditAvailable = document.getElementById('applyCreditAvailable');
  var applyCreditAmountEl = document.getElementById('applyCreditAmount');
  var applyCreditNotesEl = document.getElementById('applyCreditNotes');
  var applyCreditError = document.getElementById('applyCreditError');
  var applyCreditCustomerId = null;
  var applyCreditInvoiceId = null;

  function openApplyCreditView(inv, customer) {
    applyCreditCustomerId = customer.id;
    applyCreditInvoiceId = inv.id;
    applyCreditInvoiceLabel.textContent = inv.invoice_number;
    var outstanding = round2(parseFloat(inv.total_amount) - parseFloat(inv.paid_amount));
    applyCreditAvailable.textContent = 'Available credit: ' + formatIDR(customer.credit_balance)
      + ' \u00b7 Invoice outstanding: ' + formatIDR(outstanding);
    applyCreditAmountEl.value = '';
    applyCreditNotesEl.value = '';
    applyCreditError.style.display = 'none';
    show(applyCreditOverlay);
  }
  document.getElementById('btnApplyCreditCancel').addEventListener('click', function () { hide(applyCreditOverlay); });

  document.getElementById('btnApplyCreditSave').addEventListener('click', function () {
    applyCreditError.style.display = 'none';
    var amount = parseNumberInput(applyCreditAmountEl.value);
    if (isNaN(amount) || amount <= 0) {
      applyCreditError.textContent = 'Amount is not valid.';
      applyCreditError.style.display = 'block';
      return;
    }

    var payload = new FormData();
    payload.append('customer_id', applyCreditCustomerId);
    payload.append('invoice_id', applyCreditInvoiceId);
    payload.append('amount', String(amount));
    payload.append('notes', applyCreditNotesEl.value);

    var saveBtn = document.getElementById('btnApplyCreditSave');
    saveBtn.disabled = true;
    saveBtn.textContent = 'Applying…';

    fetch('ajax/apply_customer_credit.php', { method: 'POST', body: payload })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Apply';
        if (!res.ok) {
          applyCreditError.textContent = res.message || 'Failed to apply the credit.';
          applyCreditError.style.display = 'block';
          return;
        }
        hide(applyCreditOverlay);
        refreshStCustomerCard(applyCreditCustomerId);
      })
      .catch(function () {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Apply';
        applyCreditError.textContent = 'Connection error while saving.';
        applyCreditError.style.display = 'block';
      });
  });

  document.getElementById('btnOpenCustomerList').addEventListener('click', function () {
    pendingPasswordTarget = 'customer_list';
    hide(entryOverlay);
    document.getElementById('txnPasswordInput').value = '';
    document.getElementById('txnPasswordError').style.display = 'none';
    show(passwordOverlay);
  });

  // X on the entry fly window -> back to Dashboard. We reuse footer.php's
  // own [data-target] click handling (instead of duplicating setActive
  // logic here) so the sidebar/bottom-nav active state stays in sync.
  document.getElementById('btnCloseEntryOverlay').addEventListener('click', function () {
    hide(entryOverlay);
    var dashboardTrigger = document.querySelector('[data-target="dashboard"]');
    if (dashboardTrigger) dashboardTrigger.click();
  });

  // --- Password fly window ---
  document.getElementById('btnPasswordCancel').addEventListener('click', function () {
    hide(passwordOverlay);
    show(entryOverlay);
  });

  document.getElementById('btnPasswordConfirm').addEventListener('click', function () {
    var pwd = document.getElementById('txnPasswordInput').value;
    var errBox = document.getElementById('txnPasswordError');
    errBox.style.display = 'none';

    fetch('ajax/verify_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'password=' + encodeURIComponent(pwd)
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          hide(passwordOverlay);
          if (pendingPasswordTarget === 'customer_list') {
            resetCreateCustomerForm();
            showOnlyView(viewCustomerList);
          } else {
            resetCreateCodeForm();
            showOnlyView(viewForm);
          }
        } else {
          errBox.textContent = res.message || 'Wrong password.';
          errBox.style.display = 'block';
        }
      })
      .catch(function () {
        errBox.textContent = 'Connection error.';
        errBox.style.display = 'block';
      });
  });

  // --- Create Activity Code (in-page view) ---
  var acYear        = document.getElementById('acYear');
  var acDepartment  = document.getElementById('acDepartment');
  var acPathPreview = document.getElementById('acPathPreview');
  var acCodePreview = document.getElementById('acCodePreview');

  // Live preview of the actual next code/path, fetched from the server so
  // it always matches what create_activity_code.php would generate.
  // Debounced so typing/changing Year doesn't spam requests.
  var previewDebounceTimer = null;
  function updatePathPreview() {
    var y = acYear.value;
    var d = acDepartment.value;

    if (!/^\d{4}$/.test(y) || !d) {
      acCodePreview.value = '…';
      acPathPreview.value = '';
      return;
    }

    clearTimeout(previewDebounceTimer);
    previewDebounceTimer = setTimeout(function () {
      var params = new URLSearchParams({ year: y, departement: d });
      fetch('ajax/preview_activity_code.php?' + params.toString(), { cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.ok) {
            acCodePreview.value = res.data.activity_code;
            acPathPreview.value = res.data.relative_path;
          } else {
            acCodePreview.value = '…';
            acPathPreview.value = '';
          }
        })
        .catch(function () {
          acCodePreview.value = '…';
          acPathPreview.value = '';
        });
    }, 250);
  }
  acYear.addEventListener('input', updatePathPreview);
  acDepartment.addEventListener('change', updatePathPreview);

  var acActivityName      = document.getElementById('acActivityName');
  var acActivityNameError = document.getElementById('acActivityNameError');
  var btnCreateCodeSubmit = document.getElementById('btnCreateCodeSubmit');

  // Existing activity codes, loaded from ajax/list_activity_codes.php.
  // Reused both for the Preview tab table and for the client-side
  // duplicate-name check below (no extra request per keystroke).
  var activityListCache = [];

  function checkDuplicateName() {
    var name = acActivityName.value.trim();
    var isDuplicate = name !== '' && activityListCache.some(function (a) {
      if (editingActivityId !== null && a.id === editingActivityId) return false; // ignore self while editing
      return a.activity_name === name;
    });
    acActivityNameError.style.display = isDuplicate ? 'block' : 'none';
    btnCreateCodeSubmit.disabled = isDuplicate;
    return isDuplicate;
  }

  // null = Create Activity Code form is in "create" mode. Set to an
  // activity code's id while editing that row (see openEditActivityForm /
  // btnCreateCodeSubmit). Activity object currently pending deletion, set
  // by openDeleteActivityConfirm.
  var editingActivityId = null;
  var pendingDeleteActivity = null;

  acActivityName.addEventListener('input', function () {
    // text-transform:uppercase is visual only — force the actual value too,
    // since that's what gets sent to the server.
    var pos = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(pos, pos);
    checkDuplicateName();
  });

  // Rebuilds the <select> options in place, keeping the current selection
  // when it still exists (falls back to the first option otherwise).
  function renderDepartmentSelect(list) {
    var keep = acDepartment.value;
    acDepartment.innerHTML = '';
    list.forEach(function (d) {
      var opt = document.createElement('option');
      opt.value = d.key;
      opt.textContent = d.label;
      acDepartment.appendChild(opt);
    });
    if (list.some(function (d) { return d.key === keep; })) {
      acDepartment.value = keep;
    }
    updatePathPreview();
  }

  // --- Manage Departments (fly window opened from the Department field) ---
  var deptList        = document.getElementById('deptList');
  var deptManageError  = document.getElementById('deptManageError');
  var deptNewLabel     = document.getElementById('deptNewLabel');

  function deptRequest(action, extra) {
    var payload = Object.assign({ action: action }, extra || {});
    return fetch('ajax/manage_departments.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(payload).toString()
    }).then(function (r) { return r.json(); });
  }

  function renderDeptList(list) {
    deptList.innerHTML = '';
    list.forEach(function (d) {
      var row = document.createElement('div');
      row.className = 'card';
      row.style.cssText = 'padding:var(--space-3); display:flex; align-items:center; gap:var(--space-2);';

      var labelSpan = document.createElement('div');
      labelSpan.textContent = d.label;
      labelSpan.style.flex = '1';
      row.appendChild(labelSpan);

      var editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-secondary';
      editBtn.style.cssText = 'padding:var(--space-2) var(--space-3); font-size:var(--text-sm);';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', function () { startEditRow(row, d); });
      row.appendChild(editBtn);

      var delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'btn btn-danger';
      delBtn.style.cssText = 'padding:var(--space-2) var(--space-3); font-size:var(--text-sm);';
      delBtn.textContent = 'Delete';
      delBtn.addEventListener('click', function () { deleteDept(d); });
      row.appendChild(delBtn);

      deptList.appendChild(row);
    });
  }

  function startEditRow(row, d) {
    row.innerHTML = '';
    var input = document.createElement('input');
    input.type = 'text';
    input.className = 'input';
    input.value = d.label;
    input.maxLength = 50;
    input.style.cssText = 'flex:1; text-transform:uppercase;';
    row.appendChild(input);

    var saveBtn = document.createElement('button');
    saveBtn.type = 'button';
    saveBtn.className = 'btn btn-primary';
    saveBtn.textContent = 'Save';
    saveBtn.addEventListener('click', function () {
      var newLabel = input.value.toUpperCase().trim();
      if (!newLabel) return;
      deptManageError.style.display = 'none';
      deptRequest('edit', { key: d.key, label: newLabel }).then(function (res) {
        if (res.ok) {
          renderDeptList(res.departments);
          renderDepartmentSelect(res.departments);
        } else {
          deptManageError.textContent = res.message || 'Failed to save.';
          deptManageError.style.display = 'block';
        }
      });
    });
    row.appendChild(saveBtn);

    var cancelBtn = document.createElement('button');
    cancelBtn.type = 'button';
    cancelBtn.className = 'btn btn-secondary';
    cancelBtn.textContent = 'Cancel';
    cancelBtn.addEventListener('click', function () { loadDeptList(); });
    row.appendChild(cancelBtn);
  }

  function deleteDept(d) {
    if (!confirm('Delete department "' + d.label + '"?')) return;
    deptManageError.style.display = 'none';
    deptRequest('delete', { key: d.key }).then(function (res) {
      if (res.ok) {
        renderDeptList(res.departments);
        renderDepartmentSelect(res.departments);
      } else {
        deptManageError.textContent = res.message || 'Failed to delete.';
        deptManageError.style.display = 'block';
      }
    });
  }

  function loadDeptList() {
    deptManageError.style.display = 'none';
    deptRequest('list').then(function (res) {
      if (res.ok) renderDeptList(res.departments);
    });
  }

  document.getElementById('btnManageDepartments').addEventListener('click', function () {
    loadDeptList();
    deptNewLabel.value = '';
    show(manageDeptOverlay);
  });

  document.getElementById('btnCloseManageDept').addEventListener('click', function () {
    hide(manageDeptOverlay);
  });

  document.getElementById('btnDeptAdd').addEventListener('click', function () {
    var label = deptNewLabel.value.toUpperCase().trim();
    if (!label) return;
    deptManageError.style.display = 'none';
    deptRequest('add', { label: label }).then(function (res) {
      if (res.ok) {
        deptNewLabel.value = '';
        renderDeptList(res.departments);
        renderDepartmentSelect(res.departments);
      } else {
        deptManageError.textContent = res.message || 'Failed to add.';
        deptManageError.style.display = 'block';
      }
    });
  });

  // --- Preview tab: list of existing activity codes, as an accordion ---
  // (collapsed by default, header = Activity Name only, one item open at a
  // time). Replaced the old table-that-collapses-into-cards-on-mobile
  // approach entirely — this is now the only rendering, at every width.
  var acPreviewList  = document.getElementById('acPreviewList');
  var acPreviewEmpty = document.getElementById('acPreviewEmpty');

  // An item's OWN body — must be a direct child, not just the first
  // descendant, now that accordions are nested (customer row > price group
  // > price entry). A plain querySelector('.accordion-body') would still
  // find the right one today, but only by accident of DOM order.
  function ownAccordionBody(item) {
    return item.querySelector(':scope > .accordion-body');
  }

  function measureAccordionItem(item) {
    var body = ownAccordionBody(item);
    if (body) body.style.maxHeight = body.scrollHeight + 'px';
  }

  // Every open ancestor gets re-measured whenever a nested item opens,
  // closes or has content injected into it. Without this the parent keeps
  // the max-height it had when IT was opened, so anything the child adds
  // below that line is clipped — which is what made expanded price cards
  // look cut off. The measurement is repeated a few times because
  // max-height is animated (.2s): an immediate read returns a mid-transition
  // height, so the last pass is the one that lands on the final value.
  function refreshAncestorHeights(item) {
    function pass() {
      var node = item.parentElement;
      while (node) {
        var anc = node.closest('.accordion-item');
        if (!anc) break;
        if (anc.classList.contains('open')) measureAccordionItem(anc);
        node = anc.parentElement;
      }
    }
    pass();
    [60, 160, 260].forEach(function (ms) { setTimeout(pass, ms); });
  }

  function openAccordionItem(item) {
    item.classList.add('open');
    measureAccordionItem(item);
    refreshAncestorHeights(item);
  }

  function closeAccordionItem(item) {
    item.classList.remove('open');
    var body = ownAccordionBody(item);
    if (body) body.style.maxHeight = '0px';
    refreshAncestorHeights(item);
  }

  // Re-measure an already-open item's max-height. Needed after content is
  // added into it asynchronously (e.g. the Itemized Pricing list loading
  // after the customer row was already opened) — openAccordionItem() only
  // measures scrollHeight once, at the moment it's called.
  function refreshOpenHeight(item) {
    if (!item.classList.contains('open')) return;
    measureAccordionItem(item);
    refreshAncestorHeights(item);
  }

  function toggleAccordionItem(item) {
    var isOpen = item.classList.contains('open');
    // Opening one always collapses whatever else is open, but only within
    // the SAME list as the clicked item (Activity Code Preview and Customer
    // List each have their own .accordion-list) — otherwise closing was
    // hardcoded to acPreviewList, so items inside clPreviewList could never
    // be closed at all.
    var ownList = item.closest('.accordion-list');
    if (ownList) {
      ownList.querySelectorAll('.accordion-item.open').forEach(closeAccordionItem);
    }
    if (!isOpen) openAccordionItem(item);
  }

  function renderActivityList(list) {
    acPreviewList.innerHTML = '';
    acPreviewEmpty.style.display = list.length ? 'none' : 'block';

    list.forEach(function (a) {
      var item = document.createElement('div');
      item.className = 'accordion-item';

      var header = document.createElement('div');
      header.className = 'accordion-header';

      var title = document.createElement('span');
      title.className = 'accordion-title';
      title.textContent = a.activity_name; // the only thing visible while collapsed

      var chevron = document.createElement('i');
      chevron.className = 'ti ti-chevron-down accordion-chevron';

      header.appendChild(title);
      header.appendChild(chevron);
      header.addEventListener('click', function () { toggleAccordionItem(item); });

      var body = document.createElement('div');
      body.className = 'accordion-body';

      var bodyInner = document.createElement('div');
      bodyInner.className = 'accordion-body-inner';

      [
        ['Activity Code', a.activity_code],
        ['Department', a.department],
        ['Cashflow', a.cashflow],
        ['Relative Path', a.relative_path]
      ].forEach(function (pair) {
        var row = document.createElement('div');
        row.className = 'accordion-row';

        var label = document.createElement('div');
        label.className = 'accordion-row-label';
        label.textContent = pair[0];

        var value = document.createElement('div');
        value.className = 'accordion-row-value';
        value.textContent = pair[1];

        row.appendChild(label);
        row.appendChild(value);
        bodyInner.appendChild(row);
      });

      // Edit / Delete actions — clicks here must not bubble to the header
      // (which toggles open/close), so each handler stops propagation.
      var actions = document.createElement('div');
      actions.className = 'accordion-row';
      actions.style.justifyContent = 'flex-end';
      actions.style.gap = 'var(--space-2)';
      actions.style.marginTop = 'var(--space-2)';

      var editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-secondary';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openEditActivityForm(a);
      });

      var deleteBtn = document.createElement('button');
      deleteBtn.type = 'button';
      deleteBtn.className = 'btn btn-danger';
      deleteBtn.textContent = 'Delete';
      deleteBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openDeleteActivityConfirm(a);
      });

      actions.appendChild(editBtn);
      actions.appendChild(deleteBtn);
      bodyInner.appendChild(actions);

      body.appendChild(bodyInner);
      item.appendChild(header);
      item.appendChild(body);
      acPreviewList.appendChild(item);
    });
  }

  function loadActivityList() {
    return fetch('ajax/list_activity_codes.php', { cache: 'no-store' })
      .then(function (r) {
        if (!r.ok) {
          // e.g. 401 (session invalid) -> r.json() below would still parse
          // fine since list_activity_codes.php always emits JSON, but log
          // the HTTP status too so this is easy to diagnose from DevTools.
          console.warn('list_activity_codes.php responded with status', r.status);
        }
        return r.json();
      })
      .then(function (res) {
        if (res.ok) {
          activityListCache = res.data;
          acPreviewEmpty.querySelector('.empty-title').textContent = 'No activity codes yet';
          acPreviewEmpty.querySelector('.empty-sub').textContent = 'Switch to the Create Activity Code tab to add one.';
          renderActivityList(activityListCache);
        } else {
          activityListCache = [];
          renderActivityList([]);
          acPreviewEmpty.querySelector('.empty-title').textContent = 'Failed to load';
          acPreviewEmpty.querySelector('.empty-sub').textContent = res.message || 'Could not load activity codes.';
        }
      })
      .catch(function (err) {
        console.error('loadActivityList failed:', err);
        activityListCache = [];
        renderActivityList([]);
        acPreviewEmpty.querySelector('.empty-title').textContent = 'Failed to load';
        acPreviewEmpty.querySelector('.empty-sub').textContent = 'Connection error.';
      });
  }

  // --- Tabs: Preview <-> Create Activity Code ---
  var acTabs         = document.querySelectorAll('#acTabGroup .tab');
  var acTabPanelMap   = {
    preview: document.getElementById('acTabPanelPreview'),
    create:  document.getElementById('acTabPanelCreate')
  };

  function setActiveAcTab(name) {
    acTabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-ac-tab') === name);
    });
    Object.keys(acTabPanelMap).forEach(function (key) {
      acTabPanelMap[key].style.display = (key === name) ? 'block' : 'none';
    });
  }

  acTabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var name = t.getAttribute('data-ac-tab');
      setActiveAcTab(name);
      if (name === 'preview') {
        // Refresh on every visit to Preview, not just the first time the
        // form is opened, so newly created / edited codes always show up.
        loadActivityList();
      } else if (name === 'create' && editingActivityId === null) {
        // Clicked the tab directly (not via an Edit button, which sets
        // editingActivityId itself before switching tabs) -> make sure the
        // form is in blank "new code" state, not leftover edit data.
        acFormModeLabel.style.display = 'none';
        btnCreateCodeSubmit.textContent = 'Save';
      }
    });
  });

  var acFormModeLabel = document.getElementById('acFormModeLabel');

  function resetCreateCodeForm() {
    editingActivityId = null;
    acFormModeLabel.style.display = 'none';
    btnCreateCodeSubmit.textContent = 'Save';
    acYear.value = '<?= htmlspecialchars($currentYear) ?>';
    document.getElementById('acActivityName').value = '';
    document.getElementById('acCashflow').value = 'inflow';
    document.getElementById('txnCreateCodeError').style.display = 'none';
    acActivityNameError.style.display = 'none';
    btnCreateCodeSubmit.disabled = false;
    setActiveAcTab('preview'); // land on Preview first, per spec
    loadActivityList();
    updatePathPreview();
  }

  // Switches the Create Activity Code tab into "editing" mode, pre-filled
  // with an existing activity code's data. Save (btnCreateCodeSubmit) then
  // routes to update_activity_code.php instead of create_activity_code.php
  // while this is set.
  function openEditActivityForm(a) {
    editingActivityId = a.id;
    acFormModeLabel.textContent = 'Editing ' + a.activity_name;
    acFormModeLabel.style.display = 'block';
    btnCreateCodeSubmit.textContent = 'Update';
    document.getElementById('txnCreateCodeError').style.display = 'none';
    acActivityNameError.style.display = 'none';
    btnCreateCodeSubmit.disabled = false;

    acYear.value = a.year;
    acDepartment.value = a.department_key;
    document.getElementById('acActivityName').value = a.activity_name;
    document.getElementById('acCashflow').value = a.cashflow;
    // Editing keeps the SAME code number — show the real (non-regenerated)
    // code/path here instead of calling updatePathPreview(), which would
    // hit preview_activity_code.php and compute the NEXT free number.
    acCodePreview.value = a.activity_code;
    acPathPreview.value = a.relative_path;

    setActiveAcTab('create');
  }

  document.getElementById('btnBackToEntryFromForm').addEventListener('click', function () {
    showOnlyView(viewEmpty);
    show(entryOverlay);
  });

  document.getElementById('btnCreateCodeSubmit').addEventListener('click', function () {
    var errBox = document.getElementById('txnCreateCodeError');
    errBox.style.display = 'none';

    if (checkDuplicateName()) return; // don't even hit the server on a known duplicate

    var isEditing = editingActivityId !== null;
    var payloadFields = {
      year: acYear.value,
      departement: acDepartment.value,
      activity_name: document.getElementById('acActivityName').value,
      cashflow: document.getElementById('acCashflow').value
    };
    if (isEditing) payloadFields.id = editingActivityId;
    var payload = new URLSearchParams(payloadFields);

    fetch(isEditing ? 'ajax/update_activity_code.php' : 'ajax/create_activity_code.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          if (isEditing) {
            // No generated-result view for edits (unlike a fresh create) —
            // just land back on the refreshed Preview tab.
            resetCreateCodeForm();
          } else {
            document.getElementById('resActivityCode').value = res.data.activity_code;
            document.getElementById('resRelativePath').value = res.data.relative_path;
            showOnlyView(viewResult);
          }
        } else {
          errBox.textContent = res.message || (isEditing ? 'Failed to update activity code.' : 'Failed to create activity code.');
          errBox.style.display = 'block';
        }
      })
      .catch(function () {
        errBox.textContent = 'Connection error.';
        errBox.style.display = 'block';
      });
  });

  // --- Result (in-page view) ---
  document.getElementById('btnResultCreateAnother').addEventListener('click', function () {
    // The password re-verify token is single-use server-side, so creating
    // another code needs a fresh confirmation.
    pendingPasswordTarget = 'activity_code';
    showOnlyView(viewEmpty);
    document.getElementById('txnPasswordInput').value = '';
    document.getElementById('txnPasswordError').style.display = 'none';
    show(passwordOverlay);
  });

  document.getElementById('btnResultDone').addEventListener('click', function () {
    showOnlyView(viewEmpty);
    show(entryOverlay);
  });

  // ================================================================
  // Customer List — same accordion pattern as the Activity Code
  // Preview tab (collapsed by default, one item open at a time).
  // ================================================================
  var clPreviewList  = document.getElementById('clPreviewList');
  var clPreviewEmpty = document.getElementById('clPreviewEmpty');
  var customerListCache = [];

  // null = New Customer form is in "create" mode. Set to a customer's id
  // while editing that row (see openEditCustomerForm / btnCreateCustomerSubmit).
  var editingCustomerId = null;
  // Customer object currently pending deletion, set by openDeleteCustomerConfirm.
  var pendingDeleteCustomer = null;

  document.getElementById('btnBackToEntryFromCustomer').addEventListener('click', function () {
    editingCustomerId = null; // don't carry edit state into the next visit
    showOnlyView(viewEmpty);
    show(entryOverlay);
  });

  function renderCustomerList(list) {
    clPreviewList.innerHTML = '';
    clPreviewEmpty.style.display = list.length ? 'none' : 'block';

    list.forEach(function (c) {
      var item = document.createElement('div');
      item.className = 'accordion-item';

      var header = document.createElement('div');
      header.className = 'accordion-header';

      var title = document.createElement('span');
      title.className = 'accordion-title';
      title.textContent = c.customer_name; // only thing visible while collapsed

      var chevron = document.createElement('i');
      chevron.className = 'ti ti-chevron-down accordion-chevron';

      header.appendChild(title);
      header.appendChild(chevron);
      header.addEventListener('click', function () {
        toggleAccordionItem(item);
        // Lazy-load this customer's price history the first time their
        // row is opened (not on every render of clPreviewList), then just
        // recalculate the open max-height on subsequent opens since the
        // list content is already there.
        if (item.classList.contains('open')) {
          if (!item.dataset.pricesLoaded) {
            item.dataset.pricesLoaded = '1';
            loadItemPrices(c.id, itemPriceList, item);
          } else {
            refreshOpenHeight(item);
          }
        }
      });

      var body = document.createElement('div');
      body.className = 'accordion-body';

      var bodyInner = document.createElement('div');
      bodyInner.className = 'accordion-body-inner';

      [
        ['Year', c.year],
        ['Phone Number', c.phone_number],
        ['Total Inflow', c.total_inflow],
        ['Total Outflow', c.total_outflow],
        ['Profit', c.profit],
        ['Created', c.created_at]
      ].forEach(function (pair) {
        var row = document.createElement('div');
        row.className = 'accordion-row';

        var label = document.createElement('div');
        label.className = 'accordion-row-label';
        label.textContent = pair[0];

        var value = document.createElement('div');
        value.className = 'accordion-row-value';
        value.textContent = pair[1];

        row.appendChild(label);
        row.appendChild(value);
        bodyInner.appendChild(row);
      });

      // Edit / Delete actions — clicks here must not bubble to the header
      // (which toggles open/close), so each handler stops propagation.
      var actions = document.createElement('div');
      actions.className = 'accordion-row';
      actions.style.justifyContent = 'flex-end';
      actions.style.gap = 'var(--space-2)';
      actions.style.marginTop = 'var(--space-2)';

      var editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-secondary';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openEditCustomerForm(c);
      });

      var deleteBtn = document.createElement('button');
      deleteBtn.type = 'button';
      deleteBtn.className = 'btn btn-danger';
      deleteBtn.textContent = 'Delete';
      deleteBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openDeleteCustomerConfirm(c);
      });

      actions.appendChild(editBtn);
      actions.appendChild(deleteBtn);
      bodyInner.appendChild(actions);

      // --- Itemized Pricing: nested collapsible price list, still inside
      // this same customer card (not a separate tab/section). Loaded lazily
      // the first time this row is opened (see header click handler above).
      var pricingHeaderRow = document.createElement('div');
      pricingHeaderRow.className = 'accordion-row';
      pricingHeaderRow.style.marginTop = 'var(--space-3)';
      pricingHeaderRow.style.paddingTop = 'var(--space-3)';
      pricingHeaderRow.style.borderTop = '1px solid var(--border, rgba(255,255,255,0.08))';
      pricingHeaderRow.style.justifyContent = 'space-between';
      pricingHeaderRow.style.alignItems = 'center';

      var pricingLabel = document.createElement('div');
      pricingLabel.className = 'accordion-row-label';
      pricingLabel.textContent = 'Itemized Pricing';

      var addPriceBtn = document.createElement('button');
      addPriceBtn.type = 'button';
      addPriceBtn.className = 'btn btn-secondary';
      addPriceBtn.textContent = 'Add Price';
      addPriceBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openAddItemPrice(c, item);
      });

      pricingHeaderRow.appendChild(pricingLabel);
      pricingHeaderRow.appendChild(addPriceBtn);
      bodyInner.appendChild(pricingHeaderRow);

      var itemPriceList = document.createElement('div');
      itemPriceList.className = 'accordion-list';
      itemPriceList.style.marginTop = 'var(--space-2)';
      bodyInner.appendChild(itemPriceList);

      var itemPriceEmpty = document.createElement('div');
      itemPriceEmpty.className = 'empty-sub';
      itemPriceEmpty.textContent = 'No prices yet.';
      itemPriceEmpty.style.display = 'none';
      bodyInner.appendChild(itemPriceEmpty);
      itemPriceList.itemPriceEmptyEl = itemPriceEmpty; // stash for loadItemPrices()

      body.appendChild(bodyInner);
      item.appendChild(header);
      item.appendChild(body);
      clPreviewList.appendChild(item);
    });
  }

  // toggleAccordionItem()/openAccordionItem()/closeAccordionItem() are
  // shared with the Activity Code Preview tab (defined above) — they only
  // touch whatever .accordion-item is passed in, so they work unchanged
  // for this list too.

  function loadCustomerList() {
    return fetch('ajax/list_customers.php', { cache: 'no-store' })
      .then(function (r) {
        if (!r.ok) console.warn('list_customers.php responded with status', r.status);
        return r.json();
      })
      .then(function (res) {
        if (res.ok) {
          customerListCache = res.data;
          clPreviewEmpty.querySelector('.empty-title').textContent = 'No customers yet';
          clPreviewEmpty.querySelector('.empty-sub').textContent = 'Switch to the New Customer tab to add one.';
          renderCustomerList(customerListCache);
        } else {
          customerListCache = [];
          renderCustomerList([]);
          clPreviewEmpty.querySelector('.empty-title').textContent = 'Failed to load';
          clPreviewEmpty.querySelector('.empty-sub').textContent = res.message || 'Could not load customers.';
        }
      })
      .catch(function (err) {
        console.error('loadCustomerList failed:', err);
        customerListCache = [];
        renderCustomerList([]);
        clPreviewEmpty.querySelector('.empty-title').textContent = 'Failed to load';
        clPreviewEmpty.querySelector('.empty-sub').textContent = 'Connection error.';
      });
  }

  // --- Tabs: Customer List <-> New Customer ---
  var clTabs        = document.querySelectorAll('#clTabGroup .tab');
  var clTabPanelMap  = {
    preview: document.getElementById('clTabPanelPreview'),
    create:  document.getElementById('clTabPanelCreate')
  };

  function setActiveClTab(name) {
    clTabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-cl-tab') === name);
    });
    Object.keys(clTabPanelMap).forEach(function (key) {
      clTabPanelMap[key].style.display = (key === name) ? 'block' : 'none';
    });
  }

  clTabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var name = t.getAttribute('data-cl-tab');
      setActiveClTab(name);
      if (name === 'preview') {
        // Refresh every visit, so newly added customers always show up.
        loadCustomerList();
      } else if (name === 'create' && editingCustomerId === null) {
        // Clicked the tab directly (not via an Edit button, which sets
        // editingCustomerId itself before switching tabs) -> make sure the
        // form is in blank "new customer" state, not leftover edit data.
        clFormModeLabel.style.display = 'none';
        btnCreateCustomerSubmit.textContent = 'Save';
      }
    });
  });

  var clYear            = document.getElementById('clYear');
  var clCustomerName     = document.getElementById('clCustomerName');
  var clCustomerNameError = document.getElementById('clCustomerNameError');
  var clPhoneNumber      = document.getElementById('clPhoneNumber');
  var btnCreateCustomerSubmit = document.getElementById('btnCreateCustomerSubmit');

  function checkDuplicateCustomer() {
    var name = clCustomerName.value.trim();
    var year = clYear.value;
    var isDuplicate = name !== '' && customerListCache.some(function (c) {
      if (editingCustomerId !== null && c.id === editingCustomerId) return false; // ignore self while editing
      return c.customer_name === name && String(c.year) === String(year);
    });
    clCustomerNameError.style.display = isDuplicate ? 'block' : 'none';
    btnCreateCustomerSubmit.disabled = isDuplicate;
    return isDuplicate;
  }

  clCustomerName.addEventListener('input', function () {
    // text-transform:uppercase is visual only — force the actual value too,
    // since that's what gets sent to the server.
    var pos = this.selectionStart;
    this.value = this.value.toUpperCase();
    this.setSelectionRange(pos, pos);
    checkDuplicateCustomer();
  });
  clYear.addEventListener('input', checkDuplicateCustomer);

  // --- Phone Number: fixed "+62 8" prefix, rest grouped 4-4 realtime ---
  var PHONE_PREFIX = '+62 8';
  var phoneDigits = ''; // raw digits typed AFTER the fixed "8", max 11 (total incl. 8 = 12)

  function formatPhoneGroups(digits) {
    var groups = [];
    for (var i = 0; i < digits.length; i += 4) {
      groups.push(digits.substr(i, 4));
    }
    return groups.join(' ');
  }

  function renderPhoneValue() {
    var groups = formatPhoneGroups(phoneDigits);
    clPhoneNumber.value = groups ? (PHONE_PREFIX + ' ' + groups) : PHONE_PREFIX;
  }

  function placeCaretAtEnd() {
    var len = clPhoneNumber.value.length;
    clPhoneNumber.setSelectionRange(len, len);
  }

  clPhoneNumber.addEventListener('focus', function () {
    if (this.value === '') renderPhoneValue();
    placeCaretAtEnd();
  });

  clPhoneNumber.addEventListener('click', function () {
    // Never let the caret land inside the fixed "+62 8" prefix.
    if (this.selectionStart < PHONE_PREFIX.length) placeCaretAtEnd();
  });

  clPhoneNumber.addEventListener('input', function () {
    // Re-derive digits from whatever the user ended up typing: strip
    // everything, drop the fixed "628" if it's still leading, cap length.
    var digitsOnly = this.value.replace(/\D/g, '');
    if (digitsOnly.indexOf('628') === 0) {
      digitsOnly = digitsOnly.substring(3);
    } else if (digitsOnly.indexOf('62') === 0) {
      digitsOnly = digitsOnly.substring(2).replace(/^8/, '');
    } else if (digitsOnly.indexOf('8') === 0 && digitsOnly.length && phoneDigits.length === 0) {
      digitsOnly = digitsOnly.substring(1);
    }
    phoneDigits = digitsOnly.substring(0, 11); // 8 + 11 digits = 12 total, typical ID mobile length
    renderPhoneValue();
    placeCaretAtEnd();
  });

  function resetPhoneField() {
    phoneDigits = '';
    renderPhoneValue();
  }
  renderPhoneValue(); // show "+62 8" immediately on load

  // "+628xxxxxxxxxx" (as stored/returned by the server) -> the digits
  // that go after the fixed "+62 8" prefix, same thing phoneDigits holds
  // while the user is typing.
  function digitsFromStoredPhone(stored) {
    var digits = String(stored || '').replace(/\D/g, '');
    if (digits.indexOf('628') === 0) digits = digits.substring(3);
    return digits.substring(0, 11);
  }

  var clFormModeLabel = document.getElementById('clFormModeLabel');

  function resetCreateCustomerForm() {
    editingCustomerId = null;
    clFormModeLabel.style.display = 'none';
    btnCreateCustomerSubmit.textContent = 'Save';
    clCustomerName.value = '';
    resetPhoneField();
    clYear.value = '<?= htmlspecialchars($currentYear) ?>';
    document.getElementById('clCreateError').style.display = 'none';
    clCustomerNameError.style.display = 'none';
    btnCreateCustomerSubmit.disabled = false;
    setActiveClTab('preview'); // land on Customer List first, per spec
    loadCustomerList();
  }

  // Switches the New Customer tab into "editing" mode, pre-filled with an
  // existing customer's data. Save (btnCreateCustomerSubmit) then routes to
  // update_customer.php instead of create_customer.php while this is set.
  function openEditCustomerForm(c) {
    editingCustomerId = c.id;
    clFormModeLabel.textContent = 'Editing ' + c.customer_name;
    clFormModeLabel.style.display = 'block';
    btnCreateCustomerSubmit.textContent = 'Update';
    document.getElementById('clCreateError').style.display = 'none';
    clCustomerNameError.style.display = 'none';
    btnCreateCustomerSubmit.disabled = false;

    clYear.value = c.year;
    clCustomerName.value = c.customer_name;
    phoneDigits = digitsFromStoredPhone(c.phone_number);
    renderPhoneValue();

    setActiveClTab('create');
  }

  btnCreateCustomerSubmit.addEventListener('click', function () {
    var errBox = document.getElementById('clCreateError');
    errBox.style.display = 'none';

    if (checkDuplicateCustomer()) return; // don't hit the server on a known duplicate

    var isEditing = editingCustomerId !== null;
    var payloadFields = {
      year: clYear.value,
      customer_name: clCustomerName.value,
      phone_number: clPhoneNumber.value
    };
    if (isEditing) payloadFields.id = editingCustomerId;
    var payload = new URLSearchParams(payloadFields);

    fetch(isEditing ? 'ajax/update_customer.php' : 'ajax/create_customer.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          // No generated artifact to show (unlike Activity Code), so just
          // land back on the refreshed Customer List.
          resetCreateCustomerForm();
        } else {
          errBox.textContent = res.message || (isEditing ? 'Failed to update customer.' : 'Failed to save customer.');
          errBox.style.display = 'block';
        }
      })
      .catch(function () {
        errBox.textContent = 'Connection error.';
        errBox.style.display = 'block';
      });
  });

  // --- Delete Customer: confirmation + data-loss warning + password ---
  var delCustomerName            = document.getElementById('delCustomerName');
  var delCustomerPasswordInput   = document.getElementById('delCustomerPasswordInput');
  var delCustomerError           = document.getElementById('delCustomerError');
  var btnDeleteCustomerConfirm   = document.getElementById('btnDeleteCustomerConfirm');

  function openDeleteCustomerConfirm(c) {
    pendingDeleteCustomer = c;
    delCustomerName.textContent = c.customer_name;
    delCustomerPasswordInput.value = '';
    delCustomerError.style.display = 'none';
    show(deleteCustomerOverlay);
  }

  document.getElementById('btnDeleteCustomerCancel').addEventListener('click', function () {
    pendingDeleteCustomer = null;
    hide(deleteCustomerOverlay);
  });

  btnDeleteCustomerConfirm.addEventListener('click', function () {
    if (!pendingDeleteCustomer) return;
    var pwd = delCustomerPasswordInput.value;
    delCustomerError.style.display = 'none';

    if (pwd === '') {
      delCustomerError.textContent = 'Password is required.';
      delCustomerError.style.display = 'block';
      return;
    }

    var payload = new URLSearchParams({
      id: pendingDeleteCustomer.id,
      password: pwd
    });

    fetch('ajax/delete_customer.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          // If the deleted row was mid-edit, drop back to create mode.
          if (editingCustomerId === pendingDeleteCustomer.id) resetCreateCustomerForm();
          pendingDeleteCustomer = null;
          hide(deleteCustomerOverlay);
          loadCustomerList();
        } else {
          delCustomerError.textContent = res.message || 'Failed to delete customer.';
          delCustomerError.style.display = 'block';
        }
      })
      .catch(function () {
        delCustomerError.textContent = 'Connection error.';
        delCustomerError.style.display = 'block';
      });
  });

  // --- Delete Activity Code: confirmation + data-loss warning + password ---
  var delActivityName          = document.getElementById('delActivityName');
  var delActivityPasswordInput = document.getElementById('delActivityPasswordInput');
  var delActivityError         = document.getElementById('delActivityError');
  var btnDeleteActivityConfirm = document.getElementById('btnDeleteActivityConfirm');

  function openDeleteActivityConfirm(a) {
    pendingDeleteActivity = a;
    delActivityName.textContent = a.activity_name;
    delActivityPasswordInput.value = '';
    delActivityError.style.display = 'none';
    show(deleteActivityCodeOverlay);
  }

  document.getElementById('btnDeleteActivityCancel').addEventListener('click', function () {
    pendingDeleteActivity = null;
    hide(deleteActivityCodeOverlay);
  });

  btnDeleteActivityConfirm.addEventListener('click', function () {
    if (!pendingDeleteActivity) return;
    var pwd = delActivityPasswordInput.value;
    delActivityError.style.display = 'none';

    if (pwd === '') {
      delActivityError.textContent = 'Password is required.';
      delActivityError.style.display = 'block';
      return;
    }

    var payload = new URLSearchParams({
      id: pendingDeleteActivity.id,
      password: pwd
    });

    fetch('ajax/delete_activity_code.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          // If the deleted row was mid-edit, drop back to create mode.
          if (editingActivityId === pendingDeleteActivity.id) resetCreateCodeForm();
          pendingDeleteActivity = null;
          hide(deleteActivityCodeOverlay);
          loadActivityList();
        } else {
          delActivityError.textContent = res.message || 'Failed to delete activity code.';
          delActivityError.style.display = 'block';
        }
      })
      .catch(function () {
        delActivityError.textContent = 'Connection error.';
        delActivityError.style.display = 'block';
      });
  });

  // ---------- Itemized Pricing (nested inside each Customer List row) ----------
  var itemPriceAddCustomerLabel = document.getElementById('itemPriceAddCustomerLabel');
  var itemPriceAddProduct   = document.getElementById('itemPriceAddProduct');
  var itemPriceAddPrice     = document.getElementById('itemPriceAddPrice');
  var itemPriceAddDate      = document.getElementById('itemPriceAddDate');
  var itemPriceAddUnit      = document.getElementById('itemPriceAddUnit');
  var itemPriceAddError     = document.getElementById('itemPriceAddError');

  var itemPriceReverifyPassword = document.getElementById('itemPriceReverifyPassword');
  var itemPriceReverifyError    = document.getElementById('itemPriceReverifyError');

  var itemPriceEditProductLabel = document.getElementById('itemPriceEditProductLabel');
  var itemPriceEditPrice    = document.getElementById('itemPriceEditPrice');
  var itemPriceEditDate     = document.getElementById('itemPriceEditDate');
  var itemPriceEditError    = document.getElementById('itemPriceEditError');

  var itemPriceDeleteWarning = document.getElementById('itemPriceDeleteWarning');
  var itemPriceDeleteError   = document.getElementById('itemPriceDeleteError');

  initNumberCommaInput(itemPriceAddPrice);
  initNumberCommaInput(itemPriceEditPrice);

  var priceableProductsCache = null; // fetched once, reused for every Add Price open

  function loadPriceableProducts(callback) {
    if (priceableProductsCache) { callback(priceableProductsCache); return; }
    fetch('ajax/list_priceable_products.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        priceableProductsCache = res.ok ? res.data : [];
        callback(priceableProductsCache);
      })
      .catch(function () { callback([]); });
  }

  // --- Add Price ---
  var pendingAddPriceCustomer = null; // {id, customer_name, ...}
  var pendingAddPriceItem     = null; // the .accordion-item DOM node, to refresh after save
  var pendingAddPriceListEl   = null; // that item's nested .accordion-list

  function openAddItemPrice(customer, item) {
    pendingAddPriceCustomer = customer;
    pendingAddPriceItem = item;
    pendingAddPriceListEl = item.querySelector('.accordion-list');

    itemPriceAddCustomerLabel.value = customer.customer_name;
    itemPriceAddPrice.value = '';
    itemPriceAddDate.value = todayISO(); // defaults to the day it's being entered

    itemPriceAddUnit.value = '';
    itemPriceAddUnit.placeholder = '-- select a product first --';
    itemPriceAddError.style.display = 'none';

    loadPriceableProducts(function (products) {
      itemPriceAddProduct.innerHTML = '<option value="">-- select product --</option>';
      products.forEach(function (p) {
        var opt = document.createElement('option');
        opt.value = p.logistic_id;
        opt.textContent = p.activity_name;
        opt.setAttribute('data-unit', p.primary_unit_label || '');
        itemPriceAddProduct.appendChild(opt);
      });
      show(itemPriceAddOverlay);
    });
  }

  itemPriceAddProduct.addEventListener('change', function () {
    var opt = itemPriceAddProduct.selectedOptions[0];
    itemPriceAddUnit.value = opt ? (opt.getAttribute('data-unit') || '') : '';
  });

  document.getElementById('btnItemPriceAddCancel').addEventListener('click', function () {
    hide(itemPriceAddOverlay);
    pendingAddPriceCustomer = null;
    pendingAddPriceItem = null;
  });

  document.getElementById('btnItemPriceAddSave').addEventListener('click', function () {
    itemPriceAddError.style.display = 'none';
    if (!pendingAddPriceCustomer) return;

    var priceClean = parseNumberInput(itemPriceAddPrice.value);
    if (!itemPriceAddProduct.value) {
      itemPriceAddError.textContent = 'Product wajib dipilih.';
      itemPriceAddError.style.display = 'block';
      return;
    }
    if (isNaN(priceClean) || priceClean < 0) {
      itemPriceAddError.textContent = 'Price tidak valid.';
      itemPriceAddError.style.display = 'block';
      return;
    }
    if (!itemPriceAddDate.value) {
      itemPriceAddError.textContent = 'Date wajib diisi.';
      itemPriceAddError.style.display = 'block';
      return;
    }

    var payload = new URLSearchParams({
      customer_id: pendingAddPriceCustomer.id,
      logistic_id: itemPriceAddProduct.value,
      price: String(priceClean),
      price_date: itemPriceAddDate.value
    });

    fetch('ajax/create_customer_item_price.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          itemPriceAddError.textContent = res.message || 'Gagal menyimpan price.';
          itemPriceAddError.style.display = 'block';
          return;
        }
        hide(itemPriceAddOverlay);
        var item = pendingAddPriceItem;
        var listEl = pendingAddPriceListEl;
        var customerId = pendingAddPriceCustomer.id;
        pendingAddPriceCustomer = null;
        pendingAddPriceItem = null;
        pendingAddPriceListEl = null;
        if (item && listEl) loadItemPrices(customerId, listEl, item); // re-fetch + re-render this row's list
      })
      .catch(function () {
        itemPriceAddError.textContent = 'Gagal menghubungi server.';
        itemPriceAddError.style.display = 'block';
      });
  });

  // --- Load + render the nested price list for one customer row ---
  function loadItemPrices(customerId, listEl, item) {
    fetch('ajax/list_customer_item_prices.php?customer_id=' + encodeURIComponent(customerId))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        renderItemPriceList(res.ok ? res.data : [], listEl);
        refreshOpenHeight(item);
      })
      .catch(function () {
        renderItemPriceList([], listEl);
        refreshOpenHeight(item);
      });
  }

  // Display helpers. The DB stores price as DECIMAL(15,2), so it arrives as
  // a string like "145000.00" — shown as "IDR 145,000" when there are no
  // cents and "IDR 145,000.50" when there are.
  function formatIDR(value) {
    var n = parseFloat(value);
    if (isNaN(n)) return String(value);
    var hasCents = Math.round(n * 100) % 100 !== 0;
    return 'IDR ' + n.toLocaleString('en-US', {
      minimumFractionDigits: hasCents ? 2 : 0,
      maximumFractionDigits: 2
    });
  }

  // Rounds to 2 decimals, avoiding float noise like 799999.9999999999.
  function round2(v) {
    var n = parseFloat(v);
    if (isNaN(n)) return 0;
    return Math.round(n * 100) / 100;
  }

  var MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  function formatPriceDate(iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
    if (!m) return String(iso || '');
    return m[3] + ' ' + MONTH_SHORT[parseInt(m[2], 10) - 1] + ' ' + m[1];
  }

  // Today in the browser's local timezone, as YYYY-MM-DD for <input type=date>.
  // toISOString() is deliberately NOT used — it converts to UTC first, which
  // rolls the date back a day for anyone east of Greenwich (WIB included).
  function todayISO() {
    var d = new Date();
    return d.getFullYear() + '-'
      + String(d.getMonth() + 1).padStart(2, '0') + '-'
      + String(d.getDate()).padStart(2, '0');
  }

  // Rows arrive already sorted newest-first by the endpoint. They are folded
  // into one group per product (logistic_id), each group keeping that order
  // internally, and the groups themselves ordered by their newest price —
  // so whatever was updated most recently sits on top.
  function groupItemPrices(list) {
    var groups = [];
    var byLogistic = {};
    list.forEach(function (p) {
      var key = String(p.logistic_id);
      if (!byLogistic[key]) {
        byLogistic[key] = { logistic_id: p.logistic_id, activity_name: p.activity_name, entries: [] };
        groups.push(byLogistic[key]);
      }
      byLogistic[key].entries.push(p);
    });
    groups.forEach(function (g) {
      g.entries.sort(function (a, b) {
        if (a.price_date !== b.price_date) return a.price_date < b.price_date ? 1 : -1;
        return String(b.created_at).localeCompare(String(a.created_at));
      });
      g.latest = g.entries[0];
    });
    groups.sort(function (a, b) {
      if (a.latest.price_date !== b.latest.price_date) return a.latest.price_date < b.latest.price_date ? 1 : -1;
      return String(b.latest.created_at).localeCompare(String(a.latest.created_at));
    });
    return groups;
  }

  function buildPriceEntryItem(p, listEl) {
    var pItem = document.createElement('div');
    pItem.className = 'accordion-item';

    var pHeader = document.createElement('div');
    pHeader.className = 'accordion-header';

    var pTitle = document.createElement('span');
    pTitle.className = 'accordion-title';
    // Collapsed state shows the date too, so a group's history can be read
    // without opening every entry.
    pTitle.textContent = formatPriceDate(p.price_date) + ' — ' + formatIDR(p.price) + ' / ' + p.unit_label;

    var pChevron = document.createElement('i');
    pChevron.className = 'ti ti-chevron-down accordion-chevron';

    pHeader.appendChild(pTitle);
    pHeader.appendChild(pChevron);
    pHeader.addEventListener('click', function () { toggleAccordionItem(pItem); });

    var pBody = document.createElement('div');
    pBody.className = 'accordion-body';
    var pBodyInner = document.createElement('div');
    pBodyInner.className = 'accordion-body-inner';

    [
      ['Product', p.activity_name],
      ['Price', formatIDR(p.price)],
      ['Date', formatPriceDate(p.price_date)],
      ['Unit', p.unit_label]
    ].forEach(function (pair) {
      var row = document.createElement('div');
      row.className = 'accordion-row';
      var label = document.createElement('div');
      label.className = 'accordion-row-label';
      label.textContent = pair[0];
      var value = document.createElement('div');
      value.className = 'accordion-row-value';
      value.textContent = pair[1];
      row.appendChild(label);
      row.appendChild(value);
      pBodyInner.appendChild(row);
    });

    var pActions = document.createElement('div');
    pActions.className = 'accordion-row';
    pActions.style.justifyContent = 'flex-end';
    pActions.style.gap = 'var(--space-2)';
    pActions.style.marginTop = 'var(--space-2)';

    var pEditBtn = document.createElement('button');
    pEditBtn.type = 'button';
    pEditBtn.className = 'btn btn-secondary';
    pEditBtn.textContent = 'Edit';
    pEditBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      openItemPriceReverify('edit', p, listEl);
    });

    var pDeleteBtn = document.createElement('button');
    pDeleteBtn.type = 'button';
    pDeleteBtn.className = 'btn btn-danger';
    pDeleteBtn.textContent = 'Delete';
    pDeleteBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      openItemPriceReverify('delete', p, listEl);
    });

    pActions.appendChild(pEditBtn);
    pActions.appendChild(pDeleteBtn);
    pBodyInner.appendChild(pActions);

    pBody.appendChild(pBodyInner);
    pItem.appendChild(pHeader);
    pItem.appendChild(pBody);
    return pItem;
  }

  // listEl = the customer row's nested .accordion-list. It now holds one
  // accordion item per PRODUCT; each product's own body holds a further
  // nested list with that product's price history.
  function renderItemPriceList(list, listEl) {
    listEl.innerHTML = '';
    var emptyEl = listEl.itemPriceEmptyEl;
    if (emptyEl) emptyEl.style.display = list.length ? 'none' : 'block';

    groupItemPrices(list).forEach(function (g) {
      var gItem = document.createElement('div');
      gItem.className = 'accordion-item';

      var gHeader = document.createElement('div');
      gHeader.className = 'accordion-header';

      var gTitle = document.createElement('span');
      gTitle.className = 'accordion-title';
      gTitle.textContent = g.activity_name + ' — ' + formatIDR(g.latest.price) + ' / ' + g.latest.unit_label;

      var gChevron = document.createElement('i');
      gChevron.className = 'ti ti-chevron-down accordion-chevron';

      gHeader.appendChild(gTitle);
      gHeader.appendChild(gChevron);
      gHeader.addEventListener('click', function () { toggleAccordionItem(gItem); });

      var gBody = document.createElement('div');
      gBody.className = 'accordion-body';
      var gBodyInner = document.createElement('div');
      gBodyInner.className = 'accordion-body-inner';

      var entryList = document.createElement('div');
      entryList.className = 'accordion-list';
      entryList.style.marginTop = 'var(--space-2)';
      g.entries.forEach(function (p) {
        // The Edit/Delete handlers still get the CUSTOMER's list element, not
        // this inner one — that's what loadItemPrices() re-renders afterwards.
        entryList.appendChild(buildPriceEntryItem(p, listEl));
      });

      gBodyInner.appendChild(entryList);
      gBody.appendChild(gBodyInner);
      gItem.appendChild(gHeader);
      gItem.appendChild(gBody);
      listEl.appendChild(gItem);
    });
  }

  // --- Re-verify password: shared gate before Edit or Delete on a price
  // entry, same pattern as logReverifyOverlay in logistic_content.php. ---
  var pendingItemPriceAction = null; // 'edit' | 'delete'
  var pendingItemPriceRow    = null; // row object from list_customer_item_prices.php
  var pendingItemPriceListEl = null; // that row's parent .accordion-list, to refresh after save/delete

  function openItemPriceReverify(action, row, listEl) {
    pendingItemPriceAction = action;
    pendingItemPriceRow = row;
    pendingItemPriceListEl = listEl;
    itemPriceReverifyPassword.value = '';
    itemPriceReverifyError.style.display = 'none';
    show(itemPriceReverifyOverlay);
    itemPriceReverifyPassword.focus();
  }

  document.getElementById('btnItemPriceReverifyCancel').addEventListener('click', function () {
    hide(itemPriceReverifyOverlay);
    pendingItemPriceAction = null;
    pendingItemPriceRow = null;
  });

  function submitItemPriceReverify() {
    var pwd = itemPriceReverifyPassword.value;
    itemPriceReverifyError.style.display = 'none';
    if (!pwd) {
      itemPriceReverifyError.textContent = 'Password wajib diisi.';
      itemPriceReverifyError.style.display = 'block';
      return;
    }
    fetch('ajax/verify_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ password: pwd }).toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok) {
          itemPriceReverifyError.textContent = res.message || 'Password salah.';
          itemPriceReverifyError.style.display = 'block';
          return;
        }
        hide(itemPriceReverifyOverlay);
        if (pendingItemPriceAction === 'edit') {
          openEditItemPrice(pendingItemPriceRow);
        } else if (pendingItemPriceAction === 'delete') {
          openDeleteItemPrice(pendingItemPriceRow);
        }
      })
      .catch(function () {
        itemPriceReverifyError.textContent = 'Gagal menghubungi server.';
        itemPriceReverifyError.style.display = 'block';
      });
  }

  document.getElementById('btnItemPriceReverifyConfirm').addEventListener('click', submitItemPriceReverify);
  itemPriceReverifyPassword.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); submitItemPriceReverify(); }
  });

  // --- Edit Itemized Price ---
  function openEditItemPrice(row) {
    itemPriceEditError.style.display = 'none';
    itemPriceEditProductLabel.value = row.activity_name + ' (' + row.unit_label + ')';
    itemPriceEditPrice.value = formatNumberInput(String(row.price));
    itemPriceEditDate.value = row.price_date;
    show(itemPriceEditOverlay);
  }

  document.getElementById('btnItemPriceEditCancel').addEventListener('click', function () {
    hide(itemPriceEditOverlay);
    pendingItemPriceRow = null;
  });

  document.getElementById('btnItemPriceEditSave').addEventListener('click', function () {
    itemPriceEditError.style.display = 'none';
    if (!pendingItemPriceRow) return;

    var priceClean = parseNumberInput(itemPriceEditPrice.value);
    if (isNaN(priceClean) || priceClean < 0) {
      itemPriceEditError.textContent = 'Price tidak valid.';
      itemPriceEditError.style.display = 'block';
      return;
    }
    if (!itemPriceEditDate.value) {
      itemPriceEditError.textContent = 'Date wajib diisi.';
      itemPriceEditError.style.display = 'block';
      return;
    }

    var payload = new URLSearchParams({
      id: pendingItemPriceRow.id,
      price: String(priceClean),
      price_date: itemPriceEditDate.value
    });

    fetch('ajax/update_customer_item_price.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.success === false) {
          // Reverify window expired server-side between opening this modal
          // and hitting Save — send the user back through the password gate.
          hide(itemPriceEditOverlay);
          openItemPriceReverify('edit', pendingItemPriceRow, pendingItemPriceListEl);
          return;
        }
        if (!res.ok) {
          itemPriceEditError.textContent = res.message || 'Gagal menyimpan perubahan.';
          itemPriceEditError.style.display = 'block';
          return;
        }
        hide(itemPriceEditOverlay);
        var listEl = pendingItemPriceListEl;
        var customerId = pendingItemPriceRow.customer_id;
        var item = listEl ? listEl.closest('.accordion-item') : null;
        pendingItemPriceRow = null;
        if (listEl && item) loadItemPrices(customerId, listEl, item);
      })
      .catch(function () {
        itemPriceEditError.textContent = 'Gagal menghubungi server.';
        itemPriceEditError.style.display = 'block';
      });
  });

  // --- Delete Itemized Price ---
  function openDeleteItemPrice(row) {
    itemPriceDeleteError.style.display = 'none';
    itemPriceDeleteWarning.textContent = 'Delete the price entry for "' + row.activity_name + '" ('
      + formatIDR(row.price) + ' / ' + row.unit_label + ', ' + formatPriceDate(row.price_date) + ')? This cannot be undone.';
    show(itemPriceDeleteOverlay);
  }

  document.getElementById('btnItemPriceDeleteCancel').addEventListener('click', function () {
    hide(itemPriceDeleteOverlay);
    pendingItemPriceRow = null;
  });

  document.getElementById('btnItemPriceDeleteConfirm').addEventListener('click', function () {
    itemPriceDeleteError.style.display = 'none';
    if (!pendingItemPriceRow) return;

    fetch('ajax/delete_customer_item_price.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ id: pendingItemPriceRow.id }).toString()
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.success === false) {
          hide(itemPriceDeleteOverlay);
          openItemPriceReverify('delete', pendingItemPriceRow, pendingItemPriceListEl);
          return;
        }
        if (!res.ok) {
          itemPriceDeleteError.textContent = res.message || 'Gagal menghapus entry.';
          itemPriceDeleteError.style.display = 'block';
          return;
        }
        hide(itemPriceDeleteOverlay);
        var listEl = pendingItemPriceListEl;
        var customerId = pendingItemPriceRow.customer_id;
        var item = listEl ? listEl.closest('.accordion-item') : null;
        pendingItemPriceRow = null;
        if (listEl && item) loadItemPrices(customerId, listEl, item);
      })
      .catch(function () {
        itemPriceDeleteError.textContent = 'Gagal menghubungi server.';
        itemPriceDeleteError.style.display = 'block';
      });
  });
  // ==========================================================
  // Sales Transaction — New Order (paste WhatsApp message) + Customers.
  // Endpoints: parse_order_message.php, save_order_alias.php,
  // create_order.php (dry_run=1 preview -> dry_run=0 save),
  // list_customers.php, list_customer_orders.php.
  // ==========================================================
  var stCustomer    = document.getElementById('stCustomer');
  var stMessage     = document.getElementById('stMessage');
  var btnStRead     = document.getElementById('btnStRead');
  var stReadError   = document.getElementById('stReadError');
  var stParsedBox   = document.getElementById('stParsedBox');
  var stDriver      = document.getElementById('stDriver');
  var stPolice      = document.getElementById('stPolice');
  var stForceNewInvoice = document.getElementById('stForceNewInvoice');
  var stItemList    = document.getElementById('stItemList');
  var stItemEmpty   = document.getElementById('stItemEmpty');
  var stIgnoredBox  = document.getElementById('stIgnoredBox');
  var stOrderDate   = document.getElementById('stOrderDate');
  // Changing the date by hand invalidates any order the user already picked
  // to add to / revise (it was for the old date) — fall back to New Order
  // and let the user re-check via Read Message / re-pick if they meant to
  // keep merging.
  stOrderDate.addEventListener('change', function () {
    stTargetOrder = null;
    stMovementIdByLogistic = {};
    stDriverWarnAck = false;
    stStockSourceConfirmed = false;
  });
  var stReviewError = document.getElementById('stReviewError');
  var btnStReview   = document.getElementById('btnStReview');
  var stSuccessBox  = document.getElementById('stSuccessBox');

  var stProductLine        = document.getElementById('stProductLine');
  var stProductSelect      = document.getElementById('stProductSelect');
  var stProductRememberBox = document.getElementById('stProductRememberBox');
  var stProductRemember    = document.getElementById('stProductRemember');
  var stProductWording     = document.getElementById('stProductWording');
  var stProductError       = document.getElementById('stProductError');
  var btnStProductSave     = document.getElementById('btnStProductSave');

  var stPriceIntro = document.getElementById('stPriceIntro');
  var stPriceRows  = document.getElementById('stPriceRows');
  var stPriceError = document.getElementById('stPriceError');

  var stStockSourceRows  = document.getElementById('stStockSourceRows');
  var stStockSourceError = document.getElementById('stStockSourceError');
  var btnStStockSourceCancel   = document.getElementById('btnStStockSourceCancel');
  var btnStStockSourceContinue = document.getElementById('btnStStockSourceContinue');

  var stConfirmBody  = document.getElementById('stConfirmBody');
  var stConfirmError = document.getElementById('stConfirmError');
  var btnStConfirmSave = document.getElementById('btnStConfirmSave');

  var stCustList  = document.getElementById('stCustList');
  var stCustEmpty = document.getElementById('stCustEmpty');

  var stOrderModeError = document.getElementById('stOrderModeError');
  var btnStModeNew      = document.getElementById('btnStModeNew');
  var btnStModeUpdate   = document.getElementById('btnStModeUpdate');
  var stOrderPickList   = document.getElementById('stOrderPickList');
  var stOrderPickError  = document.getElementById('stOrderPickError');
  var btnStOrderPickBack = document.getElementById('btnStOrderPickBack');

  var stDriverWarnBody    = document.getElementById('stDriverWarnBody');
  var btnStDriverWarnCancel = document.getElementById('btnStDriverWarnCancel');
  var btnStDriverWarnOk     = document.getElementById('btnStDriverWarnOk');

  var stItems        = []; // [{line, qty, product_text, logistic_id, activity_id, product_name, unit_label, remaining_qty, stock_source}]
  var stProducts     = []; // every orderable product, sent by parse_order_message.php
  var stNewPrices    = {}; // logistic_id -> price typed in the Set Price window
  // True once the user has gone through stStockSourceOverlay for the
  // CURRENT set of items (reset to false whenever the items or their
  // quantities change, so editing the order re-asks). When false and the
  // dry-run review comes back with at least one line that has defective
  // stock on hand, stReview() shows stStockSourceOverlay instead of going
  // straight to Confirm Order.
  var stStockSourceConfirmed = false;
  var stUnknownQueue = []; // lines still waiting for "which product is this?"
  var stPickerItem   = null;
  var stPriceMissing = [];
  var stSaving       = false;

  // New Order / Add to Existing / Revise Existing — set after Read Message
  // when the customer already has other order(s) on the same date.
  // stExistingOrders: raw list from check_existing_orders.php (newest first).
  // stTargetOrder: the order card the user picked (Add/Revise), or null for
  // a plain New Order. stMovementIdByLogistic: logistic_id -> movement_id of
  // the existing row to UPDATE, built by merging stItems into stTargetOrder.
  var stExistingOrders     = [];
  var stTargetOrder        = null;
  var stMovementIdByLogistic = {};

  // Driver/police-change warning (blocking): shown once before Confirm Order
  // opens, only when a target order is picked AND the driver name and/or
  // police number now differs from that order's current value. Acknowledging
  // it ("OK, Continue") just lets the flow proceed to Confirm Order — the
  // new value was always going to be saved either way (existing rule:
  // replace if the follow-up message has a value, keep the old one if it
  // doesn't); this only makes the change visible before it's saved.
  // Reset whenever a (new) target order is picked, so editing driver/police
  // again after acknowledging re-triggers the warning against the latest
  // values.
  var stDriverWarnAck = false;
  var stPendingConfirmOrder = null;

  function stPost(url, data) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data).toString()
    }).then(function (r) { return r.json(); });
  }

  function stShowError(el, msg) { el.textContent = msg; el.style.display = 'block'; }
  function stHideError(el) { el.textContent = ''; el.style.display = 'none'; }

  // "30.00" -> "30", "30.50" -> "30.5"
  function fmtQty(v) {
    var n = parseFloat(v);
    return isNaN(n) ? String(v) : String(n);
  }

  function stIgnoredReasonText(reason) {
    if (reason === 'unrecognized_text') return 'not an order line';
    if (reason === 'no_quantity') return 'no quantity found';
    if (reason === 'duplicate_driver') return 'second driver name';
    if (reason === 'duplicate_police_number') return 'second police number';
    return 'skipped';
  }

  function resetSalesForm() {
    stCustomer.value = '';
    stMessage.value = '';
    stItems = [];
    stProducts = [];
    stNewPrices = {};
    stUnknownQueue = [];
    stPickerItem = null;
    stPriceMissing = [];
    stSaving = false;
    stExistingOrders = [];
    stTargetOrder = null;
    stMovementIdByLogistic = {};
    stDriverWarnAck = false;
    stStockSourceConfirmed = false;
    stPendingConfirmOrder = null;
    btnStReview.disabled = false;
    btnStRead.disabled = false;
    btnStConfirmSave.disabled = false;
    stParsedBox.style.display = 'none';
    stDriver.value = '';
    stPolice.value = '';
    stForceNewInvoice.checked = false;
    stItemList.innerHTML = '';
    stItemEmpty.style.display = 'none';
    stIgnoredBox.innerHTML = '';
    stIgnoredBox.style.display = 'none';
    stOrderDate.value = todayISO();
    stHideError(stReadError);
    stHideError(stReviewError);
    stHideError(stConfirmError);
    stHideError(stPriceError);
    stHideError(stProductError);
    stHideError(stOrderModeError);
    stHideError(stOrderPickError);
    stSuccessBox.style.display = 'none';
    hide(stProductOverlay);
    hide(stPriceOverlay);
    hide(stConfirmOverlay);
    hide(stOrderModeOverlay);
    hide(stOrderPickOverlay);
    hide(stDriverWarnOverlay);
  }

  // ---------- Customers (used by the dropdown and by the Customers tab) ----------
  function loadStCustomers() {
    return fetch('ajax/list_customers.php', { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var list = res.ok ? res.data : [];
        var keep = stCustomer.value;
        var keepRt = rtCustomer.value;
        var keepBk = bkCustomer.value;
        stCustomer.innerHTML = '<option value="">-- select customer --</option>';
        rtCustomer.innerHTML = '<option value="">-- select customer --</option>';
        bkCustomer.innerHTML = '<option value="">-- select customer --</option>';
        list.forEach(function (c) {
          var opt = document.createElement('option');
          opt.value = c.id;
          opt.textContent = c.customer_name + ' (' + c.year + ')';
          stCustomer.appendChild(opt);

          var rtOpt = document.createElement('option');
          rtOpt.value = c.id;
          rtOpt.textContent = c.customer_name + ' (' + c.year + ')';
          rtCustomer.appendChild(rtOpt);

          var bkOpt = document.createElement('option');
          bkOpt.value = c.id;
          bkOpt.textContent = c.customer_name + ' (' + c.year + ')';
          bkCustomer.appendChild(bkOpt);
        });
        stCustomer.value = keep;
        rtCustomer.value = keepRt;
        bkCustomer.value = keepBk;
        return list;
      })
      .catch(function () { return []; });
  }

  // A price typed for one customer must never leak into another customer's order.
  stCustomer.addEventListener('change', function () { stNewPrices = {}; });

  function openSalesView() {
    hide(txnCategoryOverlay);
    resetSalesForm();
    resetBookingForm();
    resetReturnForm();
    setActiveStTab('order');
    showOnlyView(viewSales);
    loadStCustomers();
  }

  document.getElementById('btnBackToEntryFromSales').addEventListener('click', function () {
    resetSalesForm();
    resetReturnForm();
    showOnlyView(viewEmpty);
    show(entryOverlay);
  });

  // ---------- Tab 1: read the message ----------
  btnStRead.addEventListener('click', function () {
    stHideError(stReadError);
    stHideError(stReviewError);
    stSuccessBox.style.display = 'none';

    if (!stCustomer.value) { stShowError(stReadError, 'Select a customer first.'); return; }
    if (!stMessage.value.trim()) { stShowError(stReadError, 'Paste the order message first.'); return; }

    btnStRead.disabled = true;
    stPost('ajax/parse_order_message.php', { message: stMessage.value })
      .then(function (res) {
        btnStRead.disabled = false;
        if (!res.ok) { stShowError(stReadError, res.message || 'Could not read the message.'); return; }
        applyParsedMessage(res);
      })
      .catch(function () {
        btnStRead.disabled = false;
        stShowError(stReadError, 'Connection error.');
      });
  });

  function applyParsedMessage(res) {
    stProducts = res.products || [];
    stNewPrices = {};
    stItems = (res.items || []).map(function (it) {
      return {
        line: it.line,
        qty: it.qty,
        product_text: it.product_text,
        logistic_id: it.logistic_id,
        activity_id: it.activity_id,
        product_name: it.product_name,
        unit_label: it.unit_label,
        remaining_qty: null,
        stock_source: 'normal'
      };
    });
    stItems.forEach(function (it) {
      if (!it.logistic_id) return;
      var p = stProducts.filter(function (x) { return x.logistic_id === it.logistic_id; })[0];
      if (p) it.remaining_qty = p.remaining_qty;
    });

    stDriver.value = res.driver_name || '';
    stPolice.value = res.police_number || '';

    stIgnoredBox.innerHTML = '';
    var ignored = res.ignored || [];
    if (ignored.length) {
      var head = document.createElement('div');
      head.textContent = 'Skipped lines:';
      stIgnoredBox.appendChild(head);
      ignored.forEach(function (g) {
        var d = document.createElement('div');
        d.textContent = '\u2022 ' + g.line + ' (' + stIgnoredReasonText(g.reason) + ')';
        d.style.wordBreak = 'break-word';
        stIgnoredBox.appendChild(d);
      });
      stIgnoredBox.style.display = 'block';
    } else {
      stIgnoredBox.style.display = 'none';
    }

    stParsedBox.style.display = 'block';
    renderStItems();

    stUnknownQueue = stItems.filter(function (it) { return !it.logistic_id; });
    if (stUnknownQueue.length) {
      nextUnknown(); // checkExistingOrders() runs after the queue drains, see nextUnknown()
    } else {
      checkExistingOrders();
    }
  }

  // ---------- New Order / Add to Existing / Revise Existing ----------
  // Runs once every product line is resolved (no more "which product is
  // this?" prompts pending). Only asks the user anything if the customer
  // already has other order(s) on the chosen order_date.
  function checkExistingOrders() {
    stExistingOrders = [];
    stTargetOrder = null;
    stMovementIdByLogistic = {};
    if (!stCustomer.value || !stOrderDate.value) return;

    var qs = new URLSearchParams({ customer_id: stCustomer.value, order_date: stOrderDate.value }).toString();
    fetch('ajax/check_existing_orders.php?' + qs, { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok || !res.data || !res.data.has_existing) return;
        stExistingOrders = res.data.orders || [];
        if (stExistingOrders.length) openStOrderMode();
      })
      .catch(function () { /* silently fall back to New Order behaviour */ });
  }

  function openStOrderMode() {
    stHideError(stOrderModeError);
    show(stOrderModeOverlay);
  }

  btnStModeNew.addEventListener('click', function () {
    stTargetOrder = null;
    stMovementIdByLogistic = {};
    stDriverWarnAck = false;
    hide(stOrderModeOverlay);
  });

  btnStModeUpdate.addEventListener('click', function () { openStOrderPick(); });
  // Which existing order gets merged into is decided by clicking a card in
  // the picker; per-line the merge itself auto-detects add vs revise (same
  // product -> qty replaced, new product -> line added), per the user's
  // 21 Sep 2026 explanation. There is deliberately no separate "Add" vs
  // "Revise" button — the distinction was cosmetic only, decided per line,
  // not per order (simplified 21 Sep 2026).

  // Collapsible order card behaviour, shared by the Customers history and
  // the Update Existing Order picker.
  //   single click : toggle this card; opening it closes its sibling cards
  //   double click : toggle this card only, leave the other cards as they are
  // The single-click action waits a moment so a double click is not also
  // handled as two single clicks.
  // The Invoices accordion animates a fixed max-height measured when it was
  // opened, so a card expanding inside it must trigger a re-measure of the
  // open accordion ancestors — otherwise the extra height is clipped.
  function stRemeasureAncestors(card) {
    if (typeof refreshAncestorHeights === 'function') refreshAncestorHeights(card);
  }

  function stBindCollapsible(card, head) {
    var timer = null;
    card.classList.add('st-collapsible');
    head.classList.add('st-collapsible-head');
    head.setAttribute('tabindex', '0');

    function toggleExclusive() {
      var willOpen = !card.classList.contains('st-open');
      if (willOpen && card.parentNode) {
        Array.prototype.forEach.call(card.parentNode.children, function (sib) {
          if (sib !== card && sib.classList.contains('st-collapsible')) sib.classList.remove('st-open');
        });
      }
      card.classList.toggle('st-open', willOpen);
      stRemeasureAncestors(card);
    }

    head.addEventListener('click', function () {
      if (timer) clearTimeout(timer);
      timer = setTimeout(function () { timer = null; toggleExclusive(); }, 220);
    });
    head.addEventListener('dblclick', function () {
      if (timer) { clearTimeout(timer); timer = null; }
      card.classList.toggle('st-open');
      stRemeasureAncestors(card);
    });
    head.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleExclusive(); }
    });
  }

  function stMakeChevron() {
    var c = document.createElement('i');
    c.className = 'ti ti-chevron-down st-collapsible-chevron';
    return c;
  }

  function stFormatOrderTime(createdAt) {
    // "2026-09-21 14:32:07" -> "14:32"
    if (!createdAt) return '';
    var m = String(createdAt).match(/(\d{2}):(\d{2})/);
    return m ? (m[1] + ':' + m[2]) : String(createdAt);
  }

  function openStOrderPick() {
    hide(stOrderModeOverlay);
    stHideError(stOrderPickError);
    stOrderPickList.innerHTML = '';

    stExistingOrders.forEach(function (ord) {
      var card = document.createElement('div');
      card.className = 'st-order-pick-card';

      var head = document.createElement('div');
      var title = document.createElement('div');
      title.className = 'st-collapsible-title';
      title.textContent = stFormatOrderTime(ord.created_at)
        + ' \u00b7 ' + (ord.driver_name || 'No driver')
        + ' \u00b7 ' + (ord.police_number || 'No police number');
      var selectBtn = document.createElement('button');
      selectBtn.type = 'button';
      selectBtn.className = 'btn btn-secondary';
      selectBtn.textContent = 'Select';
      selectBtn.addEventListener('click', function (e) { e.stopPropagation(); pickStOrder(ord); });
      selectBtn.addEventListener('dblclick', function (e) { e.stopPropagation(); });
      head.appendChild(title);
      head.appendChild(selectBtn);
      head.appendChild(stMakeChevron());
      card.appendChild(head);

      var body = document.createElement('div');
      body.className = 'st-collapsible-body';
      ord.items.forEach(function (it) {
        var line = document.createElement('div');
        line.className = 'st-mov-sub';
        line.textContent = it.activity_name + ': ' + fmtQty(it.qty) + ' ' + (it.unit_label || '');
        body.appendChild(line);
      });
      card.appendChild(body);
      stBindCollapsible(card, head);

      stOrderPickList.appendChild(card);
    });

    show(stOrderPickOverlay);
  }

  btnStOrderPickBack.addEventListener('click', function () {
    hide(stOrderPickOverlay);
    openStOrderMode();
  });

  // Merge the just-parsed message into the picked order:
  //   - product already in the target order -> qty is REPLACED (a revision)
  //   - product not in the target order     -> line is ADDED
  // Driver/police number: use what was just read if non-empty, otherwise
  // keep the target order's own values.
  function pickStOrder(ord) {
    stTargetOrder = ord;
    stMovementIdByLogistic = {};
    stDriverWarnAck = false; // re-warn against this (possibly different) order's own driver/police

    var byLogistic = {}; // logistic_id -> target order item
    ord.items.forEach(function (it) { byLogistic[it.logistic_id] = it; });

    // Lines already in stItems (from the message just read) that match a
    // product already in the target order: mark them for UPDATE.
    stItems.forEach(function (it) {
      if (it.logistic_id && byLogistic[it.logistic_id]) {
        stMovementIdByLogistic[it.logistic_id] = byLogistic[it.logistic_id].movement_id;
      }
    });

    // Target-order lines that the new message did NOT mention: keep them in
    // stItems unchanged (still part of the same order), so the review list
    // shows the full, merged order rather than just the new lines.
    ord.items.forEach(function (it) {
      var already = stItems.some(function (x) { return x.logistic_id === it.logistic_id; });
      if (already) return;
      stItems.push({
        line: it.activity_name,
        qty: parseFloat(it.qty),
        product_text: null,
        logistic_id: it.logistic_id,
        activity_id: null,
        product_name: it.activity_name,
        unit_label: it.unit_label,
        remaining_qty: null,
        stock_source: 'normal'
      });
      stMovementIdByLogistic[it.logistic_id] = it.movement_id;
    });

    if (!stDriver.value.trim() && ord.driver_name) stDriver.value = ord.driver_name;
    if (!stPolice.value.trim() && ord.police_number) stPolice.value = ord.police_number;

    renderStItems();
    hide(stOrderPickOverlay);
  }

  function assignProduct(item, p) {
    item.logistic_id = p.logistic_id;
    item.activity_id = p.activity_id;
    item.product_name = p.activity_name;
    item.unit_label = p.unit_label;
    item.remaining_qty = p.remaining_qty;
    item.stock_source = 'normal'; // product changed — start over on which bucket to take it from
  }

  function renderStItems() {
    // Items changed (added/removed/product reassigned) — the stock-source
    // choices made earlier no longer necessarily apply, ask again next
    // Review Order.
    stStockSourceConfirmed = false;
    stItemList.innerHTML = '';
    stItemEmpty.style.display = stItems.length ? 'none' : 'block';

    stItems.forEach(function (it, idx) {
      var row = document.createElement('div');
      row.className = 'st-item-row';

      var lineEl = document.createElement('div');
      lineEl.className = 'st-item-line';
      lineEl.textContent = it.line;

      var main = document.createElement('div');
      main.className = 'st-item-main';

      var name = document.createElement('div');
      name.className = 'st-item-name' + (it.logistic_id ? '' : ' unresolved');
      name.textContent = it.logistic_id ? it.product_name : 'Product not recognized';

      var qty = document.createElement('input');
      qty.type = 'text';
      qty.setAttribute('inputmode', 'decimal');
      qty.className = 'input st-item-qty';
      qty.placeholder = 'Qty';
      qty.value = (it.qty === null || it.qty === undefined) ? '' : fmtQty(it.qty);
      qty.addEventListener('input', function () {
        qty.value = qty.value.replace(/[^0-9.]/g, '');
        var n = parseNumberInput(qty.value);
        it.qty = isNaN(n) ? null : n;
        stStockSourceConfirmed = false; // qty changed — re-check stock source next Review
      });

      var unit = document.createElement('span');
      unit.className = 'st-item-unit';
      unit.textContent = it.unit_label || '';

      main.appendChild(name);
      main.appendChild(qty);
      main.appendChild(unit);

      if (!it.logistic_id) {
        var chooseBtn = document.createElement('button');
        chooseBtn.type = 'button';
        chooseBtn.className = 'btn btn-secondary st-mini-btn';
        chooseBtn.textContent = 'Choose';
        chooseBtn.addEventListener('click', function () { openProductPicker(it); });
        main.appendChild(chooseBtn);
      }

      var rm = document.createElement('button');
      rm.type = 'button';
      rm.className = 'btn-icon';
      rm.setAttribute('aria-label', 'Remove line');
      rm.style.fontSize = '18px';
      rm.innerHTML = '&times;';
      rm.addEventListener('click', function () {
        stItems.splice(idx, 1);
        renderStItems();
      });
      main.appendChild(rm);

      row.appendChild(lineEl);
      row.appendChild(main);
      stItemList.appendChild(row);
    });
  }

  // ---------- "Which product is this?" ----------
  function nextUnknown() {
    while (stUnknownQueue.length && stUnknownQueue[0].logistic_id) stUnknownQueue.shift();
    if (stUnknownQueue.length) { openProductPicker(stUnknownQueue[0]); return; }
    checkExistingOrders(); // every line is resolved now; safe to try merging
  }

  function openProductPicker(item) {
    stPickerItem = item;
    stHideError(stProductError);
    stProductLine.textContent = 'Line: ' + item.line;

    stProductSelect.innerHTML = '<option value="">-- select product --</option>';
    stProducts.forEach(function (p) {
      var opt = document.createElement('option');
      opt.value = p.logistic_id;
      opt.textContent = p.activity_name + (p.remaining_qty === null || p.remaining_qty === undefined
        ? '' : ' \u2014 ' + fmtQty(p.remaining_qty) + ' ' + (p.unit_label || '') + ' left');
      stProductSelect.appendChild(opt);
    });

    // Only a real wording can be remembered (a line like "30 dus" has none).
    stProductRememberBox.style.display = item.product_text ? 'block' : 'none';
    stProductRemember.checked = true;
    stProductWording.textContent = item.product_text || '';
    show(stProductOverlay);
  }

  document.getElementById('btnStProductSkip').addEventListener('click', function () {
    hide(stProductOverlay);
    if (stUnknownQueue.length && stUnknownQueue[0] === stPickerItem) stUnknownQueue.shift();
    stPickerItem = null;
    renderStItems();
    nextUnknown();
  });

  btnStProductSave.addEventListener('click', function () {
    stHideError(stProductError);
    var item = stPickerItem;
    if (!item) return;

    var lid = stProductSelect.value;
    if (!lid) { stShowError(stProductError, 'Select a product.'); return; }
    var p = stProducts.filter(function (x) { return String(x.logistic_id) === lid; })[0];
    if (!p) { stShowError(stProductError, 'Product was not found.'); return; }

    var remember = !!item.product_text && stProductRemember.checked;

    function apply() {
      var wording = item.product_text;
      assignProduct(item, p);
      if (remember) {
        // Same wording elsewhere in this message -> same product.
        stItems.forEach(function (o) {
          if (!o.logistic_id && o.product_text === wording) assignProduct(o, p);
        });
      }
      hide(stProductOverlay);
      stPickerItem = null;
      renderStItems();
      nextUnknown();
    }

    if (!remember) { apply(); return; }

    btnStProductSave.disabled = true;
    stPost('ajax/save_order_alias.php', { logistic_id: p.logistic_id, alias_text: item.product_text })
      .then(function (res) {
        btnStProductSave.disabled = false;
        if (!res.ok) { stShowError(stProductError, res.message || 'Could not save the wording.'); return; }
        apply();
      })
      .catch(function () {
        btnStProductSave.disabled = false;
        stShowError(stProductError, 'Connection error.');
      });
  });

  // ---------- Review -> (Set Price) -> Confirm -> Save ----------
  function stBuildPayload(dryRun) {
    if (!stCustomer.value) { stShowError(stReviewError, 'Select a customer.'); return null; }
    if (!stItems.length) { stShowError(stReviewError, 'There are no product lines in this order.'); return null; }

    var items = [];
    for (var i = 0; i < stItems.length; i++) {
      var it = stItems[i];
      if (!it.logistic_id) {
        stShowError(stReviewError, 'Choose a product for every line, or remove the line.');
        return null;
      }
      if (!it.qty || it.qty <= 0) {
        stShowError(stReviewError, 'Enter a quantity for every line.');
        return null;
      }
      items.push({ logistic_id: it.logistic_id, qty: it.qty, stock_source: it.stock_source || 'normal' });
    }
    if (!stOrderDate.value) { stShowError(stReviewError, 'Select the order date.'); return null; }

    var payload = {
      customer_id: stCustomer.value,
      order_date: stOrderDate.value,
      driver_name: stDriver.value.trim().toUpperCase(),
      police_number: stPolice.value.trim().toUpperCase(),
      items: JSON.stringify(items),
      new_prices: JSON.stringify(stNewPrices),
      dry_run: dryRun ? '1' : '0'
    };
    if (stTargetOrder) {
      payload.movement_ids = JSON.stringify(stMovementIdByLogistic);
    } else {
      // Only meaningful for a plain New Order — Update Existing Order merges
      // into an order that's already tied to a specific invoice.
      payload.force_new_invoice = stForceNewInvoice.checked ? '1' : '0';
    }
    return payload;
  }

  // Update Existing Order uses update_order.php (merges into the picked
  // order); a plain New Order keeps using create_order.php.
  function stOrderEndpoint() {
    return stTargetOrder ? 'ajax/update_order.php' : 'ajax/create_order.php';
  }

  // True when there's a target order AND the driver name and/or police
  // number currently on the form differs from that order's own value.
  // Compared the same way stBuildPayload() normalizes them (trimmed,
  // uppercased) so a case-only difference doesn't falsely trigger it.
  function stDriverPoliceChanged() {
    if (!stTargetOrder) return false;
    var newDriver = stDriver.value.trim().toUpperCase();
    var newPolice = stPolice.value.trim().toUpperCase();
    var oldDriver = (stTargetOrder.driver_name || '').trim().toUpperCase();
    var oldPolice = (stTargetOrder.police_number || '').trim().toUpperCase();
    return (newDriver !== oldDriver) || (newPolice !== oldPolice);
  }

  function openStDriverWarn(order) {
    stPendingConfirmOrder = order;
    stDriverWarnBody.innerHTML = '';
    var oldDriver = stTargetOrder.driver_name || '-';
    var oldPolice = stTargetOrder.police_number || '-';
    var newDriver = stDriver.value.trim().toUpperCase() || '-';
    var newPolice = stPolice.value.trim().toUpperCase() || '-';
    stAddRow(stDriverWarnBody, 'Driver', oldDriver + ' \u2192 ' + newDriver);
    stAddRow(stDriverWarnBody, 'Police Number', oldPolice + ' \u2192 ' + newPolice);
    show(stDriverWarnOverlay);
  }

  btnStDriverWarnCancel.addEventListener('click', function () {
    stPendingConfirmOrder = null;
    hide(stDriverWarnOverlay);
  });

  btnStDriverWarnOk.addEventListener('click', function () {
    stDriverWarnAck = true;
    hide(stDriverWarnOverlay);
    if (stPendingConfirmOrder) { showStConfirm(stPendingConfirmOrder); stPendingConfirmOrder = null; }
  });

  function stOrderHasDefectiveOptions(order) {
    return (order.items || []).some(function (ln) {
      return (ln.defective_qty || 0) > 0.0001;
    });
  }

  function stReview() {
    stHideError(stReviewError);
    stSuccessBox.style.display = 'none';
    var payload = stBuildPayload(true);
    if (!payload) return;

    btnStReview.disabled = true;
    stPost(stOrderEndpoint(), payload)
      .then(function (res) {
        btnStReview.disabled = false;
        if (res.ok) {
          if (!stStockSourceConfirmed && stOrderHasDefectiveOptions(res.order)) {
            openStStockSource(res.order);
            return;
          }
          if (!stDriverWarnAck && stDriverPoliceChanged()) { openStDriverWarn(res.order); return; }
          showStConfirm(res.order);
          return;
        }
        if (res.code === 'missing_prices') { openStPrice(res.missing || []); return; }
        stShowError(stReviewError, res.message || 'Could not review the order.');
      })
      .catch(function () {
        btnStReview.disabled = false;
        stShowError(stReviewError, 'Connection error.');
      });
  }

  btnStReview.addEventListener('click', stReview);

  // ---------- Stock Source (normal vs defective), only asked when at least
  // one line has defective stock on hand — see "Kendala #1 & #2" in
  // PROJECT_NOTES.md, 22 Sep 2026. ----------
  function openStStockSource(order) {
    stHideError(stStockSourceError);
    stStockSourceRows.innerHTML = '';

    (order.items || []).forEach(function (ln) {
      if (!(ln.defective_qty > 0.0001)) return; // no defective stock for this product — don't even offer it

      var current = 'normal';
      var it = stItems.filter(function (x) { return x.logistic_id === ln.logistic_id; })[0];
      if (it && it.stock_source === 'defective') current = 'defective';

      var g = document.createElement('div');
      g.className = 'form-group';
      g.setAttribute('data-lid', ln.logistic_id);

      var label = document.createElement('div');
      label.className = 'label';
      label.textContent = ln.product_name + ' \u2014 ' + fmtQty(ln.qty) + ' ' + (ln.unit_label || '');
      g.appendChild(label);

      var name = 'stss_' + ln.logistic_id;
      [
        { value: 'normal', text: 'Normal stock' },
        { value: 'defective', text: 'Defective stock (' + fmtQty(ln.defective_qty) + ' ' + (ln.unit_label || '') + ' left)' }
      ].forEach(function (opt) {
        var optLabel = document.createElement('label');
        optLabel.style.display = 'flex';
        optLabel.style.alignItems = 'center';
        optLabel.style.gap = 'var(--space-2)';
        optLabel.style.fontSize = 'var(--text-sm)';
        optLabel.style.color = 'var(--text-secondary)';
        optLabel.style.marginTop = 'var(--space-1)';

        var radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = name;
        radio.value = opt.value;
        radio.checked = current === opt.value;

        optLabel.appendChild(radio);
        optLabel.appendChild(document.createTextNode(' ' + opt.text));
        g.appendChild(optLabel);
      });

      stStockSourceRows.appendChild(g);
    });

    show(stStockSourceOverlay);
  }

  btnStStockSourceCancel.addEventListener('click', function () {
    hide(stStockSourceOverlay);
  });

  btnStStockSourceContinue.addEventListener('click', function () {
    stHideError(stStockSourceError);
    var groups = stStockSourceRows.querySelectorAll('[data-lid]');
    for (var i = 0; i < groups.length; i++) {
      var lid = groups[i].getAttribute('data-lid');
      var checked = groups[i].querySelector('input[type=radio]:checked');
      var chosen = checked ? checked.value : 'normal';
      var it = stItems.filter(function (x) { return String(x.logistic_id) === String(lid); })[0];
      if (it) it.stock_source = chosen;
    }
    stStockSourceConfirmed = true;
    hide(stStockSourceOverlay);
    stReview(); // ask the server again, now with the chosen bucket(s)
  });

  // --- Set Price ---
  function openStPrice(missing) {
    stPriceMissing = missing;
    stHideError(stPriceError);
    stPriceIntro.textContent = 'No price is set for the products below on '
      + formatPriceDate(stOrderDate.value)
      + '. The price you enter is saved for this customer, effective that date.';
    stPriceRows.innerHTML = '';

    missing.forEach(function (m) {
      var g = document.createElement('div');
      g.className = 'form-group';

      var label = document.createElement('div');
      label.className = 'label';
      label.textContent = m.product_name + ' (per ' + (m.unit_label || 'unit') + ')'
        + (m.stock_source === 'defective' ? ' \u2014 defective stock' : '');
      g.appendChild(label);

      // Defective lines always need a fresh price (never pulled from
      // history — see create_order.php), but we still show the last price
      // this product's defective stock actually sold for, to any customer,
      // as a non-binding suggestion. Prefilled into the input so the staff
      // can just confirm it, but it stays fully editable/overridable.
      if (m.stock_source === 'defective') {
        var hint = document.createElement('div');
        hint.className = 'empty-sub';
        hint.style.marginBottom = 'var(--space-1)';
        if (m.suggested_price) {
          hint.textContent = 'Last given: ' + formatIDR(m.suggested_price)
            + (m.suggested_customer_name ? ' to ' + m.suggested_customer_name : '')
            + (m.suggested_price_date ? ' on ' + formatPriceDate(m.suggested_price_date) : '')
            + '. Confirm or change it below.';
        } else {
          hint.textContent = 'No previous defective-stock price for this product yet.';
        }
        g.appendChild(hint);
      }

      var inp = document.createElement('input');
      inp.type = 'text';
      inp.setAttribute('inputmode', 'decimal');
      inp.className = 'input input-number-comma';
      inp.placeholder = 'Price';
      inp.setAttribute('data-lid', m.logistic_id);
      if (stNewPrices[m.logistic_id]) {
        inp.value = formatNumberInput(String(stNewPrices[m.logistic_id]));
      } else if (m.stock_source === 'defective' && m.suggested_price) {
        inp.value = formatNumberInput(fmtQty(m.suggested_price));
      }
      initNumberCommaInput(inp);

      g.appendChild(inp);
      stPriceRows.appendChild(g);
    });
    show(stPriceOverlay);
  }

  document.getElementById('btnStPriceCancel').addEventListener('click', function () {
    hide(stPriceOverlay);
  });

  document.getElementById('btnStPriceContinue').addEventListener('click', function () {
    stHideError(stPriceError);
    var entered = {};
    var inputs = stPriceRows.querySelectorAll('input[data-lid]');
    for (var i = 0; i < inputs.length; i++) {
      var n = parseNumberInput(inputs[i].value);
      if (isNaN(n) || n <= 0) {
        stShowError(stPriceError, 'Enter a price above zero for every product.');
        return;
      }
      entered[inputs[i].getAttribute('data-lid')] = n;
    }
    Object.keys(entered).forEach(function (k) { stNewPrices[k] = entered[k]; });
    hide(stPriceOverlay);
    stReview(); // ask the server again, now with the prices
  });

  // --- Confirm ---
  function stAddRow(parent, label, value) {
    var row = document.createElement('div');
    row.className = 'accordion-row';
    var l = document.createElement('div');
    l.className = 'accordion-row-label';
    l.textContent = label;
    var v = document.createElement('div');
    v.className = 'accordion-row-value st-value';
    v.textContent = value;
    row.appendChild(l);
    row.appendChild(v);
    parent.appendChild(row);
  }

  function showStConfirm(order) {
    stHideError(stConfirmError);
    stConfirmBody.innerHTML = '';

    stAddRow(stConfirmBody, 'Customer', order.customer.name);
    stAddRow(stConfirmBody, 'Order Date', formatPriceDate(order.order_date));
    stAddRow(stConfirmBody, 'Driver', order.driver_name || '-');
    stAddRow(stConfirmBody, 'Police Number', order.police_number || '-');
    stAddRow(stConfirmBody, 'Invoice', order.invoice.number + (order.invoice.is_new ? ' (new)' : ''));

    var lbl = document.createElement('div');
    lbl.className = 'st-section-label';
    lbl.textContent = 'Products';
    stConfirmBody.appendChild(lbl);

    order.items.forEach(function (ln) {
      var box = document.createElement('div');
      box.className = 'st-mov';

      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = ln.product_name + (ln.mode === 'updated' ? ' (revised)' : ln.mode === 'added' ? ' (added)' : '');
      var tot = document.createElement('div');
      tot.textContent = formatIDR(ln.total_price);
      top.appendChild(nm);
      top.appendChild(tot);

      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      var qtyText = ln.mode === 'updated'
        ? (fmtQty(ln.qty_before) + ' \u2192 ' + fmtQty(ln.qty) + ' ' + (ln.unit_label || ''))
        : (fmtQty(ln.qty) + ' ' + (ln.unit_label || ''));
      sub.textContent = qtyText + ' \u00d7 ' + formatIDR(ln.price)
        + ' \u00b7 ' + (ln.price_source === 'new'
          ? 'new price, saved for this customer'
          : ln.price_source === 'defective_manual'
            ? 'entered for this defective sale'
            : 'price of ' + formatPriceDate(ln.price_date))
        + ' \u00b7 stock ' + fmtQty(ln.remaining_before) + ' \u2192 ' + fmtQty(ln.remaining_after)
        + (ln.stock_source === 'defective' ? ' \u00b7 defective stock' : '');

      box.appendChild(top);
      box.appendChild(sub);
      stConfirmBody.appendChild(box);
    });

    var sep = document.createElement('div');
    sep.className = 'st-section-label';
    sep.textContent = 'Total';
    stConfirmBody.appendChild(sep);
    stAddRow(stConfirmBody, order.mode === 'update' ? 'Net Change' : 'This Order', formatIDR(order.grand_total));
    stAddRow(stConfirmBody, 'Invoice After', formatIDR(order.invoice.total_after));

    // Only present from create_order.php (not update_order.php) — credit the
    // customer already has automatically covers as much of this invoice as
    // possible, see create_order.php's header comment.
    if (order.invoice.credit_applied > 0.0001) {
      stAddRow(stConfirmBody, 'Covered by Credit Balance', '-' + formatIDR(order.invoice.credit_applied));
      stAddRow(stConfirmBody, 'Paid After', formatIDR(order.invoice.paid_after)
        + (order.invoice.paid_after >= order.invoice.total_after - 0.01 ? ' (fully paid)' : ''));
    }

    show(stConfirmOverlay);
  }

  document.getElementById('btnStConfirmCancel').addEventListener('click', function () {
    hide(stConfirmOverlay);
  });

  btnStConfirmSave.addEventListener('click', function () {
    if (stSaving) return;
    stHideError(stConfirmError);
    var payload = stBuildPayload(false);
    if (!payload) { hide(stConfirmOverlay); return; }

    stSaving = true;
    btnStConfirmSave.disabled = true;
    stPost(stOrderEndpoint(), payload)
      .then(function (res) {
        stSaving = false;
        btnStConfirmSave.disabled = false;
        if (!res.ok) {
          if (res.code === 'missing_prices') { hide(stConfirmOverlay); openStPrice(res.missing || []); return; }
          stShowError(stConfirmError, res.message || 'Failed to save the order.');
          return;
        }
        var o = res.order;
        var summary = (o.mode === 'update' ? 'Order updated \u2014 ' : 'Order saved \u2014 ') + o.customer.name
          + ' \u00b7 Invoice ' + o.invoice.number
          + ' \u00b7 ' + (o.mode === 'update' ? 'net change ' : '') + formatIDR(o.grand_total);
        resetSalesForm(); // also closes the fly windows
        stSuccessBox.textContent = summary;
        stSuccessBox.style.display = 'block';
        loadStCustomers();
      })
      .catch(function () {
        stSaving = false;
        btnStConfirmSave.disabled = false;
        stShowError(stConfirmError, 'Connection error.');
      });
  });

  // ==========================================================
  // Sales Transaction — Booking (DP). Customer pays up front for qty of
  // specific products; stock is RESERVED immediately but nothing is
  // dispatched yet — see the big comment at the top of ajax/create_booking.php
  // for exactly what that does and does not touch. Deliberately a plain
  // manual form (pick product + qty, Add), NOT the WhatsApp-paste flow New
  // Order uses — this tab is meant to just record what was booked and how
  // much DP came in. Releasing the reserved stock later is a separate
  // feature, not built yet.
  // Endpoint: create_booking.php (dry_run=1 preview -> dry_run=0 save).
  // Product list + prices reuse the same plumbing as Itemized Pricing
  // (loadPriceableProducts) and New Order (stPost, stShowError, stHideError,
  // stAddRow, fmtQty, formatPriceDate, formatIDR) — nothing new there.
  // ==========================================================
  var bkCustomer      = document.getElementById('bkCustomer');
  var bkDate          = document.getElementById('bkDate');
  var bkProductSelect = document.getElementById('bkProductSelect');
  var bkQtyInput       = document.getElementById('bkQtyInput');
  var btnBkAddItem     = document.getElementById('btnBkAddItem');
  var bkAddError       = document.getElementById('bkAddError');
  var bkItemList        = document.getElementById('bkItemList');
  var bkItemEmpty       = document.getElementById('bkItemEmpty');
  var bkReviewError     = document.getElementById('bkReviewError');
  var btnBkReview       = document.getElementById('btnBkReview');
  var bkSuccessBox      = document.getElementById('bkSuccessBox');

  var bkPriceIntro = document.getElementById('bkPriceIntro');
  var bkPriceRows  = document.getElementById('bkPriceRows');
  var bkPriceError = document.getElementById('bkPriceError');

  var bkConfirmBody    = document.getElementById('bkConfirmBody');
  var bkConfirmError   = document.getElementById('bkConfirmError');
  var btnBkConfirmSave = document.getElementById('btnBkConfirmSave');

  var bkApplyCreditIntro    = document.getElementById('bkApplyCreditIntro');
  var bkApplyCreditAmountEl = document.getElementById('bkApplyCreditAmount');
  var bkApplyCreditCap      = document.getElementById('bkApplyCreditCap');
  var bkApplyCreditError    = document.getElementById('bkApplyCreditError');
  var btnBkApplyCreditSkip     = document.getElementById('btnBkApplyCreditSkip');
  var btnBkApplyCreditContinue = document.getElementById('btnBkApplyCreditContinue');
  initNumberCommaInput(bkApplyCreditAmountEl);

  initNumberCommaInput(bkQtyInput);

  var bkItems      = []; // [{logistic_id, product_name, unit_label, qty}]
  var bkNewPrices  = {}; // logistic_id -> price typed in the Set Price window
  var bkPriceMissing = [];
  var bkSaving = false;
  // How much credit_balance to apply, chosen in the Apply Credit fly window
  // (0 = none / customer has no credit_balance / user chose Skip). Carried
  // from bkReview()'s preview through to the final create_booking.php save.
  var bkApplyCreditAmount = 0;
  var bkApplyCreditCapValue = 0; // max the user is allowed to type, this review
  var bkPendingBookingPreview = null; // the booking{} from the dry_run that triggered the Apply Credit prompt

  function resetBookingForm() {
    bkCustomer.value = '';
    bkDate.value = todayISO();
    bkItems = [];
    bkNewPrices = {};
    bkPriceMissing = [];
    bkSaving = false;
    bkApplyCreditAmount = 0;
    bkApplyCreditCapValue = 0;
    bkPendingBookingPreview = null;
    bkProductSelect.value = '';
    bkQtyInput.value = '';
    btnBkReview.disabled = false;
    btnBkConfirmSave.disabled = false;
    renderBkItems();
    stHideError(bkAddError);
    stHideError(bkReviewError);
    stHideError(bkConfirmError);
    stHideError(bkPriceError);
    stHideError(bkApplyCreditError);
    bkSuccessBox.style.display = 'none';
    hide(bkPriceOverlay);
    hide(bkApplyCreditOverlay);
    hide(bkConfirmOverlay);
  }

  // A price typed for one customer must never leak into another customer's booking.
  bkCustomer.addEventListener('change', function () { bkNewPrices = {}; });

  function populateBkProducts() {
    loadPriceableProducts(function (products) {
      var keep = bkProductSelect.value;
      bkProductSelect.innerHTML = '<option value="">-- select product --</option>';
      products.forEach(function (p) {
        var opt = document.createElement('option');
        opt.value = p.logistic_id;
        opt.textContent = p.activity_name;
        opt.setAttribute('data-unit', p.primary_unit_label || '');
        bkProductSelect.appendChild(opt);
      });
      bkProductSelect.value = keep;
    });
  }

  function renderBkItems() {
    bkItemList.innerHTML = '';
    bkItemEmpty.style.display = bkItems.length ? 'none' : 'block';
    bkItems.forEach(function (it, idx) {
      var box = document.createElement('div');
      box.className = 'st-mov';

      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = it.product_name;
      var qtyEl = document.createElement('div');
      qtyEl.textContent = fmtQty(it.qty) + ' ' + (it.unit_label || '');
      top.appendChild(nm);
      top.appendChild(qtyEl);

      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      var rm = document.createElement('a');
      rm.href = '#';
      rm.textContent = 'Remove';
      rm.style.color = 'var(--danger)';
      rm.addEventListener('click', function (e) {
        e.preventDefault();
        bkItems.splice(idx, 1);
        renderBkItems();
      });
      sub.appendChild(rm);

      box.appendChild(top);
      box.appendChild(sub);
      bkItemList.appendChild(box);
    });
  }

  btnBkAddItem.addEventListener('click', function () {
    stHideError(bkAddError);
    var lid = bkProductSelect.value;
    if (!lid) { stShowError(bkAddError, 'Select a product first.'); return; }
    var qty = parseNumberInput(bkQtyInput.value);
    if (isNaN(qty) || qty <= 0) { stShowError(bkAddError, 'Enter a quantity above zero.'); return; }
    var opt = bkProductSelect.selectedOptions[0];

    var existing = bkItems.filter(function (x) { return String(x.logistic_id) === String(lid); })[0];
    if (existing) {
      existing.qty = Math.round((existing.qty + qty) * 100) / 100;
    } else {
      bkItems.push({
        logistic_id: parseInt(lid, 10),
        product_name: opt.textContent,
        unit_label: opt.getAttribute('data-unit') || '',
        qty: qty
      });
    }
    bkProductSelect.value = '';
    bkQtyInput.value = '';
    renderBkItems();
  });

  function bkBuildPayload(dryRun) {
    stHideError(bkReviewError);
    if (!bkCustomer.value) { stShowError(bkReviewError, 'Select a customer first.'); return null; }
    if (!bkDate.value) { stShowError(bkReviewError, 'Booking date is required.'); return null; }
    if (!bkItems.length) { stShowError(bkReviewError, 'Add at least one product.'); return null; }

    var items = bkItems.map(function (it) {
      return { logistic_id: it.logistic_id, qty: it.qty, stock_source: 'normal' };
    });

    return {
      customer_id: bkCustomer.value,
      booking_date: bkDate.value,
      items: JSON.stringify(items),
      new_prices: JSON.stringify(bkNewPrices),
      // Only sent on the real save — the dry_run preview that drives the
      // Apply Credit prompt itself doesn't need it (and mustn't apply
      // anything before the user confirms). bkApplyCreditAmount is 0 unless
      // the user actually chose an amount in that fly window.
      apply_credit_amount: dryRun ? '0' : String(bkApplyCreditAmount || 0),
      dry_run: dryRun ? '1' : '0'
    };
  }

  function bkReview() {
    var payload = bkBuildPayload(true);
    if (!payload) return;

    btnBkReview.disabled = true;
    stPost('ajax/create_booking.php', payload)
      .then(function (res) {
        btnBkReview.disabled = false;
        if (res.ok) {
          var b = res.booking;
          // Reset any previously chosen amount every time a fresh preview
          // comes back (items/prices may have changed since) — re-decide
          // whether to show the prompt from this preview's own numbers.
          bkApplyCreditAmount = 0;
          if (b.customer && b.customer.credit_balance > 0.0001) {
            openBkApplyCredit(b);
          } else {
            showBkConfirm(b);
          }
          return;
        }
        if (res.code === 'missing_prices') { openBkPrice(res.missing || []); return; }
        stShowError(bkReviewError, res.message || 'Could not review the booking.');
      })
      .catch(function () {
        btnBkReview.disabled = false;
        stShowError(bkReviewError, 'Connection error.');
      });
  }
  btnBkReview.addEventListener('click', bkReview);

  // --- Apply Credit prompt (only shown when the customer has
  //     credit_balance > 0) --------------------------------------------
  function openBkApplyCredit(b) {
    bkPendingBookingPreview = b;
    stHideError(bkApplyCreditError);
    // Never more than what's actually owed on this booking, never more than
    // the customer actually has \u2014 same cap the server re-applies on save.
    bkApplyCreditCapValue = Math.min(b.customer.credit_balance, b.grand_total);
    bkApplyCreditIntro.textContent = b.customer.name + ' has ' + formatIDR(b.customer.credit_balance)
      + ' in credit balance. Apply some of it to this booking\u2019s invoice now?';
    bkApplyCreditCap.textContent = 'Maximum for this booking: ' + formatIDR(bkApplyCreditCapValue);
    // Default = the full cap (user can lower it, or Skip for none).
    bkApplyCreditAmountEl.value = formatNumberInput(String(bkApplyCreditCapValue));
    show(bkApplyCreditOverlay);
  }

  btnBkApplyCreditSkip.addEventListener('click', function () {
    bkApplyCreditAmount = 0;
    hide(bkApplyCreditOverlay);
    if (bkPendingBookingPreview) { showBkConfirm(bkPendingBookingPreview); }
  });

  btnBkApplyCreditContinue.addEventListener('click', function () {
    stHideError(bkApplyCreditError);
    var n = parseNumberInput(bkApplyCreditAmountEl.value);
    if (bkApplyCreditAmountEl.value.trim() === '' || isNaN(n)) { n = 0; }
    if (n < 0) {
      stShowError(bkApplyCreditError, 'Amount cannot be negative.');
      return;
    }
    if (n > bkApplyCreditCapValue + 0.01) {
      stShowError(bkApplyCreditError, 'Amount cannot exceed ' + formatIDR(bkApplyCreditCapValue) + '.');
      return;
    }
    bkApplyCreditAmount = n;
    hide(bkApplyCreditOverlay);
    if (bkPendingBookingPreview) {
      // Re-derive what Confirm Booking should show with this amount applied
      // \u2014 the preview came from the server with apply_credit_amount=0 (see
      // bkBuildPayload), so paid_after/invoice status there don't yet
      // reflect this choice. Patch them locally for display; the real,
      // authoritative numbers come back from the server on the actual save.
      var b = bkPendingBookingPreview;
      b.invoice.paid_after = Math.round((b.invoice.paid_before + bkApplyCreditAmount) * 100) / 100;
      b.credit_applied = {
        amount: bkApplyCreditAmount,
        max_applicable: bkApplyCreditCapValue,
        balance_before: b.customer.credit_balance,
        balance_after: Math.round((b.customer.credit_balance - bkApplyCreditAmount) * 100) / 100
      };
      showBkConfirm(b);
    }
  });

  // --- Set Price (same pattern as New Order's stPriceOverlay) ---
  function openBkPrice(missing) {
    bkPriceMissing = missing;
    stHideError(bkPriceError);
    bkPriceIntro.textContent = 'No price is set for the products below on '
      + formatPriceDate(bkDate.value)
      + '. The price you enter is saved for this customer, effective that date.';
    bkPriceRows.innerHTML = '';

    missing.forEach(function (m) {
      var g = document.createElement('div');
      g.className = 'form-group';

      var label = document.createElement('div');
      label.className = 'label';
      label.textContent = m.product_name + ' (per ' + (m.unit_label || 'unit') + ')';
      g.appendChild(label);

      var inp = document.createElement('input');
      inp.type = 'text';
      inp.setAttribute('inputmode', 'decimal');
      inp.className = 'input input-number-comma';
      inp.placeholder = 'Price';
      inp.setAttribute('data-lid', m.logistic_id);
      if (bkNewPrices[m.logistic_id]) {
        inp.value = formatNumberInput(String(bkNewPrices[m.logistic_id]));
      }
      initNumberCommaInput(inp);

      g.appendChild(inp);
      bkPriceRows.appendChild(g);
    });
    show(bkPriceOverlay);
  }

  document.getElementById('btnBkPriceCancel').addEventListener('click', function () {
    hide(bkPriceOverlay);
  });

  document.getElementById('btnBkPriceContinue').addEventListener('click', function () {
    stHideError(bkPriceError);
    var entered = {};
    var inputs = bkPriceRows.querySelectorAll('input[data-lid]');
    for (var i = 0; i < inputs.length; i++) {
      var n = parseNumberInput(inputs[i].value);
      if (isNaN(n) || n <= 0) {
        stShowError(bkPriceError, 'Enter a price above zero for every product.');
        return;
      }
      entered[inputs[i].getAttribute('data-lid')] = n;
    }
    Object.keys(entered).forEach(function (k) { bkNewPrices[k] = entered[k]; });
    hide(bkPriceOverlay);
    bkReview(); // ask the server again, now with the prices
  });

  // --- Confirm ---
  function showBkConfirm(b) {
    stHideError(bkConfirmError);
    bkConfirmBody.innerHTML = '';

    stAddRow(bkConfirmBody, 'Customer', b.customer.name);
    stAddRow(bkConfirmBody, 'Booking Date', formatPriceDate(b.booking_date));
    stAddRow(bkConfirmBody, 'Invoice', b.invoice.number + (b.invoice.is_new ? ' (new)' : ''));

    var lbl = document.createElement('div');
    lbl.className = 'st-section-label';
    lbl.textContent = 'Products (reserved, not yet released)';
    bkConfirmBody.appendChild(lbl);

    b.items.forEach(function (ln) {
      var box = document.createElement('div');
      box.className = 'st-mov';

      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = ln.product_name;
      var tot = document.createElement('div');
      tot.textContent = formatIDR(ln.total_price);
      top.appendChild(nm);
      top.appendChild(tot);

      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      sub.textContent = fmtQty(ln.qty) + ' ' + (ln.unit_label || '') + ' \u00d7 ' + formatIDR(ln.price)
        + ' \u00b7 ' + (ln.price_source === 'new' ? 'new price, saved for this customer' : 'price of ' + formatPriceDate(ln.price_date))
        + ' \u00b7 stock ' + fmtQty(ln.remaining_before) + ' \u2192 ' + fmtQty(ln.remaining_after) + ' (reserved)';

      box.appendChild(top);
      box.appendChild(sub);
      bkConfirmBody.appendChild(box);
    });

    var sep = document.createElement('div');
    sep.className = 'st-section-label';
    sep.textContent = 'Total';
    bkConfirmBody.appendChild(sep);
    stAddRow(bkConfirmBody, 'Booking Total', formatIDR(b.grand_total));
    stAddRow(bkConfirmBody, 'Invoice After', formatIDR(b.invoice.total_after));

    // Only present when the Apply Credit prompt was shown and the user
    // chose an amount above 0 (see openBkApplyCredit / btnBkApplyCreditContinue).
    if (b.credit_applied && b.credit_applied.amount > 0.0001) {
      stAddRow(bkConfirmBody, 'Credit Applied', '-' + formatIDR(b.credit_applied.amount));
      stAddRow(bkConfirmBody, 'Paid After', formatIDR(b.invoice.paid_after));
      stAddRow(bkConfirmBody, 'Remaining Credit Balance', formatIDR(b.credit_applied.balance_after));
    }

    show(bkConfirmOverlay);
  }

  document.getElementById('btnBkConfirmCancel').addEventListener('click', function () {
    hide(bkConfirmOverlay);
  });

  btnBkConfirmSave.addEventListener('click', function () {
    if (bkSaving) return;
    stHideError(bkConfirmError);
    var payload = bkBuildPayload(false);
    if (!payload) { hide(bkConfirmOverlay); return; }

    bkSaving = true;
    btnBkConfirmSave.disabled = true;
    stPost('ajax/create_booking.php', payload)
      .then(function (res) {
        bkSaving = false;
        btnBkConfirmSave.disabled = false;
        if (!res.ok) {
          if (res.code === 'missing_prices') { hide(bkConfirmOverlay); openBkPrice(res.missing || []); return; }
          stShowError(bkConfirmError, res.message || 'Failed to save the booking.');
          return;
        }
        var b = res.booking;
        var summary = 'Booking saved \u2014 ' + b.customer.name
          + ' \u00b7 Invoice ' + b.invoice.number
          + ' \u00b7 total ' + formatIDR(b.grand_total)
          + (b.credit_applied && b.credit_applied.amount > 0.0001
              ? ' \u00b7 ' + formatIDR(b.credit_applied.amount) + ' credit applied'
              : '')
          + '. Open the Customers tab to add a DP payment on this invoice.';
        resetBookingForm(); // also closes the fly windows
        bkSuccessBox.textContent = summary;
        bkSuccessBox.style.display = 'block';
        loadStCustomers();
      })
      .catch(function () {
        bkSaving = false;
        btnBkConfirmSave.disabled = false;
        stShowError(bkConfirmError, 'Connection error.');
      });
  });

  // ==========================================================
  // Booking cards in the Customers tab ("Active Bookings") + Release.
  // bk = one entry from list_customer_bookings.php (id, booking_date, status,
  // invoice_id, invoice_number, invoice_total_amount, invoice_paid_amount,
  // items[]). Only 'active' bookings are passed in here (filtered in
  // loadStCustomerDetailInto) — nothing left to release on a completed one.
  // ==========================================================
  var bkReleaseIntro  = document.getElementById('bkReleaseIntro');
  var bkReleaseRows   = document.getElementById('bkReleaseRows');
  var bkReleaseDate   = document.getElementById('bkReleaseDate');
  var bkReleaseDriver = document.getElementById('bkReleaseDriver');
  var bkReleasePolice = document.getElementById('bkReleasePolice');
  var bkReleaseError  = document.getElementById('bkReleaseError');

  var bkReleaseConfirmBody  = document.getElementById('bkReleaseConfirmBody');
  var bkReleaseConfirmError = document.getElementById('bkReleaseConfirmError');
  var btnBkReleaseConfirmSave = document.getElementById('btnBkReleaseConfirmSave');

  var bkReleaseBookingId = null;
  var bkReleaseCustomerId = null;
  var bkReleaseSaving = false;

  function buildBkBookingCard(bk, customer) {
    var box = document.createElement('div');
    box.className = 'st-mov';

    var top = document.createElement('div');
    top.className = 'st-mov-top';
    var left = document.createElement('div');
    left.textContent = formatPriceDate(bk.booking_date) + ' \u00b7 ' + bk.invoice_number;
    var btnWrap = document.createElement('div');
    btnWrap.style.display = 'flex';
    btnWrap.style.gap = 'var(--space-2)';

    var payBtn = document.createElement('button');
    payBtn.type = 'button';
    payBtn.className = 'btn btn-secondary st-mini-btn';
    payBtn.textContent = '+ Add Payment';
    payBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      openPayCaptureView({
        id: bk.invoice_id,
        invoice_number: bk.invoice_number,
        total_amount: bk.invoice_total_amount,
        paid_amount: bk.invoice_paid_amount,
        // Only .length of this is ever read (see recalcPayCapNotes) — a
        // same-length placeholder array is enough to get "First/Second/..."
        // right without fetching every payment's full detail here.
        payments: new Array(bk.invoice_payment_count || 0)
      }, customer);
    });
    btnWrap.appendChild(payBtn);

    var hasRemaining = bk.items.some(function (it) { return it.qty_remaining > 0.0001; });
    if (hasRemaining) {
      var relBtn = document.createElement('button');
      relBtn.type = 'button';
      relBtn.className = 'btn btn-primary st-mini-btn';
      relBtn.textContent = 'Release';
      relBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openBkRelease(bk, customer);
      });
      btnWrap.appendChild(relBtn);

      var editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.className = 'btn btn-secondary st-mini-btn';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openBkEdit(bk, customer);
      });
      btnWrap.appendChild(editBtn);

      var cancelBtn = document.createElement('button');
      cancelBtn.type = 'button';
      cancelBtn.className = 'btn btn-danger st-mini-btn';
      cancelBtn.textContent = 'Cancel';
      cancelBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openBkCancel(bk, customer);
      });
      btnWrap.appendChild(cancelBtn);
    }

    top.appendChild(left);
    top.appendChild(btnWrap);
    box.appendChild(top);

    bk.items.forEach(function (it) {
      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      // "released" stays gross (it's the release-slot/reservation figure —
      // also what Edit's minimum qty is checked against, see
      // edit_booking.php). "still with customer" is net of any returns
      // against those specific releases (qty_released_net, see
      // list_customer_bookings.php) — shown separately so the two don't
      // get conflated; it's only added when it actually differs from the
      // gross figure (no returns yet = nothing new to say).
      var releasedTxt = 'released ' + fmtQty(it.qty_released);
      if (typeof it.qty_released_net === 'number' && Math.abs(it.qty_released_net - it.qty_released) > 0.0001) {
        releasedTxt += ' (' + fmtQty(it.qty_released_net) + ' still with customer, '
          + fmtQty(it.qty_returned) + ' returned)';
      }
      sub.textContent = it.product_name + ': booked ' + fmtQty(it.qty_booked)
        + ', ' + releasedTxt
        + ', still reserved ' + fmtQty(it.qty_remaining) + ' ' + (it.unit_label || '')
        + (it.stock_source === 'defective' ? ' \u00b7 defective stock' : '');
      box.appendChild(sub);
    });

    return box;
  }

  function openBkRelease(bk, customer) {
    bkReleaseBookingId = bk.id;
    bkReleaseCustomerId = customer.id;
    stHideError(bkReleaseError);
    bkReleaseIntro.textContent = 'Edit a quantity below to release only part of it \u2014 the rest stays reserved for later.';
    bkReleaseRows.innerHTML = '';

    bk.items.filter(function (it) { return it.qty_remaining > 0.0001; }).forEach(function (it) {
      var g = document.createElement('div');
      g.className = 'form-group';
      var label = document.createElement('div');
      label.className = 'label';
      label.textContent = it.product_name + ' \u2014 reserved ' + fmtQty(it.qty_remaining) + ' ' + (it.unit_label || '');
      g.appendChild(label);
      var inp = document.createElement('input');
      inp.type = 'text';
      inp.setAttribute('inputmode', 'decimal');
      inp.className = 'input input-number-comma';
      inp.setAttribute('data-booking-item-id', it.booking_item_id);
      inp.setAttribute('data-max', it.qty_remaining);
      inp.value = formatNumberInput(fmtQty(it.qty_remaining));
      initNumberCommaInput(inp);
      g.appendChild(inp);
      bkReleaseRows.appendChild(g);
    });

    bkReleaseDate.value = todayISO();
    bkReleaseDriver.value = '';
    bkReleasePolice.value = '';
    show(bkReleaseOverlay);
  }

  document.getElementById('btnBkReleaseCancel').addEventListener('click', function () {
    hide(bkReleaseOverlay);
  });

  function bkReleaseBuildPayload(dryRun) {
    stHideError(bkReleaseError);
    if (!bkReleaseDate.value) { stShowError(bkReleaseError, 'Release date is required.'); return null; }

    var items = [];
    var inputs = bkReleaseRows.querySelectorAll('input[data-booking-item-id]');
    for (var i = 0; i < inputs.length; i++) {
      var qty = parseNumberInput(inputs[i].value);
      var max = parseFloat(inputs[i].getAttribute('data-max'));
      if (isNaN(qty) || qty < 0 || qty > max + 0.0001) {
        stShowError(bkReleaseError, 'Each quantity must be between 0 and what is still reserved.');
        return null;
      }
      if (qty > 0.0001) {
        items.push({ booking_item_id: inputs[i].getAttribute('data-booking-item-id'), qty: qty });
      }
    }
    if (!items.length) {
      stShowError(bkReleaseError, 'Enter a quantity above zero for at least one product.');
      return null;
    }

    return {
      booking_id: bkReleaseBookingId,
      items: JSON.stringify(items),
      movement_date: bkReleaseDate.value,
      driver_name: bkReleaseDriver.value,
      police_number: bkReleasePolice.value,
      dry_run: dryRun ? '1' : '0'
    };
  }

  document.getElementById('btnBkReleaseReview').addEventListener('click', function () {
    var payload = bkReleaseBuildPayload(true);
    if (!payload) return;
    var btn = document.getElementById('btnBkReleaseReview');
    btn.disabled = true;
    stPost('ajax/release_booking.php', payload)
      .then(function (res) {
        btn.disabled = false;
        if (!res.ok) { stShowError(bkReleaseError, res.message || 'Could not review the release.'); return; }
        showBkReleaseConfirm(res.release);
      })
      .catch(function () {
        btn.disabled = false;
        stShowError(bkReleaseError, 'Connection error.');
      });
  });

  function showBkReleaseConfirm(r) {
    stHideError(bkReleaseConfirmError);
    bkReleaseConfirmBody.innerHTML = '';

    stAddRow(bkReleaseConfirmBody, 'Customer', r.customer.name);
    stAddRow(bkReleaseConfirmBody, 'Release Date', formatPriceDate(r.movement_date));
    stAddRow(bkReleaseConfirmBody, 'Invoice', r.invoice.number);

    var lbl = document.createElement('div');
    lbl.className = 'st-section-label';
    lbl.textContent = 'Products leaving the warehouse now';
    bkReleaseConfirmBody.appendChild(lbl);

    r.items.forEach(function (ln) {
      var box = document.createElement('div');
      box.className = 'st-mov';
      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = ln.product_name;
      var tot = document.createElement('div');
      tot.textContent = formatIDR(ln.total_price);
      top.appendChild(nm);
      top.appendChild(tot);
      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      sub.textContent = fmtQty(ln.qty) + ' ' + (ln.unit_label || '') + ' \u00d7 ' + formatIDR(ln.price)
        + ' \u00b7 still reserved after: ' + fmtQty(ln.qty_remaining_after);
      box.appendChild(top);
      box.appendChild(sub);
      bkReleaseConfirmBody.appendChild(box);
    });

    var sep = document.createElement('div');
    sep.className = 'st-section-label';
    sep.textContent = 'Total';
    bkReleaseConfirmBody.appendChild(sep);
    stAddRow(bkReleaseConfirmBody, 'Released Value', formatIDR(r.grand_total));

    show(bkReleaseConfirmOverlay);
  }

  document.getElementById('btnBkReleaseConfirmCancel').addEventListener('click', function () {
    hide(bkReleaseConfirmOverlay);
  });

  btnBkReleaseConfirmSave.addEventListener('click', function () {
    if (bkReleaseSaving) return;
    stHideError(bkReleaseConfirmError);
    var payload = bkReleaseBuildPayload(false);
    if (!payload) { hide(bkReleaseConfirmOverlay); return; }

    bkReleaseSaving = true;
    btnBkReleaseConfirmSave.disabled = true;
    stPost('ajax/release_booking.php', payload)
      .then(function (res) {
        bkReleaseSaving = false;
        btnBkReleaseConfirmSave.disabled = false;
        if (!res.ok) {
          stShowError(bkReleaseConfirmError, res.message || 'Failed to save the release.');
          return;
        }
        hide(bkReleaseConfirmOverlay);
        hide(bkReleaseOverlay);
        var cid = bkReleaseCustomerId;
        bkReleaseBookingId = null;
        bkReleaseCustomerId = null;
        if (cid) refreshStCustomerCard(cid);
      })
      .catch(function () {
        bkReleaseSaving = false;
        btnBkReleaseConfirmSave.disabled = false;
        stShowError(bkReleaseConfirmError, 'Connection error.');
      });
  });

  // ==========================================================
  // Edit Booking — change qty on existing lines (every line of the booking
  // must be sent back, each >= its qty_released) AND/OR add products that
  // were not on the original booking (product picker below the existing
  // lines, same product list / stock reservation / price resolution as the
  // Booking tab's own Add — normal stock only, reuses loadPriceableProducts).
  // A new line with no price yet comes back from the server as
  // code:"missing_prices"; instead of a separate overlay (like the Booking
  // tab's Set Price window) the price input is just revealed inline under
  // that new line and Save is clicked again. See edit_booking.php for the
  // full contract.
  // ==========================================================
  var bkEditIntro = document.getElementById('bkEditIntro');
  var bkEditRows  = document.getElementById('bkEditRows');
  var bkEditError = document.getElementById('bkEditError');
  var btnBkEditSave = document.getElementById('btnBkEditSave');
  var bkEditBookingId = null;
  var bkEditCustomerId = null;
  var bkEditSaving = false;

  var bkEditProductSelect = document.getElementById('bkEditProductSelect');
  var bkEditQtyInput      = document.getElementById('bkEditQtyInput');
  var btnBkEditAddItem    = document.getElementById('btnBkEditAddItem');
  var bkEditNewRows       = document.getElementById('bkEditNewRows');
  var bkEditNewItems      = []; // [{logistic_id, product_name, unit_label, qty, needs_price, price}]

  initNumberCommaInput(bkEditQtyInput);

  function populateBkEditProducts() {
    loadPriceableProducts(function (products) {
      var keep = bkEditProductSelect.value;
      bkEditProductSelect.innerHTML = '<option value="">-- select product --</option>';
      products.forEach(function (p) {
        var opt = document.createElement('option');
        opt.value = p.logistic_id;
        opt.textContent = p.activity_name;
        opt.setAttribute('data-unit', p.primary_unit_label || '');
        bkEditProductSelect.appendChild(opt);
      });
      bkEditProductSelect.value = keep;
    });
  }

  function renderBkEditNewItems() {
    bkEditNewRows.innerHTML = '';
    bkEditNewItems.forEach(function (it, idx) {
      var box = document.createElement('div');
      box.className = 'st-mov';

      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = it.product_name + ' (new)';
      var qtyEl = document.createElement('div');
      qtyEl.textContent = fmtQty(it.qty) + ' ' + (it.unit_label || '');
      top.appendChild(nm);
      top.appendChild(qtyEl);
      box.appendChild(top);

      if (it.needs_price) {
        var priceRow = document.createElement('div');
        priceRow.className = 'form-group';
        priceRow.style.marginTop = 'var(--space-2)';
        var lbl = document.createElement('div');
        lbl.className = 'label';
        lbl.textContent = 'No price set for this customer \u2014 enter one';
        priceRow.appendChild(lbl);
        var pInp = document.createElement('input');
        pInp.type = 'text';
        pInp.setAttribute('inputmode', 'decimal');
        pInp.className = 'input input-number-comma';
        pInp.placeholder = 'Price';
        if (it.price) { pInp.value = formatNumberInput(String(it.price)); }
        initNumberCommaInput(pInp);
        pInp.addEventListener('input', function () { it.price = parseNumberInput(pInp.value); });
        priceRow.appendChild(pInp);
        box.appendChild(priceRow);
      }

      var sub = document.createElement('div');
      sub.className = 'st-mov-sub';
      var rm = document.createElement('a');
      rm.href = '#';
      rm.textContent = 'Remove';
      rm.style.color = 'var(--danger)';
      rm.addEventListener('click', function (e) {
        e.preventDefault();
        bkEditNewItems.splice(idx, 1);
        renderBkEditNewItems();
      });
      sub.appendChild(rm);
      box.appendChild(sub);

      bkEditNewRows.appendChild(box);
    });
  }

  btnBkEditAddItem.addEventListener('click', function () {
    stHideError(bkEditError);
    var lid = bkEditProductSelect.value;
    if (!lid) { stShowError(bkEditError, 'Select a product first.'); return; }
    var qty = parseNumberInput(bkEditQtyInput.value);
    if (isNaN(qty) || qty <= 0) { stShowError(bkEditError, 'Enter a quantity above zero.'); return; }
    var opt = bkEditProductSelect.selectedOptions[0];

    var existingNew = bkEditNewItems.filter(function (x) { return String(x.logistic_id) === String(lid); })[0];
    if (existingNew) {
      existingNew.qty = Math.round((existingNew.qty + qty) * 100) / 100;
    } else {
      bkEditNewItems.push({
        logistic_id: parseInt(lid, 10),
        product_name: opt.textContent,
        unit_label: opt.getAttribute('data-unit') || '',
        qty: qty,
        needs_price: false,
        price: null
      });
    }
    bkEditProductSelect.value = '';
    bkEditQtyInput.value = '';
    renderBkEditNewItems();
  });

  function openBkEdit(bk, customer) {
    bkEditBookingId = bk.id;
    bkEditCustomerId = customer.id;
    stHideError(bkEditError);
    bkEditIntro.textContent = 'A line cannot go below what has already been released for it. Set a line to its released amount to drop the rest. You can also add products that were not part of the original booking below.';
    bkEditRows.innerHTML = '';
    bkEditNewItems = [];
    bkEditProductSelect.value = '';
    bkEditQtyInput.value = '';
    populateBkEditProducts();
    renderBkEditNewItems();

    bk.items.forEach(function (it) {
      var g = document.createElement('div');
      g.className = 'form-group';
      var label = document.createElement('div');
      label.className = 'label';
      label.textContent = it.product_name
        + (it.qty_released > 0.0001 ? ' \u2014 min ' + fmtQty(it.qty_released) + ' (already released)' : '')
        + ' (' + (it.unit_label || '') + ')';
      g.appendChild(label);
      var inp = document.createElement('input');
      inp.type = 'text';
      inp.setAttribute('inputmode', 'decimal');
      inp.className = 'input input-number-comma';
      inp.setAttribute('data-booking-item-id', it.booking_item_id);
      inp.setAttribute('data-min', it.qty_released);
      inp.value = formatNumberInput(fmtQty(it.qty_booked));
      initNumberCommaInput(inp);
      g.appendChild(inp);
      bkEditRows.appendChild(g);
    });

    show(bkEditOverlay);
  }

  document.getElementById('btnBkEditCancel').addEventListener('click', function () {
    hide(bkEditOverlay);
  });

  btnBkEditSave.addEventListener('click', function () {
    if (bkEditSaving) return;
    stHideError(bkEditError);

    var items = [];
    var inputs = bkEditRows.querySelectorAll('input[data-booking-item-id]');
    for (var i = 0; i < inputs.length; i++) {
      var qty = parseNumberInput(inputs[i].value);
      var min = parseFloat(inputs[i].getAttribute('data-min'));
      if (isNaN(qty) || qty < min - 0.0001) {
        stShowError(bkEditError, 'Each quantity must be ' + fmtQty(min) + ' or more.');
        return;
      }
      items.push({ booking_item_id: inputs[i].getAttribute('data-booking-item-id'), qty: qty });
    }

    var newPrices = {};
    for (var j = 0; j < bkEditNewItems.length; j++) {
      var ni = bkEditNewItems[j];
      if (isNaN(ni.qty) || ni.qty <= 0) {
        stShowError(bkEditError, 'Every added product needs a quantity above zero.');
        return;
      }
      if (ni.needs_price) {
        if (!ni.price || isNaN(ni.price) || ni.price <= 0) {
          stShowError(bkEditError, 'Enter a price for ' + ni.product_name + '.');
          return;
        }
        newPrices[ni.logistic_id] = ni.price;
      }
      items.push({ logistic_id: ni.logistic_id, qty: ni.qty, stock_source: 'normal' });
    }

    var basePayload = {
      booking_id: bkEditBookingId,
      items: JSON.stringify(items),
      new_prices: JSON.stringify(newPrices)
    };

    bkEditSaving = true;
    btnBkEditSave.disabled = true;
    // Preview first (dry_run=1) purely as validation — on success, save for
    // real (dry_run=0) right away. See the overlay's own comment for why
    // there is no separate confirm screen here.
    stPost('ajax/edit_booking.php', Object.assign({}, basePayload, { dry_run: '1' }))
      .then(function (res) {
        if (!res.ok) {
          if (res.code === 'missing_prices') { throw { handled: true, missingPrices: res.missing || [] }; }
          throw { handled: true, message: res.message };
        }
        return stPost('ajax/edit_booking.php', Object.assign({}, basePayload, { dry_run: '0' }));
      })
      .then(function (res) {
        bkEditSaving = false;
        btnBkEditSave.disabled = false;
        if (!res.ok) { stShowError(bkEditError, res.message || 'Failed to save the changes.'); return; }
        hide(bkEditOverlay);
        var cid = bkEditCustomerId;
        bkEditBookingId = null;
        bkEditCustomerId = null;
        if (cid) refreshStCustomerCard(cid);
      })
      .catch(function (err) {
        bkEditSaving = false;
        btnBkEditSave.disabled = false;
        if (err && err.missingPrices) {
          err.missingPrices.forEach(function (m) {
            var ni = bkEditNewItems.filter(function (x) { return String(x.logistic_id) === String(m.logistic_id); })[0];
            if (ni) { ni.needs_price = true; }
          });
          renderBkEditNewItems();
          stShowError(bkEditError, 'Enter a price for the new product(s) marked below, then Save again.');
          return;
        }
        stShowError(bkEditError, (err && err.handled) ? err.message : 'Connection error.');
      });
  });

  // ==========================================================
  // Cancel Booking — cancels everything still reserved on the booking in
  // one go (all lines). Preview fetched the moment the window opens.
  // ==========================================================
  var bkCancelBody  = document.getElementById('bkCancelBody');
  var bkCancelError = document.getElementById('bkCancelError');
  var btnBkCancelConfirm = document.getElementById('btnBkCancelConfirm');
  var bkCancelBookingId = null;
  var bkCancelCustomerId = null;
  var bkCancelSaving = false;

  function openBkCancel(bk, customer) {
    bkCancelBookingId = bk.id;
    bkCancelCustomerId = customer.id;
    stHideError(bkCancelError);
    bkCancelBody.innerHTML = '<div class="empty-sub">Loading preview\u2026</div>';
    btnBkCancelConfirm.disabled = true;
    show(bkCancelOverlay);
    loadBkCancelPreview();
  }

  function loadBkCancelPreview() {
    stPost('ajax/cancel_booking.php', { booking_id: bkCancelBookingId, dry_run: '1' })
      .then(function (res) {
        if (!res.ok) {
          bkCancelBody.innerHTML = '';
          stShowError(bkCancelError, res.message || 'Could not load the preview.');
          return;
        }
        renderBkCancelPreview(res.cancel);
        btnBkCancelConfirm.disabled = false;
      })
      .catch(function () {
        bkCancelBody.innerHTML = '';
        stShowError(bkCancelError, 'Connection error.');
      });
  }

  function renderBkCancelPreview(c) {
    bkCancelBody.innerHTML = '';
    stAddRow(bkCancelBody, 'Invoice', c.invoice.number);

    var lbl = document.createElement('div');
    lbl.className = 'st-section-label';
    lbl.textContent = 'Returned to stock';
    bkCancelBody.appendChild(lbl);

    c.items.forEach(function (ln) {
      var box = document.createElement('div');
      box.className = 'st-mov';
      var top = document.createElement('div');
      top.className = 'st-mov-top';
      var nm = document.createElement('div');
      nm.style.fontWeight = '600';
      nm.textContent = ln.product_name;
      var qtyEl = document.createElement('div');
      qtyEl.textContent = fmtQty(ln.qty_cancelled) + ' ' + (ln.unit_label || '');
      top.appendChild(nm);
      top.appendChild(qtyEl);
      box.appendChild(top);
      bkCancelBody.appendChild(box);
    });

    var sep = document.createElement('div');
    sep.className = 'st-section-label';
    sep.textContent = 'Invoice';
    bkCancelBody.appendChild(sep);
    stAddRow(bkCancelBody, 'Total Before', formatIDR(c.invoice.total_before));
    stAddRow(bkCancelBody, 'Cancelled Value', '-' + formatIDR(c.total_cancelled_value));
    stAddRow(bkCancelBody, 'Total After', formatIDR(c.invoice.total_after));

    // Only present when the already-paid DP now exceeds the new, smaller
    // total (see cancel_booking.php) — always goes to Credit Balance now.
    if (c.invoice.overpaid_amount > 0.0001) {
      stAddRow(bkCancelBody, 'Already Paid', formatIDR(c.invoice.paid_amount));
      if (c.credit) {
        stAddRow(bkCancelBody, 'To Credit Balance', formatIDR(c.credit.balance_after - c.credit.balance_before));
      }
      if (c.invoice.will_close) {
        var closeNote = document.createElement('div');
        closeNote.className = 'empty-sub';
        closeNote.style.marginTop = 'var(--space-2)';
        closeNote.textContent = 'This invoice will be closed (status: cancelled, not paid \u2014 the money moved out, it wasn\u2019t settled) once the extra DP above is moved out. A future order for this customer will open a new invoice instead of reusing it.';
        bkCancelBody.appendChild(closeNote);
      }
    }

    // Never paid, nothing released \u2014 this invoice has no real trace left
    // once this cancel goes through, so it will be deleted outright instead
    // of staying behind as an empty open invoice (see cancel_booking.php,
    // "Revised 9 Nov 2026").
    if (c.invoice.will_delete) {
      var deleteNote = document.createElement('div');
      deleteNote.className = 'empty-sub';
      deleteNote.style.marginTop = 'var(--space-2)';
      deleteNote.textContent = 'Nothing was ever paid or released on this invoice, so it will be deleted entirely \u2014 invoice ' + c.invoice.number + ' will no longer appear anywhere, and its number will be reused by this customer\u2019s next invoice.';
      bkCancelBody.appendChild(deleteNote);
    }
  }

  document.getElementById('btnBkCancelBack').addEventListener('click', function () {
    hide(bkCancelOverlay);
  });

  btnBkCancelConfirm.addEventListener('click', function () {
    if (bkCancelSaving || !bkCancelBookingId) return;
    stHideError(bkCancelError);
    bkCancelSaving = true;
    btnBkCancelConfirm.disabled = true;
    stPost('ajax/cancel_booking.php', { booking_id: bkCancelBookingId, dry_run: '0' })
      .then(function (res) {
        bkCancelSaving = false;
        if (!res.ok) {
          btnBkCancelConfirm.disabled = false;
          stShowError(bkCancelError, res.message || 'Failed to cancel the booking.');
          return;
        }
        hide(bkCancelOverlay);
        var cid = bkCancelCustomerId;
        bkCancelBookingId = null;
        bkCancelCustomerId = null;
        if (cid) refreshStCustomerCard(cid);
      })
      .catch(function () {
        bkCancelSaving = false;
        btnBkCancelConfirm.disabled = false;
        stShowError(bkCancelError, 'Connection error.');
      });
  });

  // ---------- Tabs: New Order <-> Booking <-> Returns <-> Customers ----------
  var stTabs = document.querySelectorAll('#stTabGroup .tab');
  var stTabPanelMap = {
    order:     document.getElementById('stTabPanelOrder'),
    booking:   document.getElementById('stTabPanelBooking'),
    returns:   document.getElementById('stTabPanelReturns'),
    customers: document.getElementById('stTabPanelCustomers')
  };

  function setActiveStTab(name) {
    stTabs.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('data-st-tab') === name);
    });
    Object.keys(stTabPanelMap).forEach(function (key) {
      stTabPanelMap[key].style.display = (key === name) ? 'block' : 'none';
    });
  }

  stTabs.forEach(function (t) {
    t.addEventListener('click', function () {
      var name = t.getAttribute('data-st-tab');
      setActiveStTab(name);
      if (name === 'customers') loadStCustomerCards(); // refresh every visit
      if (name === 'booking') populateBkProducts(); // refresh product list every visit
    });
  });

  // NOTE (27 Sep 2026): the "Defective Stock" tab that used to live here
  // (reference price + Repair to Normal Stock) was removed — see
  // PROJECT_NOTES.md, "Redesain besar: hapus tab Defective Stock...".
  // Repair to Normal Stock now lives in the Logistic menu's Logistic List
  // tab, inside the "Defective Stock — Return History" fly window
  // (logistic_content.php), next to the pickup history for that same
  // activity code. The reference price concept is gone entirely; a
  // defective sale's price is always typed fresh in stPriceOverlay below,
  // with a "last given" suggestion as a hint only.

  // ---------- Tab 2: one collapsible card per customer ----------
  function loadStCustomerCards() {
    return loadStCustomers().then(renderStCustomerCards);
  }

  function renderStCustomerCards(list) {
    stCustList.innerHTML = '';
    stCustEmpty.style.display = list.length ? 'none' : 'block';

    list.forEach(function (c) {
      var item = document.createElement('div');
      item.className = 'accordion-item';

      var header = document.createElement('div');
      header.className = 'accordion-header';
      var title = document.createElement('span');
      title.className = 'accordion-title';
      title.textContent = c.customer_name + ' (' + c.year + ')';
      var chevron = document.createElement('i');
      chevron.className = 'ti ti-chevron-down accordion-chevron';
      header.appendChild(title);
      header.appendChild(chevron);

      var body = document.createElement('div');
      body.className = 'accordion-body';
      var inner = document.createElement('div');
      inner.className = 'accordion-body-inner';
      body.appendChild(inner);

      item.dataset.customerId = String(c.id); // lets refreshStCustomerCard() find this card again later
      item.stCustomerInner = inner; // same reason, kept off the DOM dataset since it's a node, not a string

      header.addEventListener('click', function () {
        toggleAccordionItem(item);
        if (!item.classList.contains('open')) return;
        loadStCustomerDetailInto(c, inner, item);
      });

      item.appendChild(header);
      item.appendChild(body);
      stCustList.appendChild(item);
    });
  }

  // Loaded on every open (and after Refund/Apply Credit save) so the card
  // always reflects the latest invoices/credit_balance.
  function loadStCustomerDetailInto(c, inner, item) {
    inner.innerHTML = '';
    var loading = document.createElement('div');
    loading.className = 'empty-sub';
    loading.textContent = 'Loading...';
    inner.appendChild(loading);
    refreshOpenHeight(item);

    Promise.all([
      fetch('ajax/list_customer_orders.php?customer_id=' + encodeURIComponent(c.id), { cache: 'no-store' }).then(function (r) { return r.json(); }),
      fetch('ajax/list_customer_bookings.php?customer_id=' + encodeURIComponent(c.id), { cache: 'no-store' }).then(function (r) { return r.json(); })
    ])
      .then(function (results) {
        var res = results[0], bkRes = results[1];
        if (!res.ok) { loading.textContent = res.message || 'Could not load the orders.'; refreshOpenHeight(item); return; }
        var data = res.data;
        // Only bookings still reserving stock belong in "Active Bookings" —
        // completed/cancelled ones have nothing left to release or show here.
        data.bookings = (bkRes.ok ? bkRes.data : []).filter(function (b) { return b.status === 'active'; });
        renderStCustomerDetail(inner, data, item);
      })
      .catch(function () {
        loading.textContent = 'Connection error.';
        refreshOpenHeight(item);
      });
  }

  // Refund/Apply Credit call this after a successful save — c is whichever
  // customer object they were opened for (kept small on purpose: just id,
  // used to re-fetch; the card doesn't need to already be open).
  function refreshStCustomerCard(customerId) {
    var item = stCustList.querySelector('.accordion-item[data-customer-id="' + customerId + '"]');
    if (!item || !item.classList.contains('open')) return; // not open — nothing on screen to refresh
    loadStCustomerDetailInto({ id: customerId }, item.stCustomerInner, item);
  }

  function renderStCustomerDetail(container, data, item) {
    container.innerHTML = '';

    // total_returned here is PHYSICAL returns only (movement_type='in'),
    // matching the per-product breakdown below. Price adjustment discounts
    // are shown on their own row instead of folded in — see "Kendala #1 &
    // #2" in PROJECT_NOTES.md, 22 Sep 2026: a discount doesn't return any
    // goods, so lumping it into "Total Returned" made it look like a
    // physical return happened when it didn't.
    var totalReturned    = parseFloat(data.customer.total_returned);
    var totalAdjustments = parseFloat(data.customer.total_price_adjustments || 0);
    var totalActual = round2(parseFloat(data.customer.total_ordered) - totalReturned - totalAdjustments);
    stAddRow(container, 'Total Ordered', formatIDR(data.customer.total_ordered));
    stAddRow(container, 'Total Returned', formatIDR(totalReturned));
    if (totalAdjustments > 0.0001) {
      stAddRow(container, 'Total Discounts', formatIDR(totalAdjustments));
    }
    stAddRow(container, 'Total Actual', formatIDR(totalActual));
    stAddRow(container, 'Total Paid', formatIDR(data.customer.total_paid));
    // Outstanding across the whole customer (not one invoice): Total Actual
    // minus what's been paid so far. Same "sisa belum dibayar" idea the
    // payment Notes auto-fill uses per-invoice, just rolled up — can go
    // negative if total_paid overshoots total_actual (credit_balance below
    // is where that overpaid amount actually lives).
    var totalBalance = round2(totalActual - parseFloat(data.customer.total_paid));
    stAddRow(container, 'Total Balance', formatIDR(totalBalance));

    // Credit owed to this customer — see create_return.php / PROJECT_NOTES.md
    // 1 Okt 2026 ("sudah bayar lunas, lalu return/turun harga"). Never
    // applied automatically; resolved manually via Refund here, or
    // "Apply Credit" on an open invoice below.
    var creditBalance = parseFloat(data.customer.credit_balance || 0);
    if (creditBalance > 0.0001) {
      var creditRow = document.createElement('div');
      creditRow.className = 'accordion-row';
      creditRow.style.alignItems = 'center';
      var creditLabel = document.createElement('div');
      creditLabel.className = 'accordion-row-label';
      creditLabel.textContent = 'Credit Balance';
      var creditRight = document.createElement('div');
      creditRight.style.display = 'flex';
      creditRight.style.alignItems = 'center';
      creditRight.style.gap = 'var(--space-2)';
      var creditVal = document.createElement('span');
      creditVal.className = 'accordion-row-value';
      creditVal.textContent = formatIDR(creditBalance);
      var refundBtn = document.createElement('button');
      refundBtn.type = 'button';
      refundBtn.className = 'btn btn-secondary st-mini-btn';
      refundBtn.textContent = 'Refund';
      refundBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        openRefundMethodChoice(data.customer);
      });
      creditRight.appendChild(creditVal);
      creditRight.appendChild(refundBtn);
      creditRow.appendChild(creditLabel);
      creditRow.appendChild(creditRight);
      container.appendChild(creditRow);
    }

    if (data.refunds && data.refunds.length) {
      var rfLabel = document.createElement('div');
      rfLabel.className = 'st-section-label';
      rfLabel.textContent = 'Refund History';
      container.appendChild(rfLabel);
      data.refunds.forEach(function (rf) {
        var rfBox = document.createElement('div');
        rfBox.className = 'st-mov';
        var rfTop = document.createElement('div');
        rfTop.className = 'st-mov-top';
        var rfLeft = document.createElement('div');
        rfLeft.textContent = formatPriceDate(rf.refund_date) + (rf.method ? ' \u00b7 ' + rf.method : '');
        var rfRight = document.createElement('div');
        rfRight.style.flexShrink = '0';
        rfRight.textContent = formatIDR(rf.amount);
        rfTop.appendChild(rfLeft);
        rfTop.appendChild(rfRight);
        rfBox.appendChild(rfTop);
        if (rf.notes) {
          var rfNotes = document.createElement('div');
          rfNotes.className = 'st-mov-sub';
          rfNotes.textContent = rf.notes;
          rfBox.appendChild(rfNotes);
        }
        container.appendChild(rfBox);
      });
    }

    // Active Bookings — reserved qty that has not (fully) left the warehouse
    // yet. Nothing here shows up in "Products" below until it's released
    // (see release_booking.php): that section only reads logistic_movements.
    if (data.bookings && data.bookings.length) {
      var bkLabel = document.createElement('div');
      bkLabel.className = 'st-section-label';
      bkLabel.textContent = 'Active Bookings';
      container.appendChild(bkLabel);

      data.bookings.forEach(function (bk) {
        container.appendChild(buildBkBookingCard(bk, data.customer));
      });
    }

    var pl = document.createElement('div');
    pl.className = 'st-section-label';
    pl.textContent = 'Products';
    container.appendChild(pl);

    if (!data.products.length) {
      var none = document.createElement('div');
      none.className = 'empty-sub';
      none.textContent = 'No orders yet.';
      container.appendChild(none);
    }
    // Three or four stacked lines per product, top to bottom: the actual net
    // amount still with the customer (taken minus returned minus discount)
    // with its net selling value, then the gross total taken with its
    // value, then what's been returned, then (if any) the discount given —
    // same convention as the customer-level Total Actual above. Per user
    // decision 22 Sep 2026; discount subtraction added per PROJECT_NOTES.md,
    // "Bugfix: diskon per produk belum diterapkan di tab Customer".
    data.products.forEach(function (p) {
      var discountVal = parseFloat(p.discount_value || 0);
      var netQty = round2(parseFloat(p.total_qty) - parseFloat(p.returned_qty));
      var netVal = round2(parseFloat(p.total_value) - parseFloat(p.returned_value) - discountVal);

      var card = document.createElement('div');
      card.className = 'st-product-summary-card';

      var head = document.createElement('div');
      var headTop = document.createElement('div');
      headTop.className = 'st-product-summary-head-top';

      var headText = document.createElement('div');
      headText.className = 'st-product-summary-headtext';

      var name = document.createElement('div');
      name.className = 'st-product-summary-name';
      name.textContent = p.activity_name;

      var actualPreview = document.createElement('div');
      actualPreview.className = 'st-product-summary-actual-preview';
      actualPreview.textContent = 'Actual: ' + fmtQty(netQty) + ' ' + (p.unit_label || '') + ' \u00b7 ' + formatIDR(netVal);

      headText.appendChild(name);
      headText.appendChild(actualPreview);
      headTop.appendChild(headText);
      headTop.appendChild(stMakeChevron());
      head.appendChild(headTop);
      card.appendChild(head);

      var body = document.createElement('div');
      body.className = 'st-collapsible-body';
      card.appendChild(body);

      function addLine(label, qty, val) {
        var row = document.createElement('div');
        row.className = 'accordion-row';
        var l = document.createElement('div');
        l.className = 'accordion-row-label';
        l.textContent = label;
        var v = document.createElement('div');
        v.className = 'accordion-row-value';
        v.textContent = fmtQty(qty) + ' ' + (p.unit_label || '') + ' \u00b7 ' + formatIDR(val);
        row.appendChild(l);
        row.appendChild(v);
        body.appendChild(row);
      }

      addLine('Actual (Taken \u2212 Returned \u2212 Discount)', netQty, netVal);
      addLine('Total Taken', p.total_qty, p.total_value);
      addLine('Total Returned', p.returned_qty, p.returned_value);
      if (discountVal > 0.0001) {
        stAddRow(body, 'Total Discounts', formatIDR(discountVal));
      }

      stBindCollapsible(card, head);
      container.appendChild(card);
    });

    var il = document.createElement('div');
    il.className = 'st-section-label';
    il.textContent = 'Invoices';
    container.appendChild(il);

    var invList = document.createElement('div');
    invList.className = 'accordion-list';
    invList.style.marginTop = 'var(--space-2)';
    container.appendChild(invList);

    data.invoices.forEach(function (inv) { invList.appendChild(buildStInvoiceItem(inv, data.customer)); });

    refreshOpenHeight(item);
  }

  // ---------- Print Invoice: choose bank accounts first (fly window) ----------
  // Accounts come from ajax/list_bank_accounts.php (json_file/bank_accounts.json).
  // Layout: Rupiah (IDR) / Foreign currency -> grouped by account_name, each
  // group with its own Select all / Deselect all. The last selection is kept
  // in this browser (localStorage) and pre-ticked next time.
  var invPrintOverlay = document.getElementById('invPrintOverlay');
  var invPrintBody = document.getElementById('invPrintBody');
  var invPrintError = document.getElementById('invPrintError');
  var invPrintInvoiceId = null;
  var INV_PRINT_STORE_KEY = 'aos_invoice_bank_selection';

  function invPrintLoadStored() {
    try {
      var raw = localStorage.getItem(INV_PRINT_STORE_KEY);
      var arr = raw === null ? [] : JSON.parse(raw);
      return Array.isArray(arr) ? arr : [];
    } catch (e) { return []; }
  }
  function invPrintSaveStored(ids) {
    try { localStorage.setItem(INV_PRINT_STORE_KEY, JSON.stringify(ids)); } catch (e) { /* storage unavailable */ }
  }
  function invPrintBoxes(scope) {
    return [].slice.call((scope || invPrintBody).querySelectorAll('input[type="checkbox"][data-bank-id]'));
  }
  function invPrintSelectedIds() {
    return invPrintBoxes().filter(function (c) { return c.checked; })
      .map(function (c) { return c.getAttribute('data-bank-id'); });
  }
  function invPrintSyncButtons() {
    [].forEach.call(invPrintBody.querySelectorAll('[data-name-group]'), function (grp) {
      var boxes = invPrintBoxes(grp);
      var all = boxes.length > 0 && boxes.every(function (c) { return c.checked; });
      grp.querySelector('button').textContent = all ? 'Deselect all' : 'Select all';
    });
  }

  function invPrintRender(accounts, selected) {
    invPrintBody.innerHTML = '';
    if (!accounts.length) {
      var none = document.createElement('div');
      none.className = 'empty-sub';
      none.textContent = 'No bank accounts saved yet (Settings \u203A Company Bank Accounts). The invoice will open without payment details.';
      invPrintBody.appendChild(none);
      return;
    }
    var sections = [
      { title: 'Rupiah (IDR)', items: accounts.filter(function (a) { return a.currency === 'IDR'; }) },
      { title: 'Foreign currency', items: accounts.filter(function (a) { return a.currency !== 'IDR'; }) }
    ];
    sections.forEach(function (sec) {
      if (!sec.items.length) return;
      var title = document.createElement('div');
      title.className = 'st-section-label';
      title.textContent = sec.title;
      invPrintBody.appendChild(title);

      var order = [];
      var byName = {};
      sec.items.forEach(function (a) {
        var key = a.account_name || '(No account name)';
        if (!byName[key]) { byName[key] = []; order.push(key); }
        byName[key].push(a);
      });

      order.forEach(function (name) {
        var grp = document.createElement('div');
        grp.setAttribute('data-name-group', '1');
        grp.style.cssText = 'border:1px solid rgba(128,128,128,.3); border-radius:8px; padding:8px 10px; margin:6px 0 var(--space-3);';

        var head = document.createElement('div');
        head.style.cssText = 'display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:4px;';
        var nm = document.createElement('div');
        nm.style.fontWeight = '600';
        nm.textContent = name;
        var allBtn = document.createElement('button');
        allBtn.type = 'button';
        allBtn.className = 'btn btn-secondary st-mini-btn';
        allBtn.style.flexShrink = '0';
        allBtn.textContent = 'Select all';
        head.appendChild(nm);
        head.appendChild(allBtn);
        grp.appendChild(head);

        byName[name].forEach(function (a) {
          var row = document.createElement('label');
          row.style.cssText = 'display:flex; align-items:center; gap:8px; padding:4px 0; cursor:pointer;';
          var cb = document.createElement('input');
          cb.type = 'checkbox';
          cb.setAttribute('data-bank-id', a.id);
          cb.checked = selected.indexOf(a.id) !== -1;
          cb.addEventListener('change', invPrintSyncButtons);
          var txt = document.createElement('span');
          txt.textContent = a.bank_name + ' \u00B7 ' + a.account_number + (a.currency !== 'IDR' && a.currency ? ' (' + a.currency + ')' : '');
          row.appendChild(cb);
          row.appendChild(txt);
          grp.appendChild(row);
        });

        allBtn.addEventListener('click', function () {
          var boxes = invPrintBoxes(grp);
          var all = boxes.every(function (c) { return c.checked; });
          boxes.forEach(function (c) { c.checked = !all; });
          invPrintSyncButtons();
        });
        invPrintBody.appendChild(grp);
      });
    });
    invPrintSyncButtons();
  }

  function openInvoicePrintPicker(invoiceId) {
    invPrintInvoiceId = invoiceId;
    invPrintError.style.display = 'none';
    invPrintBody.innerHTML = '';
    var loading = document.createElement('div');
    loading.className = 'empty-sub';
    loading.textContent = 'Loading bank accounts\u2026';
    invPrintBody.appendChild(loading);
    show(invPrintOverlay);

    fetch('ajax/list_bank_accounts.php')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success || !Array.isArray(res.accounts)) throw new Error('bad response');
        var accounts = res.accounts.map(function (a) {
          return {
            id: a.id === undefined || a.id === null ? '' : String(a.id),
            bank_name: String(a.bank_name || ''),
            account_number: String(a.account_number || ''),
            account_name: String(a.account_name || ''),
            currency: String(a.currency || 'IDR')
          };
        }).filter(function (a) { return a.id && (a.bank_name || a.account_number); });
        invPrintRender(accounts, invPrintLoadStored());
      })
      .catch(function () {
        invPrintBody.innerHTML = '';
        invPrintError.textContent = 'Could not load bank accounts. You can still open the invoice without them.';
        invPrintError.style.display = 'block';
      });
  }

  document.getElementById('btnInvPrintCancel').addEventListener('click', function () { hide(invPrintOverlay); });
  document.getElementById('btnInvPrintOpen').addEventListener('click', function () {
    var ids = invPrintSelectedIds();
    if (invPrintBoxes().length) invPrintSaveStored(ids);
    var url = 'ajax/print_invoice.php?invoice_id=' + encodeURIComponent(invPrintInvoiceId);
    ids.forEach(function (id) { url += '&banks%5B%5D=' + encodeURIComponent(id); });
    window.open(url, '_blank');
    hide(invPrintOverlay);
  });

  function buildStInvoiceItem(inv, customer) {
    var invItem = document.createElement('div');
    invItem.className = 'accordion-item';

    var h = document.createElement('div');
    h.className = 'accordion-header';
    var t = document.createElement('span');
    t.className = 'accordion-title';
    t.textContent = inv.invoice_number;
    h.appendChild(t);

    if (inv.status === 'open' || inv.status === 'paid') {
      var badge = document.createElement('span');
      badge.className = 'badge ' + (inv.status === 'paid' ? 'badge-success' : 'badge-warning');
      badge.style.flexShrink = '0';
      badge.textContent = inv.status.toUpperCase();
      h.appendChild(badge);
    }

    // "(No invoice)" pseudo-row (inv.id === null, see list_customer_orders.php)
    // has nothing to pay against — only real invoices get this button.
    if (inv.id !== null) {
      // Printable Indonesian invoice: the Print button first opens the bank-account
      // picker (invPrintOverlay), then ajax/print_invoice.php in a new tab.
      var printBtn = document.createElement('button');
      printBtn.type = 'button';
      printBtn.className = 'btn btn-secondary st-mini-btn';
      printBtn.style.flexShrink = '0';
      printBtn.textContent = 'Print';
      printBtn.addEventListener('click', function (e) {
        e.stopPropagation(); // don't also toggle the accordion
        openInvoicePrintPicker(inv.id);
      });
      h.appendChild(printBtn);

      // Only an OPEN invoice can still receive a payment; once it is PAID
      // there is nothing left to pay, so no button (changed 2 Okt 2026).
      if (inv.status === 'open') {
        var payBtn = document.createElement('button');
        payBtn.type = 'button';
        payBtn.className = 'btn btn-secondary st-mini-btn';
        payBtn.style.flexShrink = '0';
        payBtn.textContent = '+ Add Payment';
        payBtn.addEventListener('click', function (e) {
          e.stopPropagation(); // don't also toggle the accordion
          openPayCaptureView(inv, customer);
        });
        h.appendChild(payBtn);
      }

      var custCredit = parseFloat((customer && customer.credit_balance) || 0);
      if (inv.status === 'open' && custCredit > 0.0001) {
        var creditBtn = document.createElement('button');
        creditBtn.type = 'button';
        creditBtn.className = 'btn btn-secondary st-mini-btn';
        creditBtn.style.flexShrink = '0';
        creditBtn.textContent = 'Apply Credit';
        creditBtn.addEventListener('click', function (e) {
          e.stopPropagation();
          openApplyCreditView(inv, customer);
        });
        h.appendChild(creditBtn);
      }
    }

    var chev = document.createElement('i');
    chev.className = 'ti ti-chevron-down accordion-chevron';
    h.appendChild(chev);
    h.addEventListener('click', function () { toggleAccordionItem(invItem); });

    var b = document.createElement('div');
    b.className = 'accordion-body';
    var bi = document.createElement('div');
    bi.className = 'accordion-body-inner';
    b.appendChild(bi);

    if (inv.total_amount !== null) {
      stAddRow(bi, 'Total', formatIDR(inv.total_amount));
      stAddRow(bi, 'Paid', formatIDR(inv.paid_amount));
    }

    // Payment history — one row per upload via "+ Add Payment" above.
    // inv.payments comes from list_customer_orders.php (invoice_payments table).
    if (inv.payments && inv.payments.length) {
      var payLabel = document.createElement('div');
      payLabel.className = 'st-section-label';
      payLabel.style.marginTop = 'var(--space-3)';
      payLabel.textContent = 'Payments';
      bi.appendChild(payLabel);

      inv.payments.forEach(function (p) {
        var pBox = document.createElement('div');
        pBox.className = 'st-mov';

        var pTop = document.createElement('div');
        pTop.className = 'st-mov-top';
        var pLeft = document.createElement('div');
        var pBankLabel = [p.destination_bank, p.destination_account_name].filter(Boolean).join(' ');
        pLeft.textContent = formatPriceDate(p.payment_date) + (pBankLabel ? ' \u00b7 ' + pBankLabel : '');
        var pRight = document.createElement('div');
        pRight.style.flexShrink = '0';
        pRight.textContent = formatIDR(p.amount);
        pTop.appendChild(pLeft);
        pTop.appendChild(pRight);
        pBox.appendChild(pTop);

        if (p.notes) {
          var pNotes = document.createElement('div');
          pNotes.className = 'st-mov-sub';
          pNotes.textContent = p.notes;
          pBox.appendChild(pNotes);
        }

        // "AUTO-APPLIED FROM CREDIT BALANCE" rows (create_order.php) have no
        // real transfer and no proof file (proof_path is NULL for these) —
        // show where the credit itself originally came from instead, via
        // p.credit_sources (list_customer_orders.php, from
        // customer_credit_applications/customer_credit_sources; empty array
        // if migration_customer_credit_sources.sql hasn't been run yet, or
        // this payment predates it).
        if (p.source_bank === 'CREDIT BALANCE') {
          if (p.credit_sources && p.credit_sources.length) {
            var csLabel = document.createElement('div');
            csLabel.className = 'st-mov-sub';
            csLabel.style.marginTop = 'var(--space-1)';
            csLabel.textContent = 'Originally received via:';
            pBox.appendChild(csLabel);

            p.credit_sources.forEach(function (cs) {
              var csRow = document.createElement('div');
              csRow.className = 'st-mov-sub';
              var csBankLabel = cs.source_bank
                ? [cs.source_bank, cs.source_account_number, cs.source_account_name].filter(Boolean).join(' \u00b7 ')
                : 'Unknown account';
              csRow.textContent = '\u2014 ' + csBankLabel + ': ' + formatIDR(cs.amount_used);
              pBox.appendChild(csRow);
            });
          }
        } else {
          var pLink = document.createElement('a');
          pLink.className = 'st-mov-sub';
          pLink.href = 'ajax/view_invoice_payment_proof.php?payment_id=' + encodeURIComponent(p.id);
          pLink.target = '_blank';
          pLink.rel = 'noopener';
          pLink.textContent = 'View proof of payment';
          pBox.appendChild(pLink);
        }

        bi.appendChild(pBox);
      });
    }

    // Group the flat movement rows back into order cards — same grouping
    // key as check_existing_orders.php (created_at rounded to the minute +
    // driver_name + police_number): rows from the same order were written
    // by the same request, so they only differ by sub-second write time.
    // inv.movements is already newest-first (movement_date, created_at, id
    // all DESC from the server), so groups come out newest-order-first too.
    var groups = [];
    var byKey = {};
    inv.movements.forEach(function (m) {
      var minute = String(m.created_at || '').substring(0, 16); // "Y-m-d H:i"
      // batch_id = explicit order id; rows without one (older data) fall back
      // to the old minute + driver + police key.
      var key = (m.batch_id !== null && m.batch_id !== undefined)
        ? 'b' + m.batch_id
        : minute + '|' + (m.driver_name || '') + '|' + (m.police_number || '');
      var g = byKey[key];
      if (!g) {
        g = { movement_date: m.movement_date, created_at: m.created_at,
              driver_name: m.driver_name, police_number: m.police_number, items: [] };
        byKey[key] = g;
        groups.push(g);
      }
      g.items.push(m);
    });

    // A Return and a Discount (price adjustment) saved from the Returns tab
    // in ONE click are written by two separate requests, so they carry two
    // different batch_ids and would show as two cards. Display-only merge
    // (no data is changed, old rows are fixed too): an all-'in' group and an
    // all-'price_adjustment' group of this invoice with the same date,
    // driver and police number, created within MERGE_WINDOW_MS of each
    // other, are shown as ONE card (returns first, then discounts). A return
    // (or discount) saved separately, later, does not merge.
    var MERGE_WINDOW_MS = 60 * 1000;
    function grpTime(g) { return Date.parse(String(g.created_at || '').replace(' ', 'T')); }
    function grpOnly(g, type) { return g.items.every(function (x) { return x.movement_type === type; }); }
    var mergedAway = [];
    groups.forEach(function (adj) {
      if (mergedAway.indexOf(adj) !== -1 || !grpOnly(adj, 'price_adjustment')) return;
      var ta = grpTime(adj);
      if (isNaN(ta)) return;
      for (var k = 0; k < groups.length; k++) {
        var ret = groups[k];
        if (ret === adj || mergedAway.indexOf(ret) !== -1 || !grpOnly(ret, 'in')) continue;
        var tr = grpTime(ret);
        if (isNaN(tr) || Math.abs(ta - tr) > MERGE_WINDOW_MS) continue;
        if (ret.movement_date !== adj.movement_date
            || (ret.driver_name || '') !== (adj.driver_name || '')
            || (ret.police_number || '') !== (adj.police_number || '')) continue;
        ret.items = ret.items.concat(adj.items);
        mergedAway.push(adj);
        break;
      }
    });
    if (mergedAway.length) {
      groups = groups.filter(function (g) { return mergedAway.indexOf(g) === -1; });
    }

    groups.forEach(function (g) {
      var card = document.createElement('div');
      card.className = 'st-order-group-card';

      var top = document.createElement('div');
      var ttl = document.createElement('div');
      ttl.className = 'st-collapsible-title';
      ttl.textContent = formatPriceDate(g.movement_date) + ' ' + stFormatOrderTime(g.created_at)
        + ' \u00b7 ' + (g.driver_name || 'No driver')
        + ' \u00b7 ' + (g.police_number || 'No police number');
      top.appendChild(ttl);
      top.appendChild(stMakeChevron());
      card.appendChild(top);

      var cbody = document.createElement('div');
      cbody.className = 'st-collapsible-body';
      card.appendChild(cbody);
      stBindCollapsible(card, top);

      g.items.forEach(function (m) {
        var box = document.createElement('div');
        box.className = 'st-mov';

        var mtop = document.createElement('div');
        mtop.className = 'st-mov-top';
        var left = document.createElement('div');
        left.textContent = m.activity_name;
        if (m.movement_type === 'in') {
          var retBadge = document.createElement('span');
          retBadge.className = 'badge badge-warning';
          retBadge.style.marginLeft = 'var(--space-2)';
          retBadge.textContent = 'RETURN';
          left.appendChild(retBadge);

          // Which bucket the return landed in — older rows (before the
          // defective-stock feature) have no stock_source at all, so no
          // badge is shown for those instead of guessing.
          if (m.stock_source === 'normal' || m.stock_source === 'defective') {
            var bucketBadge = document.createElement('span');
            bucketBadge.className = 'badge ' + (m.stock_source === 'defective' ? 'badge-danger' : 'badge-success');
            bucketBadge.style.marginLeft = 'var(--space-2)';
            bucketBadge.textContent = m.stock_source === 'defective' ? 'DEFECTIVE' : 'NORMAL';
            left.appendChild(bucketBadge);
          }
        } else if (m.movement_type === 'price_adjustment') {
          var adjBadge = document.createElement('span');
          adjBadge.className = 'badge badge-warning';
          adjBadge.style.marginLeft = 'var(--space-2)';
          adjBadge.textContent = 'DISCOUNT';
          left.appendChild(adjBadge);
        }
        var right = document.createElement('div');
        right.style.flexShrink = '0';
        var isDeduction = m.movement_type === 'in' || m.movement_type === 'price_adjustment';
        right.textContent = (isDeduction ? '\u2212 ' : '') + formatIDR(m.total_price);
        mtop.appendChild(left);
        mtop.appendChild(right);

        var sub = document.createElement('div');
        sub.className = 'st-mov-sub';
        sub.textContent = fmtQty(m.qty) + ' ' + (m.unit_label || '') + ' \u00d7 ' + formatIDR(m.price);

        box.appendChild(mtop);
        box.appendChild(sub);

        // Lot-based returns (22 Sep 2026 onward) know which pickup they came
        // from; older return rows have no source_movement_id and show nothing.
        // Price adjustments (also 22 Sep 2026) always carry source_movement_id too.
        if ((m.movement_type === 'in' || m.movement_type === 'price_adjustment') && m.source_movement_id) {
          var src = document.createElement('div');
          src.className = 'st-mov-sub';
          src.style.opacity = '0.75';
          src.textContent = 'from pickup on ' + formatPriceDate(m.source_movement_date);
          box.appendChild(src);
        }

        cbody.appendChild(box);
      });

      bi.appendChild(card);
    });

    invItem.appendChild(h);
    invItem.appendChild(b);
    return invItem;
  }

  // ==========================================================
  // Sales Transaction — Returns tab. Same "paste WhatsApp message" flow as
  // New Order (parse_order_message.php, save_order_alias.php), but goods
  // move IN instead of OUT. NOT tied to any specific order/invoice — see
  // "Sales Transaction — Tab Returns" in PROJECT_NOTES.md for the full
  // design and the reasoning behind each rule enforced by create_return.php.
  // Deliberately its own set of variables/overlays (rt*), never sharing
  // state with the New Order (st*) flow above.
  //
  // Revised 22 Sep 2026 ("Redesign Returns: alokasi per-lot"): the qty on
  // each product line is no longer priced/validated as one aggregate number.
  // It is auto-allocated (FIFO, oldest pickup first) across the customer's
  // actual pickups (list_return_price_options.php now returns pickups, not
  // distinct prices), and the user can correct that allocation by hand —
  // splitting a return across several pickups is the normal case, not an
  // edge case. Each allocation keeps its own price, defaulted to what that
  // pickup charged but freely editable. See PROJECT_NOTES.md for the full
  // rationale and the exact server-side contract (create_return.php).
  // ==========================================================
  var rtCustomer   = document.getElementById('rtCustomer');
  var rtMessage    = document.getElementById('rtMessage');
  var btnRtRead    = document.getElementById('btnRtRead');
  var rtReadError  = document.getElementById('rtReadError');
  var rtParsedBox  = document.getElementById('rtParsedBox');
  var rtDriver     = document.getElementById('rtDriver');
  var rtPolice     = document.getElementById('rtPolice');
  var rtItemList   = document.getElementById('rtItemList');
  var rtItemEmpty  = document.getElementById('rtItemEmpty');
  var rtIgnoredBox = document.getElementById('rtIgnoredBox');
  var rtReturnDate = document.getElementById('rtReturnDate');
  var rtInvoiceSelect = document.getElementById('rtInvoiceSelect');
  var rtReviewError = document.getElementById('rtReviewError');
  var btnRtReview  = document.getElementById('btnRtReview');
  var rtSuccessBox = document.getElementById('rtSuccessBox');

  var rtProductLine        = document.getElementById('rtProductLine');
  var rtProductSelect      = document.getElementById('rtProductSelect');
  var rtProductRememberBox = document.getElementById('rtProductRememberBox');
  var rtProductRemember    = document.getElementById('rtProductRemember');
  var rtProductWording     = document.getElementById('rtProductWording');
  var rtProductError       = document.getElementById('rtProductError');
  var btnRtProductSave     = document.getElementById('btnRtProductSave');

  var rtConfirmBody  = document.getElementById('rtConfirmBody');
  var rtConfirmError = document.getElementById('rtConfirmError');
  var btnRtConfirmSave = document.getElementById('btnRtConfirmSave');

  var rtReverifyPassword = document.getElementById('rtReverifyPassword');
  var rtReverifyError    = document.getElementById('rtReverifyError');

  var rtItems        = []; // [{line, qty, product_text, logistic_id, activity_id, product_name, unit_label, available, movements, allocations}]
  // movements: pickups fetched for this item's product (from list_return_price_options.php), newest first.
  // allocations: [{source_movement_id, movement_date, label, qty, price}] — the user's current split, auto-seeded FIFO.
  var rtProducts      = []; // every product, sent by parse_order_message.php
  var rtUnknownQueue  = [];
  var rtPickerItem    = null;
  var rtSaving        = false;
  var rtPriceCache    = {}; // logistic_id -> pickups response, so re-rendering a row doesn't refetch

  function rtPost(url, data) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams(data).toString()
    }).then(function (r) { return r.json(); });
  }

  function resetReturnForm() {
    rtCustomer.value = '';
    rtMessage.value = '';
    rtItems = [];
    rtProducts = [];
    rtUnknownQueue = [];
    rtPickerItem = null;
    rtSaving = false;
    rtPriceCache = {};
    btnRtReview.disabled = true; // re-enabled once every line card is marked Reviewed
    btnRtRead.disabled = false;
    btnRtConfirmSave.disabled = false;
    rtParsedBox.style.display = 'none';
    rtDriver.value = '';
    rtPolice.value = '';
    rtItemList.innerHTML = '';
    rtItemEmpty.style.display = 'none';
    rtIgnoredBox.innerHTML = '';
    rtIgnoredBox.style.display = 'none';
    rtReturnDate.value = todayISO();
    rtInvoiceSelect.innerHTML = '<option value="">Auto (this customer\u2019s open invoice, or a new one)</option>';
    stHideError(rtReadError);
    stHideError(rtReviewError);
    stHideError(rtConfirmError);
    stHideError(rtProductError);
    rtSuccessBox.style.display = 'none';
    hide(rtProductOverlay);
    hide(rtConfirmOverlay);
    hide(rtReverifyOverlay);
  }

  // A price fetched for one customer must never leak into another customer's return.
  // Also refreshes the Invoice selector — this customer's open invoices may
  // be different from whichever customer was selected before.
  rtCustomer.addEventListener('change', function () {
    rtPriceCache = {};
    rtInvoiceSelect.innerHTML = '<option value="">Auto (this customer\u2019s open invoice, or a new one)</option>';
    var cid = rtCustomer.value;
    if (!cid) return;
    fetch('ajax/list_customer_orders.php?customer_id=' + encodeURIComponent(cid), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res.ok || rtCustomer.value !== cid) return; // customer changed again while this was in flight
        (res.data.invoices || []).filter(function (inv) { return inv.status === 'open'; })
          .forEach(function (inv) {
            var opt = document.createElement('option');
            opt.value = inv.id;
            opt.textContent = inv.invoice_number;
            rtInvoiceSelect.appendChild(opt);
          });
      })
      .catch(function () { /* leave only "Auto" — not fatal, same as before this feature existed */ });
  });

  // ---------- Read the message ----------
  btnRtRead.addEventListener('click', function () {
    stHideError(rtReadError);
    stHideError(rtReviewError);
    rtSuccessBox.style.display = 'none';

    if (!rtCustomer.value) { stShowError(rtReadError, 'Select a customer first.'); return; }
    if (!rtMessage.value.trim()) { stShowError(rtReadError, 'Paste the return message first.'); return; }

    btnRtRead.disabled = true;
    rtPost('ajax/parse_order_message.php', { message: rtMessage.value })
      .then(function (res) {
        btnRtRead.disabled = false;
        if (!res.ok) { stShowError(rtReadError, res.message || 'Could not read the message.'); return; }
        applyParsedReturn(res);
      })
      .catch(function () {
        btnRtRead.disabled = false;
        stShowError(rtReadError, 'Connection error.');
      });
  });

  function applyParsedReturn(res) {
    rtProducts = res.products || [];
    rtItems = (res.items || []).map(function (it) {
      return {
        line: it.line,
        qty: it.qty,
        product_text: it.product_text,
        logistic_id: it.logistic_id,
        activity_id: it.activity_id,
        product_name: it.product_name,
        unit_label: it.unit_label,
        available: null,
        movements: [],
        allocations: [],
        reviewed: false // per-card gate — see rtItemIsValid/updateRtReviewButtonState
      };
    });

    rtDriver.value = res.driver_name || '';
    rtPolice.value = res.police_number || '';

    rtIgnoredBox.innerHTML = '';
    var ignored = res.ignored || [];
    if (ignored.length) {
      var head = document.createElement('div');
      head.textContent = 'Skipped lines:';
      rtIgnoredBox.appendChild(head);
      ignored.forEach(function (g) {
        var d = document.createElement('div');
        d.textContent = '\u2022 ' + g.line + ' (' + stIgnoredReasonText(g.reason) + ')';
        d.style.wordBreak = 'break-word';
        rtIgnoredBox.appendChild(d);
      });
      rtIgnoredBox.style.display = 'block';
    } else {
      rtIgnoredBox.style.display = 'none';
    }

    rtParsedBox.style.display = 'block';
    renderRtItems();

    rtUnknownQueue = rtItems.filter(function (it) { return !it.logistic_id; });
    if (rtUnknownQueue.length) nextRtUnknown();
  }

  // ---------- Item rows: qty + which pickup(s) it's returned against ----------
  function rtLoadMovements(logisticId) {
    var key = String(logisticId);
    if (rtPriceCache[key]) return Promise.resolve(rtPriceCache[key]);
    var qs = new URLSearchParams({ customer_id: rtCustomer.value, logistic_id: logisticId }).toString();
    return fetch('ajax/list_return_price_options.php?' + qs, { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var data = res.ok ? res.data : { available: 0, movements: [] };
        rtPriceCache[key] = data;
        return data;
      })
      .catch(function () {
        return { available: 0, movements: [] };
      });
  }

  // FIFO seed: movements arrive newest-first, so walk from the back (oldest)
  // filling each pickup's remaining until the requested qty is covered.
  // Always seeds disposition:'good' (plain physical return) — the user
  // opts into "Defective" or "Price Adjustment" by hand per split, and any
  // such customization is wiped and reseeded whenever qty or the product
  // changes (existing behaviour, unchanged).
  function rtAutoAllocate(it) {
    it.allocations = [];
    var need = it.qty || 0;
    if (need <= 0) return;
    for (var i = it.movements.length - 1; i >= 0 && need > 0.0001; i--) {
      var m = it.movements[i];
      if (m.remaining <= 0.0001) continue;
      var take = Math.min(m.remaining, need);
      take = Math.round(take * 100) / 100;
      it.allocations.push({
        source_movement_id: m.movement_id,
        movement_date: m.movement_date,
        label: m.label,
        disposition: 'good',
        qty: take,
        price: m.price,
        new_price: null
      });
      need = Math.round((need - take) * 100) / 100;
    }
  }

  // All splits currently allocated against one specific pickup (0, 1, or
  // several — see "Kendala #1 & #2" in PROJECT_NOTES.md, 22 Sep 2026: one
  // pickup can be split across Good / Defective / Price Adjustment at once).
  function rtSplitsForMovement(it, movementId) {
    return (it.allocations || []).filter(function (a) { return a.source_movement_id === movementId; });
  }

  function rtAllocatedTotal(it) {
    return (it.allocations || []).reduce(function (s, a) { return Math.round((s + (a.qty || 0)) * 100) / 100; }, 0);
  }

  // Sum of qty per disposition-group for one pickup — 'good'/'defective'
  // compete for m.remaining (physical eligibility); 'adjust' competes
  // separately for m.remaining_adjustable (see list_return_price_options.php).
  // The two ceilings are independent, not additive — a unit that was
  // already price-adjusted earlier can still be physically returned later
  // (the discount doesn't remove it from the customer), so remaining and
  // remaining_adjustable are NOT the same pool.
  function rtMovementReturnQty(it, movementId) {
    return rtSplitsForMovement(it, movementId)
      .filter(function (a) { return a.disposition !== 'adjust'; })
      .reduce(function (s, a) { return Math.round((s + (a.qty || 0)) * 100) / 100; }, 0);
  }

  function rtMovementAdjustQty(it, movementId) {
    return rtSplitsForMovement(it, movementId)
      .filter(function (a) { return a.disposition === 'adjust'; })
      .reduce(function (s, a) { return Math.round((s + (a.qty || 0)) * 100) / 100; }, 0);
  }

  // A line is ready to be marked "Reviewed" only once it resolves to a real
  // product, has a quantity, its pickup allocations add up exactly to that
  // quantity, every allocated split has a valid price for its disposition,
  // and no pickup is over-allocated for either of its two independent caps
  // (m.remaining for good/defective, m.remaining_adjustable for adjust).
  // Mirrors the checks rtBuildPayloads does server-round-trip-side, kept
  // here so the per-card gate can run instantly without a network call.
  function rtItemIsValid(it) {
    if (!it.logistic_id) return false;
    if (!it.qty || it.qty <= 0) return false;
    var allocs = it.allocations || [];
    if (!allocs.length) return false;
    if (Math.abs(rtAllocatedTotal(it) - it.qty) >= 0.005) return false;
    for (var i = 0; i < allocs.length; i++) {
      var a = allocs[i];
      if (a.qty <= 0) continue;
      if (a.disposition === 'adjust') {
        var m = it.movements.filter(function (x) { return x.movement_id === a.source_movement_id; })[0];
        if (!a.new_price || a.new_price <= 0) return false;
        if (m && a.new_price >= m.price) return false; // must be a discount
      } else if (!a.price || a.price <= 0) {
        return false;
      }
    }
    for (var j = 0; j < it.movements.length; j++) {
      var mv = it.movements[j];
      if (rtMovementReturnQty(it, mv.movement_id) > mv.remaining + 0.0001) return false;
      if (rtMovementAdjustQty(it, mv.movement_id) > mv.remaining_adjustable + 0.0001) return false;
    }
    return true;
  }

  // Review Return stays disabled until every line card has been opened,
  // checked, and explicitly marked Reviewed — per user decision 22 Sep 2026.
  function updateRtReviewButtonState() {
    var ready = rtItems.length > 0 && rtItems.every(function (it) { return it.reviewed && rtItemIsValid(it); });
    btnRtReview.disabled = !ready;
  }

  function renderRtItems() {
    rtItemList.innerHTML = '';
    rtItemEmpty.style.display = rtItems.length ? 'none' : 'block';

    rtItems.forEach(function (it) {
      if (typeof it.reviewed !== 'boolean') it.reviewed = false;

      var card = document.createElement('div');
      card.className = 'rt-line-card';

      var head = document.createElement('div');
      var headTop = document.createElement('div');
      headTop.className = 'rt-line-head-top';

      var title = document.createElement('div');
      title.className = 'st-collapsible-title';

      var badge = document.createElement('span');
      badge.className = 'badge';

      headTop.appendChild(title);
      headTop.appendChild(badge);
      headTop.appendChild(stMakeChevron());
      head.appendChild(headTop);
      card.appendChild(head);

      var body = document.createElement('div');
      body.className = 'st-collapsible-body';
      card.appendChild(body);

      stBindCollapsible(card, head);
      rtItemList.appendChild(card);

      // Opening a card counts as reviewing it (per user decision 22 Sep
      // 2026) — no separate "Mark as Reviewed" button. Watched via class
      // mutation rather than the click handler itself, since stBindCollapsible
      // delays a plain click (to distinguish it from dblclick) before it
      // actually toggles .st-open.
      var reviewObserver = new MutationObserver(function () {
        if (card.classList.contains('st-open') && !it.reviewed) {
          it.reviewed = true;
          refreshCardState();
          updateRtReviewButtonState();
        }
      });
      reviewObserver.observe(card, { attributes: true, attributeFilter: ['class'] });

      var lineEl = document.createElement('div');
      lineEl.className = 'st-item-line';
      lineEl.textContent = it.line;

      var main = document.createElement('div');
      main.className = 'st-item-main';

      var name = document.createElement('div');
      name.className = 'st-item-name' + (it.logistic_id ? '' : ' unresolved');
      name.textContent = it.logistic_id ? it.product_name : 'Product not recognized';

      var qty = document.createElement('input');
      qty.type = 'text';
      qty.setAttribute('inputmode', 'decimal');
      qty.className = 'input st-item-qty';
      qty.placeholder = 'Qty';
      qty.value = (it.qty === null || it.qty === undefined) ? '' : fmtQty(it.qty);
      qty.addEventListener('input', function () {
        qty.value = qty.value.replace(/[^0-9.]/g, '');
        var n = parseNumberInput(qty.value);
        it.qty = isNaN(n) ? null : n;
        if (it.movements && it.movements.length) {
          rtAutoAllocate(it);
          renderRtAllocations(it, allocBox, availNote, refreshCardState);
        } else {
          rtUpdateAvailNote(it, availNote);
        }
        refreshCardState();
        updateRtReviewButtonState();
      });

      var unit = document.createElement('span');
      unit.className = 'st-item-unit';
      unit.textContent = it.unit_label || '';

      main.appendChild(name);
      main.appendChild(qty);
      main.appendChild(unit);

      if (!it.logistic_id) {
        var chooseBtn = document.createElement('button');
        chooseBtn.type = 'button';
        chooseBtn.className = 'btn btn-secondary st-mini-btn';
        chooseBtn.textContent = 'Choose';
        chooseBtn.addEventListener('click', function () { openRtProductPicker(it); });
        main.appendChild(chooseBtn);
      }

      var availNote = document.createElement('div');
      availNote.className = 'rt-item-avail';

      var allocBox = document.createElement('div');
      allocBox.className = 'rt-alloc-box';

      var statusMsg = document.createElement('div');
      statusMsg.className = 'empty-sub rt-line-status-msg';

      body.appendChild(lineEl);
      body.appendChild(main);
      body.appendChild(availNote);
      body.appendChild(allocBox);
      body.appendChild(statusMsg);

      function refreshCardState() {
        var qtyTxt = (it.qty === null || it.qty === undefined || it.qty === '')
          ? ''
          : (fmtQty(it.qty) + ' ' + (it.unit_label || '') + ' \u00d7 ');
        title.textContent = qtyTxt + (it.logistic_id ? it.product_name : 'Product not recognized');

        var valid = rtItemIsValid(it);
        card.classList.toggle('rt-line-reviewed', !!it.reviewed);
        badge.className = 'badge ' + (it.reviewed ? 'badge-success' : 'badge-warning');
        badge.textContent = it.reviewed ? 'Reviewed' : 'Needs review';

        statusMsg.style.display = valid ? 'none' : 'block';
        statusMsg.textContent = valid ? '' : 'Complete the quantity and pickup allocation for this line before it can be saved.';
      }

      refreshCardState();
      if (it.logistic_id) rtFillAllocations(it, allocBox, availNote, refreshCardState);
    });

    updateRtReviewButtonState();
  }

  function rtUpdateAvailNote(it, availNote) {
    if (it.available === null || it.available === undefined) return;
    var over = it.qty !== null && it.qty !== undefined && it.qty > it.available + 0.0001;
    availNote.classList.toggle('rt-item-avail-bad', !!over);
    availNote.textContent = it.available <= 0
      ? 'Never taken by this customer \u2014 cannot be returned.'
      : 'Available to return: ' + fmtQty(it.available) + ' ' + (it.unit_label || '')
        + (over ? ' \u2014 exceeds what is available' : '');
  }

  // Fetches this product's pickups (once, cached), auto-seeds the FIFO
  // allocation for the qty already typed, then renders the editable rows.
  function rtFillAllocations(it, allocBox, availNote, onChange) {
    availNote.textContent = 'Loading pickup history\u2026';
    rtLoadMovements(it.logistic_id).then(function (data) {
      it.available = data.available;
      it.movements = data.movements || [];
      rtAutoAllocate(it);
      renderRtAllocations(it, allocBox, availNote, onChange);
      if (onChange) onChange();
    });
  }

  // One block per pickup: label + BOTH independent remaining figures, then
  // one row per split allocated against it (usually one, but "Kendala #1 &
  // #2" in PROJECT_NOTES.md, 22 Sep 2026 allows several — e.g. half of a
  // pickup returned Defective, the other half Price Adjustment). Each row's
  // disposition (Good / Defective / Price Adjustment) picks which fields
  // apply and which ceiling it's checked against on save.
  function renderRtAllocations(it, allocBox, availNote, onChange) {
    allocBox.innerHTML = '';
    rtUpdateAvailNote(it, availNote);

    if (!it.movements.length) {
      return; // availNote above already says "Never taken..." when available <= 0
    }

    it.movements.forEach(function (m) {
      var block = document.createElement('div');
      block.className = 'rt-alloc-row' + (m.disabled ? ' rt-alloc-disabled' : '');
      block.style.flexDirection = 'column';
      block.style.alignItems = 'stretch';

      var head = document.createElement('div');
      head.style.display = 'flex';
      head.style.justifyContent = 'space-between';
      head.style.alignItems = 'center';
      head.style.gap = 'var(--space-2)';

      var lbl = document.createElement('div');
      lbl.className = 'rt-alloc-label';
      lbl.textContent = formatPriceDate(m.movement_date) + (m.label ? ' \u2014 ' + m.label : '')
        + ' \u00b7 remaining to return ' + fmtQty(m.remaining)
        + ' \u00b7 remaining to adjust ' + fmtQty(m.remaining_adjustable) + ' ' + (it.unit_label || '');
      head.appendChild(lbl);

      if (!m.disabled) {
        var addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'btn btn-secondary st-mini-btn';
        addBtn.textContent = '+ Split';
        addBtn.title = 'Add another split against this same pickup (e.g. part Defective, part Price Adjustment)';
        addBtn.addEventListener('click', function () {
          it.allocations.push({
            source_movement_id: m.movement_id,
            movement_date: m.movement_date,
            label: m.label,
            disposition: 'good',
            qty: 0,
            price: m.price,
            new_price: null
          });
          renderRtAllocations(it, allocBox, availNote, onChange);
          if (onChange) onChange();
          updateRtReviewButtonState();
        });
        head.appendChild(addBtn);
      }

      block.appendChild(head);

      // Always keep at least one editable split per eligible pickup (unless
      // fully disabled) so the user can type a qty straight away, same as
      // before this rewrite — "+ Split" above is only needed for a SECOND
      // (or further) split against the same pickup.
      if (!m.disabled && rtSplitsForMovement(it, m.movement_id).length === 0) {
        it.allocations.push({
          source_movement_id: m.movement_id,
          movement_date: m.movement_date,
          label: m.label,
          disposition: 'good',
          qty: 0,
          price: m.price,
          new_price: null
        });
      }

      var splits = rtSplitsForMovement(it, m.movement_id);
      splits.forEach(function (alloc) {
        block.appendChild(rtBuildSplitRow(it, m, alloc, allocBox, availNote, onChange));
      });

      allocBox.appendChild(block);
    });

    var totalRow = document.createElement('div');
    totalRow.className = 'rt-alloc-total';
    allocBox.appendChild(totalRow);
    rtUpdateAllocTotal(it, allocBox);
  }

  // One split row: disposition select + qty + (return price OR new price,
  // toggled by disposition) + remove button. Keystrokes mutate the
  // allocation object directly and only refresh the running totals — a
  // full renderRtAllocations() only happens on structural changes (+ Split
  // / remove), so typing never loses focus.
  function rtBuildSplitRow(it, m, alloc, allocBox, availNote, onChange) {
    var row = document.createElement('div');
    row.className = 'rt-alloc-row';
    row.style.marginLeft = 'var(--space-3, 12px)';

    var dispSel = document.createElement('select');
    dispSel.className = 'select rt-alloc-disposition';
    var options = [['good', 'Good (return)'], ['defective', 'Defective (return)']];
    if (m.remaining_adjustable > 0.0001 || alloc.disposition === 'adjust') {
      options.push(['adjust', 'Price Adjustment (kept by customer)']);
    }
    options.forEach(function (o) {
      var opt = document.createElement('option');
      opt.value = o[0];
      opt.textContent = o[1];
      dispSel.appendChild(opt);
    });
    dispSel.value = alloc.disposition || 'good';
    dispSel.disabled = !!m.disabled;

    var qtyInput = document.createElement('input');
    qtyInput.type = 'text';
    qtyInput.setAttribute('inputmode', 'decimal');
    qtyInput.className = 'input rt-alloc-qty';
    qtyInput.placeholder = 'Qty';
    qtyInput.disabled = !!m.disabled;
    qtyInput.value = alloc.qty ? fmtQty(alloc.qty) : '';

    var priceInput = document.createElement('input');
    priceInput.type = 'text';
    priceInput.setAttribute('inputmode', 'decimal');
    priceInput.className = 'input rt-alloc-price input-number-comma';
    priceInput.title = 'Return price for this line \u2014 defaults to the price it was taken at, editable';
    priceInput.disabled = !!m.disabled;
    priceInput.value = formatNumberInput(fmtQty(alloc.price || m.price));
    initNumberCommaInput(priceInput);

    var newPriceInput = document.createElement('input');
    newPriceInput.type = 'text';
    newPriceInput.setAttribute('inputmode', 'decimal');
    newPriceInput.className = 'input rt-alloc-price input-number-comma';
    newPriceInput.title = 'New (lower) price \u2014 original was ' + formatIDR(m.price);
    newPriceInput.placeholder = 'New price (was ' + formatIDR(m.price) + ')';
    newPriceInput.disabled = !!m.disabled;
    if (alloc.new_price) newPriceInput.value = formatNumberInput(fmtQty(alloc.new_price));
    initNumberCommaInput(newPriceInput);

    function syncFieldVisibility() {
      var isAdjust = dispSel.value === 'adjust';
      priceInput.style.display = isAdjust ? 'none' : '';
      newPriceInput.style.display = isAdjust ? '' : 'none';
    }
    syncFieldVisibility();

    dispSel.addEventListener('change', function () {
      var wasAdjust = alloc.disposition === 'adjust';
      alloc.disposition = dispSel.value;
      if (dispSel.value === 'adjust' && !wasAdjust) {
        alloc.price = m.price; // keep old_price accurate even if it had been hand-edited as a return price
      }
      syncFieldVisibility();
      if (onChange) onChange();
      updateRtReviewButtonState();
    });

    qtyInput.addEventListener('input', function () {
      qtyInput.value = qtyInput.value.replace(/[^0-9.]/g, '');
      var n = parseNumberInput(qtyInput.value);
      alloc.qty = isNaN(n) ? 0 : n;
      rtUpdateAllocTotal(it, allocBox);
      if (onChange) onChange();
      updateRtReviewButtonState();
    });

    priceInput.addEventListener('input', function () {
      var n = parseNumberInput(priceInput.value);
      alloc.price = isNaN(n) ? m.price : n;
      if (onChange) onChange();
      updateRtReviewButtonState();
    });

    newPriceInput.addEventListener('input', function () {
      var n = parseNumberInput(newPriceInput.value);
      alloc.new_price = isNaN(n) ? null : n;
      if (onChange) onChange();
      updateRtReviewButtonState();
    });

    var removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = 'btn btn-secondary st-mini-btn';
    removeBtn.textContent = '\u00d7';
    removeBtn.title = 'Remove this split';
    removeBtn.disabled = !!m.disabled;
    removeBtn.addEventListener('click', function () {
      var idx = it.allocations.indexOf(alloc);
      if (idx >= 0) it.allocations.splice(idx, 1);
      renderRtAllocations(it, allocBox, availNote, onChange);
      if (onChange) onChange();
      updateRtReviewButtonState();
    });

    row.appendChild(dispSel);
    row.appendChild(qtyInput);
    row.appendChild(priceInput);
    row.appendChild(newPriceInput);
    row.appendChild(removeBtn);
    return row;
  }

  function rtUpdateAllocTotal(it, allocBox) {
    var totalRow = allocBox.querySelector('.rt-alloc-total');
    if (!totalRow) return;
    var allocated = rtAllocatedTotal(it);
    var need = it.qty || 0;
    var ok = Math.abs(allocated - need) < 0.005;
    totalRow.classList.toggle('rt-item-avail-bad', !ok);
    totalRow.textContent = 'Allocated ' + fmtQty(allocated) + ' of ' + fmtQty(need) + ' requested'
      + (ok ? '' : ' \u2014 must match exactly before this return can be saved');
  }

  // ---------- "Which product is this?" (mirrors New Order's picker) ----------
  function nextRtUnknown() {
    while (rtUnknownQueue.length && rtUnknownQueue[0].logistic_id) rtUnknownQueue.shift();
    if (rtUnknownQueue.length) openRtProductPicker(rtUnknownQueue[0]);
  }

  function openRtProductPicker(item) {
    rtPickerItem = item;
    stHideError(rtProductError);
    rtProductLine.textContent = 'Line: ' + item.line;

    rtProductSelect.innerHTML = '<option value="">-- select product --</option>';
    rtProducts.forEach(function (p) {
      var opt = document.createElement('option');
      opt.value = p.logistic_id;
      opt.textContent = p.activity_name;
      rtProductSelect.appendChild(opt);
    });

    rtProductRememberBox.style.display = item.product_text ? 'block' : 'none';
    rtProductRemember.checked = true;
    rtProductWording.textContent = item.product_text || '';
    show(rtProductOverlay);
  }

  document.getElementById('btnRtProductSkip').addEventListener('click', function () {
    hide(rtProductOverlay);
    if (rtUnknownQueue.length && rtUnknownQueue[0] === rtPickerItem) rtUnknownQueue.shift();
    rtPickerItem = null;
    renderRtItems();
    nextRtUnknown();
  });

  btnRtProductSave.addEventListener('click', function () {
    stHideError(rtProductError);
    var item = rtPickerItem;
    if (!item) return;

    var lid = rtProductSelect.value;
    if (!lid) { stShowError(rtProductError, 'Select a product.'); return; }
    var p = rtProducts.filter(function (x) { return String(x.logistic_id) === lid; })[0];
    if (!p) { stShowError(rtProductError, 'Product was not found.'); return; }

    var remember = !!item.product_text && rtProductRemember.checked;

    function apply() {
      var wording = item.product_text;
      function assign(o) {
        o.logistic_id = p.logistic_id;
        o.activity_id = p.activity_id;
        o.product_name = p.activity_name;
        o.unit_label = p.unit_label;
      }
      assign(item);
      if (remember) {
        rtItems.forEach(function (o) {
          if (!o.logistic_id && o.product_text === wording) assign(o);
        });
      }
      hide(rtProductOverlay);
      rtPickerItem = null;
      renderRtItems();
      nextRtUnknown();
    }

    if (!remember) { apply(); return; }

    btnRtProductSave.disabled = true;
    rtPost('ajax/save_order_alias.php', { logistic_id: p.logistic_id, alias_text: item.product_text })
      .then(function (res) {
        btnRtProductSave.disabled = false;
        if (!res.ok) { stShowError(rtProductError, res.message || 'Could not save the wording.'); return; }
        apply();
      })
      .catch(function () {
        btnRtProductSave.disabled = false;
        stShowError(rtProductError, 'Connection error.');
      });
  });

  // ---------- Review -> Confirm -> password re-check -> Save ----------
  function rtBuildPayloads(dryRun) {
    if (!rtCustomer.value) { stShowError(rtReviewError, 'Select a customer.'); return null; }
    if (!rtItems.length) { stShowError(rtReviewError, 'There are no product lines in this return.'); return null; }
    if (!rtReturnDate.value) { stShowError(rtReviewError, 'Select the date.'); return null; }

    var returnItems = [];
    var adjustItems = [];

    for (var i = 0; i < rtItems.length; i++) {
      var it = rtItems[i];
      if (!it.logistic_id) {
        stShowError(rtReviewError, 'Choose a product for every line, or remove the line.');
        return null;
      }
      if (!it.qty || it.qty <= 0) {
        stShowError(rtReviewError, 'Enter a quantity for every line.');
        return null;
      }
      var allocs = it.allocations || [];
      if (!allocs.length) {
        stShowError(rtReviewError, 'Choose what happens to every unit of "' + (it.product_name || 'this line') + '" (Good / Defective / Price Adjustment).');
        return null;
      }
      if (Math.abs(rtAllocatedTotal(it) - it.qty) >= 0.005) {
        stShowError(rtReviewError, 'For "' + (it.product_name || 'this line')
          + '", the allocated splits must add up to exactly the requested quantity.');
        return null;
      }

      var cleanReturnAllocs = [];
      var cleanAdjustAllocs = [];
      for (var j = 0; j < allocs.length; j++) {
        var a = allocs[j];
        if (!a.qty || a.qty <= 0) continue;
        if (a.disposition === 'adjust') {
          if (!a.new_price || a.new_price <= 0) {
            stShowError(rtReviewError, 'Enter a new price above zero for every Price Adjustment split.');
            return null;
          }
          cleanAdjustAllocs.push({
            source_movement_id: a.source_movement_id,
            qty: a.qty,
            old_price: a.price, // the pickup's own price, kept in sync — see the disposition <select>'s change handler
            new_price: a.new_price
          });
        } else {
          if (!a.price || a.price <= 0) {
            stShowError(rtReviewError, 'Enter a price above zero for every return split.');
            return null;
          }
          cleanReturnAllocs.push({
            source_movement_id: a.source_movement_id,
            qty: a.qty,
            price: a.price,
            restock_bucket: a.disposition === 'defective' ? 'defective' : 'normal'
          });
        }
      }
      if (cleanReturnAllocs.length) returnItems.push({ logistic_id: it.logistic_id, allocations: cleanReturnAllocs });
      if (cleanAdjustAllocs.length) adjustItems.push({ logistic_id: it.logistic_id, allocations: cleanAdjustAllocs });
    }

    if (!returnItems.length && !adjustItems.length) {
      stShowError(rtReviewError, 'Nothing to save \u2014 every line has zero quantity allocated.');
      return null;
    }

    var driver = rtDriver.value.trim().toUpperCase();
    var police = rtPolice.value.trim().toUpperCase();
    // Empty string = old behaviour (server reuses the latest open invoice,
    // or creates a new one). Only sent as non-empty when the user picked a
    // specific invoice from rtInvoiceSelect (customer has 2+ open invoices).
    var invoiceId = rtInvoiceSelect.value;

    // Two independent payloads, one per endpoint — see "Kendala #1 & #2" in
    // PROJECT_NOTES.md, 22 Sep 2026: a return and a price adjustment are
    // deliberately separate transactions (create_return.php /
    // create_price_adjustment.php), even when both come from splitting the
    // very same pickup in this one screen. Either can be null if this
    // return has no lines of that kind at all.
    return {
      returnPayload: returnItems.length ? {
        customer_id: rtCustomer.value,
        return_date: rtReturnDate.value,
        driver_name: driver,
        police_number: police,
        invoice_id: invoiceId,
        items: JSON.stringify(returnItems),
        dry_run: dryRun ? '1' : '0'
      } : null,
      adjustPayload: adjustItems.length ? {
        customer_id: rtCustomer.value,
        adjustment_date: rtReturnDate.value,
        driver_name: driver,
        police_number: police,
        invoice_id: invoiceId,
        items: JSON.stringify(adjustItems),
        dry_run: dryRun ? '1' : '0'
      } : null
    };
  }

  function rtNotReturnableMessage(items) {
    return (items || []).map(function (m) { return m.reason; }).join('\n');
  }

  function rtNotAdjustableMessage(items) {
    return (items || []).map(function (m) { return m.reason; }).join('\n');
  }

  function rtReview() {
    stHideError(rtReviewError);
    var built = rtBuildPayloads(true);
    if (!built) return;

    btnRtReview.disabled = true;
    Promise.all([
      built.returnPayload ? rtPost('ajax/create_return.php', built.returnPayload) : Promise.resolve(null),
      built.adjustPayload ? rtPost('ajax/create_price_adjustment.php', built.adjustPayload) : Promise.resolve(null)
    ]).then(function (results) {
      btnRtReview.disabled = false;
      var retRes = results[0];
      var adjRes = results[1];

      if (retRes && !retRes.ok) {
        if (retRes.code === 'not_returnable') { stShowError(rtReviewError, rtNotReturnableMessage(retRes.items)); return; }
        stShowError(rtReviewError, retRes.message || 'Could not review the return.');
        return;
      }
      if (adjRes && !adjRes.ok) {
        if (adjRes.code === 'not_adjustable') { stShowError(rtReviewError, rtNotAdjustableMessage(adjRes.items)); return; }
        stShowError(rtReviewError, adjRes.message || 'Could not review the price adjustment.');
        return;
      }

      showRtConfirm(retRes ? retRes.ret : null, adjRes ? adjRes.adj : null);
    }).catch(function () {
      btnRtReview.disabled = false;
      stShowError(rtReviewError, 'Connection error.');
    });
  }

  btnRtReview.addEventListener('click', rtReview);

  // ret and/or adj — whichever this return actually has lines for. Shown
  // as two sections in the SAME confirm window so the user sees the whole
  // picture (e.g. scenario: 5 units returned Defective + 5 units Price
  // Adjusted, all from one pickup) before either is saved.
  function showRtConfirm(ret, adj) {
    stHideError(rtConfirmError);
    rtConfirmBody.innerHTML = '';

    var head = ret || adj;
    stAddRow(rtConfirmBody, 'Customer', head.customer.name);
    stAddRow(rtConfirmBody, 'Date', formatPriceDate(ret ? ret.return_date : adj.adjustment_date));
    stAddRow(rtConfirmBody, 'Driver', head.driver_name || '-');
    stAddRow(rtConfirmBody, 'Police Number', head.police_number || '-');

    // ret.invoice / adj.invoice is null when there was no open invoice to
    // reduce — the amount instead goes to customers.credit_balance (see
    // PROJECT_NOTES.md §8, "Kredit customer"). Each side carries its own
    // invoice-or-credit independently (a return and a price adjustment in
    // the same screen could in theory land on different invoices), but we
    // only show one "Invoice"/"Credit" row for the pair, preferring ret's.
    var invoiceSide = ret && ret.invoice ? ret.invoice : (adj && adj.invoice ? adj.invoice : null);
    var creditSide  = ret && ret.credit ? ret.credit : (adj && adj.credit ? adj.credit : null);

    if (invoiceSide) {
      stAddRow(rtConfirmBody, 'Invoice', invoiceSide.number + (invoiceSide.is_new ? ' (new)' : ''));
    } else if (creditSide) {
      stAddRow(rtConfirmBody, 'Invoice', 'None \u2014 goes to customer credit');
    }

    var totalBefore  = invoiceSide ? invoiceSide.total_before : 0;
    var grandReturn  = ret ? ret.grand_total : 0;
    var grandAdjust  = adj ? adj.grand_discount : 0;

    if (ret) {
      var lbl1 = document.createElement('div');
      lbl1.className = 'st-section-label';
      lbl1.textContent = 'Products Returned';
      rtConfirmBody.appendChild(lbl1);

      ret.items.forEach(function (ln) {
        var box = document.createElement('div');
        box.className = 'st-mov';

        var top = document.createElement('div');
        top.className = 'st-mov-top';
        var nm = document.createElement('div');
        nm.style.fontWeight = '600';
        nm.textContent = ln.product_name;
        var tot = document.createElement('div');
        tot.textContent = '\u2212 ' + formatIDR(ln.total_price);
        top.appendChild(nm);
        top.appendChild(tot);

        var sub = document.createElement('div');
        sub.className = 'st-mov-sub';
        sub.textContent = fmtQty(ln.qty) + ' ' + (ln.unit_label || '')
          + ' \u00b7 stock ' + fmtQty(ln.remaining_before) + ' \u2192 ' + fmtQty(ln.remaining_after);

        box.appendChild(top);
        box.appendChild(sub);

        (ln.allocations || []).forEach(function (al) {
          var line = document.createElement('div');
          line.className = 'st-mov-sub';
          line.style.paddingLeft = 'var(--space-3, 12px)';
          line.textContent = '\u2022 ' + fmtQty(al.qty) + ' \u00d7 ' + formatIDR(al.price)
            + ' from ' + formatPriceDate(al.source_movement_date)
            + (al.restock_bucket === 'defective' ? ' \u2014 restocked as defective' : '');
          box.appendChild(line);
        });

        rtConfirmBody.appendChild(box);
      });

      stAddRow(rtConfirmBody, 'This Return', '\u2212 ' + formatIDR(grandReturn));
    }

    if (adj) {
      var lbl2 = document.createElement('div');
      lbl2.className = 'st-section-label';
      lbl2.textContent = 'Price Adjustments (kept by customer)';
      rtConfirmBody.appendChild(lbl2);

      adj.items.forEach(function (ln) {
        var box = document.createElement('div');
        box.className = 'st-mov';

        var top = document.createElement('div');
        top.className = 'st-mov-top';
        var nm = document.createElement('div');
        nm.style.fontWeight = '600';
        nm.textContent = ln.product_name;
        var tot = document.createElement('div');
        tot.textContent = '\u2212 ' + formatIDR(ln.discount_total);
        top.appendChild(nm);
        top.appendChild(tot);

        var sub = document.createElement('div');
        sub.className = 'st-mov-sub';
        sub.textContent = fmtQty(ln.qty) + ' ' + (ln.unit_label || '') + ' kept by the customer, price reduced';

        box.appendChild(top);
        box.appendChild(sub);

        (ln.allocations || []).forEach(function (al) {
          var line = document.createElement('div');
          line.className = 'st-mov-sub';
          line.style.paddingLeft = 'var(--space-3, 12px)';
          line.textContent = '\u2022 ' + fmtQty(al.qty) + ' \u00d7 (' + formatIDR(al.old_price) + ' \u2192 ' + formatIDR(al.new_price) + ')'
            + ' from ' + formatPriceDate(al.source_movement_date);
          box.appendChild(line);
        });

        rtConfirmBody.appendChild(box);
      });

      stAddRow(rtConfirmBody, 'This Price Adjustment', '\u2212 ' + formatIDR(grandAdjust));
    }

    var sep = document.createElement('div');
    sep.className = 'st-section-label';
    sep.textContent = 'Total';
    rtConfirmBody.appendChild(sep);
    if (invoiceSide) {
      stAddRow(rtConfirmBody, 'Invoice Total After', formatIDR(totalBefore - grandReturn - grandAdjust));
    } else if (creditSide) {
      stAddRow(rtConfirmBody, 'Credit Balance After', formatIDR(creditSide.balance_after));
    }

    show(rtConfirmOverlay);
  }

  document.getElementById('btnRtConfirmCancel').addEventListener('click', function () {
    hide(rtConfirmOverlay);
  });

  // Confirm & Save does not write anything by itself — it opens the
  // password re-check first (returns and price adjustments move goods
  // and/or money, treated like the other sensitive actions in this app),
  // and the actual save calls happen only after that succeeds.
  btnRtConfirmSave.addEventListener('click', function () {
    if (rtSaving) return;
    var built = rtBuildPayloads(false);
    if (!built) { hide(rtConfirmOverlay); return; }
    hide(rtConfirmOverlay);
    rtReverifyPassword.value = '';
    rtReverifyError.style.display = 'none';
    show(rtReverifyOverlay);
    rtReverifyPassword.focus();
  });

  document.getElementById('btnRtReverifyCancel').addEventListener('click', function () {
    hide(rtReverifyOverlay);
  });

  function submitRtReverify() {
    var pwd = rtReverifyPassword.value;
    rtReverifyError.style.display = 'none';
    if (!pwd) {
      stShowError(rtReverifyError, 'Password is required.');
      return;
    }
    rtPost('ajax/verify_password.php', { password: pwd })
      .then(function (res) {
        if (!res.ok) {
          stShowError(rtReverifyError, res.message || 'Wrong password.');
          return;
        }
        hide(rtReverifyOverlay);
        rtSaveReturn();
      })
      .catch(function () {
        stShowError(rtReverifyError, 'Connection error.');
      });
  }

  document.getElementById('btnRtReverifyConfirm').addEventListener('click', submitRtReverify);
  rtReverifyPassword.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); submitRtReverify(); }
  });

  // Two separate endpoints, two separate DB transactions (user decision,
  // 22 Sep 2026 — create_price_adjustment.php is deliberately its own
  // endpoint, not a mode flag on create_return.php). Saved SEQUENTIALLY,
  // return first: if a pickup is split between a return and a price
  // adjustment, the adjustment's own server-side eligibility check
  // (remaining_adjustable) needs the return's rows to already exist so it
  // can't double-allocate the same units. This means the two are NOT
  // atomic together — if the return succeeds but the adjustment then
  // fails, the return stays saved. That partial-success case is reported
  // to the user explicitly below rather than silently swallowed.
  function rtSaveReturn() {
    if (rtSaving) return;
    var built = rtBuildPayloads(false);
    if (!built) return;

    rtSaving = true;
    var retCall = built.returnPayload ? rtPost('ajax/create_return.php', built.returnPayload) : Promise.resolve(null);

    retCall.then(function (retRes) {
      if (retRes && !retRes.ok) {
        rtSaving = false;
        if (retRes.code === 'not_returnable') {
          alert(rtNotReturnableMessage(retRes.items));
        } else {
          alert(retRes.message || 'Failed to save the return.');
        }
        return;
      }

      var adjCall = built.adjustPayload ? rtPost('ajax/create_price_adjustment.php', built.adjustPayload) : Promise.resolve(null);
      adjCall.then(function (adjRes) {
        rtSaving = false;

        if (adjRes && !adjRes.ok) {
          var prefix = retRes
            ? 'The RETURN part was saved, but the PRICE ADJUSTMENT part failed: '
            : 'Failed to save the price adjustment: ';
          var detail = adjRes.code === 'not_adjustable' ? rtNotAdjustableMessage(adjRes.items) : (adjRes.message || 'unknown error');
          alert(prefix + detail + (retRes ? '\n\nPlease check the Customers tab, and retry the price adjustment separately if needed.' : ''));
          resetReturnForm();
          loadStCustomers();
          return;
        }

        var parts = [];
        if (retRes) parts.push('Return \u2212' + formatIDR(retRes.ret.grand_total));
        if (adjRes) parts.push('Price Adjustment \u2212' + formatIDR(adjRes.adj.grand_discount));
        // invoice is null when this landed on the customer's credit balance
        // instead (no open invoice to reduce) — see create_return.php's
        // header comment.
        var invoiceSide  = retRes && retRes.ret.invoice ? retRes.ret.invoice : (adjRes && adjRes.adj.invoice ? adjRes.adj.invoice : null);
        var invoiceLabel = invoiceSide ? ('Invoice ' + invoiceSide.number) : 'Customer credit';
        var customerName = retRes ? retRes.ret.customer.name : adjRes.adj.customer.name;
        var summary = 'Saved \u2014 ' + customerName + ' \u00b7 ' + invoiceLabel + ' \u00b7 ' + parts.join(' \u00b7 ');

        resetReturnForm(); // also closes the fly windows
        rtSuccessBox.textContent = summary;
        rtSuccessBox.style.display = 'block';
        loadStCustomers();
      }).catch(function () {
        rtSaving = false;
        alert((retRes ? 'The return was saved, but a' : 'A') + ' connection error occurred while saving the price adjustment. Please check the Customers tab and retry if needed.');
        resetReturnForm();
        loadStCustomers();
      });
    }).catch(function () {
      rtSaving = false;
      alert('Connection error while saving.');
    });
  }

})();
</script>