<?php 
$pageTitle = "Stockist Pending Bills";
include 'view/layout/header.php'; 
?>
<link rel="stylesheet" href="<?= BASE_URL ?>config/config/sales-report.css">
<style>
/* ─── Base & Overflow Protection ───────────────────── */
.page-content,
.main-area {
    max-width: 100vw;
    overflow-x: hidden;
    background-color: #f8fafc;
}

/* ─── Filter & Action Bar ────────────────────────── */
.rpt-filter-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 14px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
}

.rpt-filter-bar { 
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px; 
    width: 100%;
}

.filter-select-wrap {
    flex: 1 1 220px;
    min-width: 0;
}

.rpt-filter-bar .select2-container {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.btn-search { 
    height: 36px;
    padding: 0 16px;
    font-size: 13px;
    font-weight: 600;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    white-space: nowrap;
}

.btn-pdf-compact {
    height: 36px;
    padding: 0 11px;
    font-size: 12px;
    font-weight: 600;
    border-radius: 6px;
    background-color: #dc2626;
    color: #ffffff;
    border: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    white-space: nowrap;
    transition: background-color 0.15s ease;
}

.btn-pdf-compact:hover {
    background-color: #b91c1c;
    color: #ffffff;
}

/* ─── Summary Strip ──────────────────────────────── */
.summary-strip {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 12px;
}

.summary-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 6px;
    text-align: center;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.summary-card.payable-highlight {
    background: #fffbeb;
    border-color: #fcd34d;
}

.summary-card small {
    display: block;
    font-size: 10px;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    font-weight: 600;
    margin-bottom: 2px;
}

.summary-card strong {
    font-size: 14px;
    font-variant-numeric: tabular-nums;
}

/* ─── Professional Compact Bills Table ───────────── */
.rpt-table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
}

.rpt-table-wrap { 
    width: 100%;
    overflow-x: auto; 
}

.rpt-table-wrap table.compact-bills-table {
    width: 100%;
    min-width: 100%;
    table-layout: fixed;
    border-collapse: collapse;
    margin-bottom: 0;
    font-size: 12px;
    font-variant-numeric: tabular-nums;
}

.compact-bills-table thead th {
    background-color: #1e293b !important;
    color: #f8fafc !important;
    font-size: 10.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 8px 6px !important;
    border-bottom: none;
    border-color: #334155;
    vertical-align: middle;
}

.compact-bills-table tbody td {
    padding: 8px 6px !important;
    border-bottom: 1px solid #f1f5f9;
    border-left: none;
    border-right: none;
    color: #1e293b;
    vertical-align: middle;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.compact-bills-table tbody tr:nth-child(even) {
    background-color: #f8fafc;
}

.compact-bills-table tbody tr:hover {
    background-color: #f1f5f9;
}

.compact-bills-table tbody td.col-payable {
    background-color: rgba(254, 243, 199, 0.45);
    font-weight: 700;
}

.compact-bills-table tfoot tr td {
    background-color: #f1f5f9 !important;
    border-top: 2px solid #cbd5e1 !important;
    padding: 8px 6px !important;
    font-size: 11.5px;
    font-weight: 700;
    vertical-align: middle;
}

.compact-bills-table tfoot tr td.col-payable-total {
    background-color: #f59e0b !important;
    color: #0f172a !important;
}

.bill-inv-no {
    font-weight: 700;
    color: #0f172a;
    display: block;
    line-height: 1.2;
}

.bill-inv-date {
    font-size: 10.5px;
    color: #64748b;
    display: block;
    margin-top: 1px;
}

.cd-pill {
    display: inline-block;
    font-size: 9px;
    font-weight: 600;
    padding: 1px 5px;
    border-radius: 4px;
    margin-top: 2px;
    line-height: 1.3;
}

.text-right, .text-end { text-align: right !important; }
.text-center { text-align: center !important; }

/* ─── Mobile Adjustments ─────────────────────────── */
@media (max-width: 768px) {
    .rpt-filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .filter-select-wrap {
        flex: 1 1 auto;
        width: 100%;
    }
    .filter-actions {
        width: 100%;
    }
    .btn-search {
        flex: 1;
    }
    .btn-pdf-compact {
        flex: 0 0 auto;
    }
    .summary-strip {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .rpt-table-wrap table.compact-bills-table {
        font-size: 10.5px !important;
    }
    .compact-bills-table thead th {
        font-size: 9.5px !important;
        padding: 7px 3px !important;
    }
    .compact-bills-table tbody td,
    .compact-bills-table tfoot tr td {
        padding: 6px 3px !important;
        line-height: 1.2;
    }
    .bill-inv-date {
        font-size: 9.5px;
    }
    .cd-pill {
        font-size: 8px;
        padding: 1px 4px;
    }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<div class="page-content">

    <!-- ── Filters (Stockist Only - Today's Date Auto Applied) ── -->
    <div class="rpt-filter-card">
        <div class="rpt-filter-bar">
            <div class="filter-select-wrap">
                <select id="stockist-select" class="filter-pill form-select">
                    <option value="">— Select Stockist —</option>
                    <?php 
                    $selected_stockist = $_GET['stockist_id'] ?? ($order_data['stockist_id'] ?? '');
                    if (!empty($stockists)):
                        foreach ($stockists as $s): 
                            $selected = ($s['stockist_id'] == $selected_stockist) ? 'selected' : '';
                    ?>
                        <option value="<?= htmlspecialchars($s['stockist_id']) ?>" <?= $selected ?>>
                            <?= htmlspecialchars($s['stockist_name']) ?>
                        </option>
                    <?php 
                        endforeach; 
                    endif;
                    ?>
                </select>
            </div>

            <div class="filter-actions">
                <button type="button" class="btn-search" onclick="fetchMrOutstanding()">
                    <i class="fa fa-search"></i> Search
                </button>
                <button type="button" id="btnDownloadPdf" class="btn-pdf-compact" style="display: none;" onclick="downloadOutstandingPdf()" title="Download PDF Statement">
                    <i class="fa fa-file-pdf"></i> PDF
                </button>
            </div>
        </div>
    </div>

    <!-- ── Printable PDF Wrapper ──────────────────────── -->
    <div id="printableOutstandingArea">
        <!-- PDF Header (Hidden on screen, shown inside exported PDF) -->
        <div id="pdfHeader" style="display: none; border-bottom: 2px solid #1e293b; padding-bottom: 8px; margin-bottom: 12px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h5 style="margin: 0; color: #0f172a; font-weight: 700;">Pending Bills & Payable Statement</h5>
                    <div style="font-size: 13px; margin-top: 3px; color: #334155;">
                        <strong>Stockist:</strong> <span id="pdfStockistName"></span>
                    </div>
                </div>
                <div style="text-align: right; font-size: 12px; color: #475569;">
                    <div><strong>Statement Date:</strong> <?= date('d-m-Y') ?></div>
                </div>
            </div>
        </div>

        <!-- ── Hand Delivery Banner & Summary Strip ────────── -->
        <div id="hdBannerContainer"></div>
        <div id="summaryStripContainer"></div>

        <!-- ── Bills Table ────────────────────────────────── -->
        <div class="rpt-table-card">
            <div class="rpt-table-wrap">
                <table class="table table-sm mb-0 align-middle compact-bills-table">
                    <thead>
                        <tr>
                            <th style="width: 22%;">Bill / Date</th>
                            <th class="text-end" style="width: 19%;">Net</th>
                            <th class="text-end" style="width: 18%;">Paid</th>
                            <th class="text-end" style="width: 20%;">CD / Rev</th>
                            <th class="text-end" style="width: 21%;">Payable</th>
                        </tr>
                    </thead>
                    <tbody id="billsTableBody">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Select a stockist above to view pending bills & payable amount.
                            </td>
                        </tr>
                    </tbody>
                    <tfoot id="billsTableFoot"></tfoot>
                </table>
            </div>
        </div>
    </div>

</div><!-- /.page-content -->

<?php include 'view/layout/footer.php'; ?>

<script>
const BASE_URL   = "<?= BASE_URL ?>";
const TODAY_DATE = "<?= date('Y-m-d') ?>";

$(document).ready(function() {
    $('#btnDownloadPdf').hide();
    if ($.fn.select2) {
        $('#stockist-select').select2({ width: '100%' });
    }

    $('#stockist-select').on('change', fetchMrOutstanding);

    if ($('#stockist-select').val()) {
        fetchMrOutstanding();
    }
});

function fetchMrOutstanding() {
    let stockistId = $('#stockist-select').val();
    $('#btnDownloadPdf').hide();

    if (!stockistId) {
        $('#hdBannerContainer').empty();
        $('#summaryStripContainer').empty();
        $('#billsTableBody').html('<tr><td colspan="5" class="text-center text-muted py-4">Select a stockist above to view pending bills & payable amount.</td></tr>');
        $('#billsTableFoot').empty();
        return;
    }

    $('#hdBannerContainer').empty();
    $('#summaryStripContainer').empty();
    $('#billsTableBody').html('<tr><td colspan="5" class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-1"></i> Loading pending bills...</td></tr>');
    $('#billsTableFoot').empty();

    $.get(BASE_URL + 'payment/get_outstanding', {
        stockist_id:  stockistId,
        date:         TODAY_DATE,
        payment_date: TODAY_DATE
    }, 
    function(res) {
        if (!res.success) {
            $('#billsTableBody').html(`<tr><td colspan="5" class="text-center text-danger py-3">${res.msg || 'Error fetching data.'}</td></tr>`);
            return;
        }

        let totalPending   = parseFloat(res.total_outstanding ?? res.outstanding ?? 0);
        let rawNetPayable  = parseFloat(res.net_payable ?? 0);
        let netPayable     = Math.round(rawNetPayable);
        let eligibleCd     = parseFloat(res.eligible_cd ?? 0);
        let totalPenalty   = parseFloat(res.total_penalty ?? 0);
        let isHandDelivery = parseInt(res.is_hand_delivery ?? 0) === 1;
        let bills          = res.bill_details || res.bills || [];

        if (isHandDelivery) {
            $('#hdBannerContainer').html(`
                <div class="alert alert-primary py-1 px-2 mb-2 small rounded-3">
                    <span class="badge bg-primary me-1">Hand Delivery</span>
                    ${res.cd_rule_note || 'Eligible for 4% CD up to 30 days.'}
                </div>
            `);
        }

        let payableLabel = netPayable < 0 ? 'Advance Credit' : 'Amt Payable';
        let payableColor = netPayable > 0 ? 'text-danger' : 'text-success';

        $('#summaryStripContainer').html(`
            <div class="summary-strip">
                <div class="summary-card">
                    <small>Pending Bal.</small>
                    <strong class="text-dark">₹${totalPending.toFixed(2)}</strong>
                </div>
                <div class="summary-card">
                    <small>CD Applied</small>
                    <strong class="text-success">- ₹${eligibleCd.toFixed(2)}</strong>
                </div>
                <div class="summary-card">
                    <small>CD Reversed</small>
                    <strong class="text-danger">+ ₹${totalPenalty.toFixed(2)}</strong>
                </div>
                <div class="summary-card payable-highlight">
                    <small class="text-dark">${payableLabel}</small>
                    <strong class="${payableColor}">₹${Math.abs(netPayable).toFixed(2)}</strong>
                </div>
            </div>
        `);

        if (bills.length === 0) {
            let msg = (totalPending < 0 || netPayable < 0)
                ? `Active Advance Credit: ₹${Math.abs(netPayable < 0 ? netPayable : totalPending).toFixed(2)}`
                : 'No pending bills found for this stockist.';
            $('#billsTableBody').html(`<tr><td colspan="5" class="text-center text-success fw-bold py-4"><i class="fa fa-check-circle me-1"></i> ${msg}</td></tr>`);
            return;
        }

        // Show compact PDF button only when bills exist
        $('#btnDownloadPdf').css('display', 'inline-flex');

        let rows = '';
        let sumNetAmt = 0, sumPaid = 0, sumCd = 0, sumReversed = 0;

        bills.forEach(b => {
            let isOB      = parseInt(b.is_opening_balance ?? 0) === 1;
            let pending   = parseFloat(b.pending_amount ?? 0);
            let isAdvance = (b.balance_type === 'credit' || pending < 0 || (b.inward_no && b.inward_no.includes('ADVANCE')));

            let grossAmt = parseFloat(b.gross_amount ?? b.grand_total ?? b.business_value ?? pending);
            let netAmt   = parseFloat(b.business_value ?? b.sub_total ?? grossAmt);
            let paidAmt  = parseFloat(b.paid_amt ?? 0);

            let eligible4    = parseFloat(b.eligible_4_cd ?? 0);
            let eligible2    = parseFloat(b.eligible_2_cd ?? 0);
            let cdApplicable = (eligible4 + eligible2 > 0) ? (eligible4 + eligible2) : parseFloat(b.eligible_cd ?? 0);

            let cdReversed        = parseFloat(b.penalty_amount ?? b.cd_penalty_amt ?? 0);
            let existingCdPercent = parseFloat(b.cd_percent ?? b.cd_applied_percent ?? 0);
            let already4          = parseFloat(b.already_4_cd ?? 0);
            let already2          = parseFloat(b.already_2_cd ?? 0);
            let alreadyCdAmount   = already4 + already2;
            let subTotal          = parseFloat(b.sub_total ?? 0);

            let billPayable = isAdvance
                ? Math.round(pending)
                : Math.round(pending - cdApplicable + cdReversed);

            let cdMergedHtml = '<span class="text-muted">—</span>';

            if (isOB) {
                cdMergedHtml = '<span class="cd-pill bg-info-subtle text-info-emphasis">OB</span>';
            } else if (isAdvance) {
                cdMergedHtml = '<span class="cd-pill bg-success-subtle text-success-emphasis">Advance</span>';
            } else {
                if (cdReversed > 0) {
                    let isDowngrade = (b.is_downgraded == 1 || b.downgraded == 1 || b.cd_status === 'downgraded');
                    if (!isDowngrade && existingCdPercent == 4) {
                        let fullDiscount = alreadyCdAmount > 0 ? alreadyCdAmount : (subTotal * 0.04);
                        if (fullDiscount > 0 && Math.abs(cdReversed - (fullDiscount / 2)) < Math.abs(cdReversed - fullDiscount)) {
                            isDowngrade = true;
                        }
                    }
                    let revBadge = isDowngrade
                        ? '<span class="cd-pill bg-warning-subtle text-warning-emphasis d-block">2% Late</span>'
                        : `<span class="cd-pill bg-danger-subtle text-danger-emphasis d-block">${existingCdPercent || 4}% Revoked</span>`;
                    cdMergedHtml = `<span class="text-danger fw-semibold">+₹${cdReversed.toFixed(2)}</span>${revBadge}`;
                } else if (cdApplicable > 0) {
                    let pct = (eligible4 > 0) ? 4 : 2;
                    cdMergedHtml = `
                        <span class="text-success fw-semibold">-₹${cdApplicable.toFixed(2)}</span>
                        <span class="cd-pill bg-success-subtle text-success-emphasis d-block">${pct}% CD</span>
                    `;
                } else if (existingCdPercent > 0) {
                    cdMergedHtml = `
                        <span class="text-muted fst-italic">${alreadyCdAmount > 0 ? '-₹' + alreadyCdAmount.toFixed(2) : 'In Bill'}</span>
                        <span class="cd-pill bg-secondary-subtle text-secondary-emphasis d-block">${existingCdPercent}% Given</span>
                    `;
                }
            }

            let rawDate   = (b.dispatch_date && b.dispatch_date.trim() !== '') ? b.dispatch_date : (b.inward_date || '-');
            let dateParts = rawDate.split(' ')[0].split('-');
            let shortDate = dateParts.length === 3 ? `${dateParts[2]}/${dateParts[1]}/${dateParts[0].substring(2)}` : rawDate;

            sumNetAmt   += netAmt;
            sumPaid     += paidAmt;
            sumCd       += cdApplicable;
            sumReversed += cdReversed;

            rows += `
                <tr class="${isAdvance ? 'table-success' : ''}">
                    <td>
                        <span class="bill-inv-no">${b.inward_no || 'OB'}</span>
                        <span class="bill-inv-date">${shortDate}</span>
                    </td>
                    <td class="text-end">₹${netAmt.toFixed(2)}</td>
                    <td class="text-end text-primary">₹${paidAmt.toFixed(2)}</td>
                    <td class="text-end">${cdMergedHtml}</td>
                    <td class="text-end col-payable ${billPayable < 0 ? 'text-success' : 'text-dark'}">
                        ₹${billPayable.toFixed(2)}
                    </td>
                </tr>
            `;
        });

        let footerCdHtml = `<span class="text-success d-block">-₹${sumCd.toFixed(2)}</span>`;
        if (sumReversed > 0) {
            footerCdHtml += `<span class="text-danger d-block">+₹${sumReversed.toFixed(2)}</span>`;
        }

        let footRow = `
            <tr>
                <td class="text-end text-uppercase" style="font-size: 10px;">Total:</td>
                <td class="text-end">₹${sumNetAmt.toFixed(2)}</td>
                <td class="text-end text-primary">₹${sumPaid.toFixed(2)}</td>
                <td class="text-end">${footerCdHtml}</td>
                <td class="text-end col-payable-total">₹${netPayable.toFixed(2)}</td>
            </tr>
        `;

        $('#billsTableBody').html(rows);
        $('#billsTableFoot').html(footRow);

    }, 'json').fail(function() {
        $('#billsTableBody').html('<tr><td colspan="5" class="text-center text-danger py-3">Server error fetching pending bills.</td></tr>');
    });
}

function downloadOutstandingPdf() {
    const stockistId = document.getElementById('stockist-select').value;
    if (!stockistId) {
        alert('Please select a stockist first.');
        return;
    }

    window.open(
        BASE_URL + "payment/pdf_outstanding"
        + "?stockist_id=" + encodeURIComponent(stockistId)
        + "&date=" + encodeURIComponent(TODAY_DATE),
        "_blank"
    );
}
</script>