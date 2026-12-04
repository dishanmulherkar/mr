<?php 
$isEditMode    = !empty($isEditMode);
$meetingStatus = $isEditMode ? ($editData['status'] ?? '') : '';
$isCompleted   = ($meetingStatus === 'Completed');
$isCancelled   = ($meetingStatus === 'Cancelled');
$pageTitle     = $isEditMode ? "Edit Meeting Settlement" : "Manage Meeting";
include 'view/layout/header.php'; 


function formatINR($num) {
    $num = (float)$num;
    $isNegative = $num < 0;
    $num = abs($num);
    
    $parts = explode('.', number_format($num, 2, '.', ''));
    $intPart = $parts[0];
    $decPart = $parts[1];
    
    if (strlen($intPart) > 3) {
        $lastThree = substr($intPart, -3);
        $restUnits = substr($intPart, 0, -3);
        $restUnits = preg_replace("/\B(?=(\d{2})+(?!\d))/", ",", $restUnits);
        $formatted = $restUnits . "," . $lastThree . "." . $decPart;
    } else {
        $formatted = $intPart . "." . $decPart;
    }
    
    return ($isNegative ? '-' : '') . $formatted;
}
?>

<style>
.meeting-footer{
    position:fixed; bottom:0; right:0; left:265px;   /* 335px = your sidebar width */
    background:#fff; border-top:2px solid #0d6efd; padding:10px 20px;
    display:flex; justify-content:space-between; align-items:center;
    gap:12px; flex-wrap:wrap; z-index:1030;
}
.footer-amounts{ display:flex; gap:28px; align-items:center; flex-wrap:wrap; }
.footer-big{ font-size:1.35em; }
.footer-actions{ display:flex; gap:8px; flex-wrap:wrap; }
@media (max-width: 991px){ .meeting-footer{ left:0; } }
</style>

<div id="container" class="container-fluid mt-3 mb-5">
    
    <?php if ($isCompleted || $isCancelled): ?>
        <div class="alert alert-<?= $isCompleted ? 'success' : 'danger' ?> py-2">
            <i class="fa fa-lock"></i> This meeting is <strong><?= htmlspecialchars($meetingStatus) ?></strong> and can no longer be edited.
        </div>
    <?php endif; ?>
    <div id="alertContainer"></div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h4 class="mb-0 text-primary fw-bold">
            <i class="fa fa-handshake"></i> 
            <?= $isEditMode ? "Edit Meeting Settlement (#" . htmlspecialchars($meeting_id) . ")" : "Manage Meeting - Bill Settlement" ?>
        </h4>
        <a href="<?= BASE_URL ?>meeting/meeting_list" class="btn btn-secondary btn-sm">
            <i class="fa fa-arrow-left"></i> Back to Meeting List
        </a>
    </div>
    <hr class="mt-1 mb-3">

    <input type="hidden" id="is_edit_mode" value="<?= $isEditMode ? '1' : '0' ?>">
    <input type="hidden" id="edit_meeting_id" value="<?= $isEditMode ? (int)$meeting_id : 0 ?>">
    <!-- Hidden MR ID auto-populated from selected HQ / Stockist so save payload remains intact -->
    <input type="hidden" id="mr_id" value="<?= $isEditMode ? htmlspecialchars($editData['mr_id'] ?? '') : '' ?>">

    <!-- ================== FILTERS & MEETING DATE (4-COLUMN BAR) ================== -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body bg-light rounded border py-3">
            <div class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="fw-bold small mb-1">Select State <span class="text-danger">*</span></label>
                    <select id="state_id" class="form-control select2" <?= $isEditMode ? 'disabled' : '' ?>>
                        <option value="">-- Select State --</option>
                        <?php if (isset($states) && is_object($states)): ?>
                            <?php mysqli_data_seek($states, 0); while($srow = mysqli_fetch_assoc($states)): ?>
                                <option value="<?= htmlspecialchars($srow['state_id']); ?>"
                                    <?= ($isEditMode && ($editData['state_id'] ?? '') == $srow['state_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($srow['state_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="fw-bold small mb-1">Head Quarter <span class="text-danger">*</span></label>
                    <select id="hq_id" class="form-control select2" <?= $isEditMode ? 'disabled' : '' ?>>
                        <?php if ($isEditMode && !empty($editData['hq_id'])): ?>
                            <option value="<?= htmlspecialchars($editData['hq_id']) ?>" selected><?= htmlspecialchars($editData['hq_name'] ?? 'Selected HQ') ?></option>
                        <?php else: ?>
                            <option value="">-- Select State First --</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <label class="fw-bold text-danger small mb-1">Select Stockist <span class="text-danger">*</span></label>
                    <select id="stockist_id" class="form-control select2" <?= $isEditMode ? 'disabled' : '' ?>>
                        <?php if ($isEditMode && !empty($editData['stockist_id'])): ?>
                            <option value="<?= htmlspecialchars($editData['stockist_id']) ?>" selected><?= htmlspecialchars($editData['stockist_name'] ?? 'Selected Stockist') ?></option>
                        <?php else: ?>
                            <option value="">-- Select HQ First --</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="fw-bold text-primary small mb-1">Meeting Date</label>
                    <input type="date" id="meeting_date" class="form-control bg-light" readonly
                        value="<?= $isEditMode ? htmlspecialchars($editData['meeting_date']) : date('Y-m-d') ?>">
                </div>

                <div class="col-lg-2 col-md-6">
                    <label class="fw-bold text-success small mb-1">Settlement Date</label>
                    <input type="date" id="settlement_date" class="form-control"
                        value="<?= htmlspecialchars(($isEditMode && !empty($editData['settlement_date'])) ? $editData['settlement_date'] : date('Y-m-d')) ?>"
                        <?= ($isCompleted || $isCancelled) ? 'disabled' : '' ?>>
                </div>
            </div>
        </div>
    </div>

    <!-- ================== 3-CARD SUMMARY: MR TARGET | STOCKIST TARGET | OUTSTANDING ================== -->
    <div class="row g-3 mb-4">
        <!-- Card 1: MR Target & Primary Sale -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100 border-start border-4 border-primary">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-primary small">
                        <i class="fa fa-user-tie me-1"></i> MR Target vs Primary Sale
                    </span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="mrNameBadge">
                        <?= ($isEditMode && !empty($editData['mr_name'])) ? htmlspecialchars($editData['mr_name']) : 'Select HQ' ?>
                    </span>
                </div>
                <div class="card-body py-2 px-3 d-flex flex-column justify-content-center" id="mrTargetSummary">
                    <span class="text-muted small"><i class="fa fa-info-circle"></i> Select Head Quarter to view MR target & primary sale.</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Stockist Target & Individual Primary Sale -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100 border-start border-4 border-info">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-info-emphasis small">
                        <i class="fa fa-store me-1"></i> Stockist Target vs Primary Sale
                    </span>
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" id="stockistNameBadge">
                        <?= ($isEditMode && !empty($editData['stockist_name'])) ? htmlspecialchars($editData['stockist_name']) : 'Select Stockist' ?>
                    </span>
                </div>
                <div class="card-body py-2 px-3 d-flex flex-column justify-content-center" id="stockistTargetSummary">
                    <span class="text-muted small"><i class="fa fa-info-circle"></i> Select Stockist to view target & primary sale.</span>
                </div>
            </div>
        </div>

        <!-- Card 3: Stockist Unpaid Bills & CD Summary -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100 border-start border-4 border-warning">
                <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark small">
                        <i class="fa fa-file-invoice-dollar text-warning me-1"></i> Outstanding & CD Summary
                    </span>
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" id="billMonthBadge">
                        Current Bills
                    </span>
                </div>
                <div class="card-body py-2 px-3 d-flex flex-column justify-content-center" id="outstandingSummary">
                    <span class="text-muted small"><i class="fa fa-info-circle"></i> Select stockist to view unpaid bills & CD.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ================== UNPAID BILLS TABLE WITH TICK OPTION ================== -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-primary mb-0">
                <i class="fa fa-file-invoice"></i> Pending Bills Breakdown (Tick Bills for Meeting Settlement)
            </h6>
            <span class="badge bg-dark" id="selectedMrBadge" style="display:none;"></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-hover bg-white mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 45px;">
                                <input type="checkbox" class="form-check-input" id="selectAll" title="Select All Bills">
                            </th>
                            <th>Bill No</th>
                            <th>Date (Age)</th>
                            <th class="text-end">Gross Amt</th>
                            <th class="text-end">Net Amt</th>
                            <th class="text-end">Paid Amt</th>
                            <th class="text-end text-success">CD Applicable</th>
                            <th class="text-end text-danger">CD Reversed</th>
                            <th class="text-end fw-bold bg-warning-subtle text-dark">Amt Payable</th>
                        </tr>
                    </thead>
                    <tbody id="billsTableBody">
                        <?php if ($isEditMode && !empty($editData['bills'])): ?>
                           <?php foreach ($editData['bills'] as $b):
                                    $isChecked      = !empty($b['is_selected']) ? 'checked' : '';
                                    $cdEarned       = (float)($b['cd_deducted'] ?? 0);
                                    $pen            = (float)($b['penalty_amount'] ?? 0);
                                    $pending        = (float)($b['pending_amount'] ?? 0);
                                    $netAmount      = (float)($b['net_amount'] ?? $b['Net_Amt'] ?? 0);
                                    $paidAmt        = (float)($b['paid_amt'] ?? 0);
                                    $billNetPayable = (float)($b['net_payable'] ?? ($pending - $cdEarned + $pen));
                                ?>
                                <tr class="<?= $isChecked ? 'table-warning' : '' ?>">
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input bill-checkbox"
                                            value="<?= (int)$b['inward_id'] ?>"
                                            data-inward-no="<?= htmlspecialchars($b['inward_no']) ?>"
                                            data-net="<?= $billNetPayable ?>"
                                            data-net-amount="<?= $netAmount ?>"
                                            data-paid-amt="<?= $paidAmt ?>"
                                            data-pending="<?= $pending ?>"
                                            data-cd="<?= $cdEarned ?>"
                                            data-penalty="<?= $pen ?>"
                                            <?= $isChecked ?>>
                                    </td>
                                   <td><strong><?= htmlspecialchars($b['inward_no']) ?></strong></td>
                                    <td>
                                        <?= htmlspecialchars($b['bill_date']) ?>
                                        <?php if (!empty($b['bill_date']) && !empty($editData['settlement_date'])):
                                            $age = (new DateTime($b['bill_date']))->diff(new DateTime($editData['settlement_date']))->days; ?>
                                            <br><small class="text-muted"><?= $age ?> Days Old</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">₹<?= formatINR($b['gross_amount']) ?></td>
                                    <td class="text-end">₹<?= formatINR($netAmount) ?></td>
                                    <td class="text-end text-primary">₹<?= formatINR($paidAmt) ?></td>
                                    <td class="text-end text-success"><?= $cdEarned > 0 ? '- ₹' . formatINR($cdEarned) : '-' ?></td>
                                    <td class="text-end text-danger"><?= $pen > 0 ? '+ ₹' . formatINR($pen) : '-' ?></td>
                                    <td class="text-end fw-bold bg-warning-subtle text-dark">₹<?= formatINR($billNetPayable) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Select State, HQ, and Stockist to load pending bills.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold" id="billsTableFoot"></tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- ================== DYNAMIC ADJUSTMENTS (ADDITIONS / DEDUCTIONS) ================== -->
    <div id="adjustmentsContainer" class="card shadow-sm border-0 mb-5" style="margin-bottom: 100px !important;">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="mb-0 text-primary fw-bold"><i class="fa fa-sliders-h"></i> ADDITIONS / DEDUCTIONS (Meeting Adjustments)</h6>
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddEmptyRow">
                    <i class="fa fa-plus"></i> Add Row
                </button>
            </div>
            
            <div id="adjustmentsList">
                    <?php 
                    $adjCategories = ['From Comm', 'From Asm Comm', 'From Freight', 'From Drc', 'From Incentive', 'Other'];
                    ?>
                    <?php if ($isEditMode && !empty($editData['adjustments'])): ?>
                        <?php foreach ($editData['adjustments'] as $index => $adj): ?>
                            <div class="row g-2 mb-2 adjustment-row">
                                <div class="col-md-3">
                                    <input type="text" class="form-control adj-desc" value="<?= htmlspecialchars($adj['description']) ?>" placeholder="Reason (e.g., Breakage, Scheme)">
                                </div>
                                <div class="col-md-3">
                                    <select class="form-control adj-category">
                                        <option value="">-- Select Head --</option>
                                        <?php foreach ($adjCategories as $cat): ?>
                                            <option value="<?= $cat ?>" <?= ($adj['adj_category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select class="form-control adj-type">
                                        <option value="-" <?= $adj['adj_type'] == '-' ? 'selected' : '' ?>>- (Deduct)</option>
                                        <option value="+" <?= $adj['adj_type'] == '+' ? 'selected' : '' ?>>+ (Add)</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <input type="number" class="form-control adj-amt" value="<?= htmlspecialchars($adj['amount']) ?>" step="0.01" min="0" placeholder="Amount (₹)">
                                </div>
                                <div class="col-md-1">
                                    <?php if ($index === count($editData['adjustments']) - 1): ?>
                                        <button type="button" class="btn btn-success btn-add-adj"><i class="fa fa-plus"></i></button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-danger btn-remove-adj"><i class="fa fa-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="row g-2 mb-2 adjustment-row">
                            <div class="col-md-3">
                                <input type="text" class="form-control adj-desc" placeholder="Reason (Optional)">
                            </div>
                            <div class="col-md-3">
                                <select class="form-control adj-category">
                                    <option value="">-- Select Head --</option>
                                    <option value="From Comm">From Comm</option>
                                    <option value="From Asm Comm">From Asm Comm</option>
                                    <option value="From Freight">From Freight</option>
                                    <option value="From Drc">From Drc</option>
                                    <option value="From Incentive">From Incentive</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select class="form-control adj-type">
                                    <option value="-">- (Deduct)</option>
                                    <option value="+">+ (Add)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" class="form-control adj-amt" placeholder="Amount (₹)" step="0.01" min="0">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-success btn-add-adj"><i class="fa fa-plus"></i></button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            <div class="mt-3">
                <label class="fw-bold small text-muted">Meeting Remarks / Notes (Optional)</label>
                <textarea id="meeting_notes" class="form-control" rows="2" placeholder="Enter meeting notes or payment mode details..."><?= $isEditMode ? htmlspecialchars($editData['notes'] ?? '') : '' ?></textarea>
            </div>
        </div>
    </div>

    <!-- ================== STICKY FOOTER SUMMARY & SAVE ================== -->
    <div class="meeting-footer shadow">
    <div class="footer-amounts">
        <div>
            <strong>Final Meeting Amount: </strong>
            <span class="fw-bold text-success footer-big">₹<span id="finalMeetingAmount">0.00</span></span>
            <small id="exactAmountNote" class="text-muted ms-1"></small>
        </div>
        <div id="dueWrap" style="display:none;">
            <strong>Remaining Due: </strong>
            <span class="fw-bold text-danger footer-big">₹<span id="remainingDueAmt">0.00</span></span>
        </div>
    </div>

    <div class="footer-actions">
        <?php if ($isEditMode && !$isCancelled): ?>
            <button type="button" id="btnCancelMeeting" class="btn btn-danger fw-bold">
                <i class="fa fa-ban"></i> Cancel Meeting
            </button>
        <?php endif; ?>

        <?php if (!$isCompleted && !$isCancelled): ?>
            <button type="button" id="btnSaveDraft" class="btn btn-warning text-dark fw-bold action-btn" data-status="Draft" disabled>
                <i class="fa fa-save"></i> Save Draft
            </button>
            <button type="button" id="btnSaveMeeting" class="btn btn-success fw-bold action-btn" data-status="Completed" disabled>
                <i class="fa fa-check-circle"></i> Save & Confirm
            </button>
        <?php endif; ?>

        <?php if ($isCompleted || $isCancelled): ?>
            <span class="badge bg-<?= $isCompleted ? 'success' : 'danger' ?> fs-6"><?= htmlspecialchars($meetingStatus) ?></span>
        <?php endif; ?>
    </div>

    <div style="display:none;">
        <span id="selectedCount">0</span>
        <span id="selectedBillsNet" data-raw="0.00">0.00</span>
    </div>
</div>

</div>

<script>
    const BASE_URL = "<?= BASE_URL ?>";
    const IS_LOCKED = <?= ($isCompleted || $isCancelled) ? 'true' : 'false' ?>;
    const SAVED_BILL_IDS = <?= ($isEditMode && !empty($editData['bills'])) 
        ? json_encode(array_map('intval', array_column($editData['bills'], 'inward_id'))) 
        : '[]' ?>;
</script>

<?php include 'view/layout/footer.php'; ?>

<script>
$(document).ready(function() {
    const SETTLEMENT_DATE = "<?= date('Y-m-d') ?>";
    const isEditMode    = $('#is_edit_mode').val() === '1';
    const editMeetingId = $('#edit_meeting_id').val();

    const SAVED_BILLS = <?= json_encode($isEditMode ? array_values($editData['bills'] ?? []) : []) ?>;

    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });

    function showAlert(msg, type = 'success') {
        $('#alertContainer').html(`
            <div class="alert alert-${type} alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        $('html, body').animate({ scrollTop: 0 }, 'fast');
    }

    function formatINR(num) {
        return parseFloat(num || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    // Helper to render Target / Primary Sale / Remaining inside MR & Stockist cards
    function renderTargetCardHtml(target, primarySale, remaining, accentClass = 'primary') {
        target      = parseFloat(target || 0);
        primarySale = parseFloat(primarySale || 0);
        remaining   = parseFloat(remaining ?? Math.max(0, target - primarySale));

        let pct = target > 0 ? Math.min(100, Math.round((primarySale / target) * 100)) : 0;
        let isAchieved = remaining <= 0 && target > 0;
        let remLabel = remaining < 0 ? 'Surplus' : 'Remaining';
        let remDisplay = Math.abs(remaining);

        return `
            <div class="row text-center g-1 align-items-center">
                <div class="col-4 border-end">
                    <small class="text-muted d-block" style="font-size:11px;">Target</small>
                    <strong class="text-dark fs-6">₹${formatINR(target)}</strong>
                </div>
                <div class="col-4 border-end">
                    <small class="text-muted d-block" style="font-size:11px;">Primary Sale</small>
                    <strong class="text-success fs-6">₹${formatINR(primarySale)}</strong>
                </div>
                <div class="col-4 ${isAchieved ? 'bg-success-subtle' : 'bg-danger-subtle'} rounded py-1">
                    <small class="text-dark fw-bold d-block" style="font-size:11px;">${remLabel}</small>
                    <strong class="${isAchieved ? 'text-success' : 'text-danger'} fs-6">₹${formatINR(remDisplay)}</strong>
                </div>
            </div>
            <div class="progress mt-2" style="height: 5px;" title="${pct}% Achieved">
                <div class="progress-bar bg-${isAchieved ? 'success' : accentClass}" style="width: ${pct}%"></div>
            </div>
        `;
    }

    // Fetch MR Target & Stockist Target + Primary Sales (Sunvin excluded)
    function fetchTargetSummary() {
        let hqId        = $('#hq_id').val();
        let stockistId  = $('#stockist_id').val();
        let meetingDate = ($('#meeting_date').val() || '').trim();

        if (!hqId) {
            $('#mr_id').val('');
            $('#mrNameBadge').text('Select HQ');
            $('#selectedMrBadge').hide();
            $('#mrTargetSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select Head Quarter to view MR target & primary sale.</span>');
            $('#stockistNameBadge').text('Select Stockist');
            $('#stockistTargetSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select Stockist to view target & primary sale.</span>');
            return;
        }

        $('#mrTargetSummary').html('<div class="text-center py-2 small text-muted"><i class="fa fa-spinner fa-spin"></i> Loading MR target...</div>');
        if (stockistId) {
            $('#stockistTargetSummary').html('<div class="text-center py-2 small text-muted"><i class="fa fa-spinner fa-spin"></i> Loading Stockist target...</div>');
        } else {
            $('#stockistNameBadge').text('Select Stockist');
            $('#stockistTargetSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select Stockist to view target & primary sale.</span>');
        }

        $.get(BASE_URL + 'meeting/get_target_summary', {
            hq_id: hqId,
            stockist_id: stockistId,
            date: meetingDate
        }, function(res) {
            if (res.success) {
                // 1. MR Summary
                if (res.mr) {
                    $('#mr_id').val(res.mr.mr_id || '');
                    let mrLabel = res.mr.mr_name || 'Assigned MR';
                    $('#mrNameBadge').text(mrLabel);
                    $('#selectedMrBadge').text('MR: ' + mrLabel).show();
                    $('#mrTargetSummary').html(
                        renderTargetCardHtml(res.mr.target, res.mr.primary_sale, res.mr.remaining, 'primary')
                    );
                } else {
                    $('#mr_id').val('');
                    $('#mrNameBadge').text('No MR');
                    $('#selectedMrBadge').hide();
                    $('#mrTargetSummary').html('<span class="text-warning-emphasis small">No active MR mapped to this HQ.</span>');
                }

                // 2. Individual Stockist Summary
                if (stockistId && res.stockist) {
                    let stkLabel = $('#stockist_id option:selected').text().trim() || res.stockist.stockist_name || 'Stockist';
                    $('#stockistNameBadge').text(stkLabel);
                    $('#stockistTargetSummary').html(
                        renderTargetCardHtml(res.stockist.target, res.stockist.primary_sale, res.stockist.remaining, 'info')
                    );
                }
            } else {
                $('#mrTargetSummary').html(`<span class="text-danger small">${res.msg || 'Failed to load MR target'}</span>`);
                if (stockistId) {
                    $('#stockistTargetSummary').html(`<span class="text-danger small">${res.msg || 'Failed to load Stockist target'}</span>`);
                }
            }
        }, 'json').fail(function() {
            $('#mrTargetSummary').html('<span class="text-danger small">Error fetching target data.</span>');
        });
    }

    // In Edit Mode: fetch target summaries & unpaid bills on load
    if (isEditMode) {
        fetchTargetSummary();
        if (IS_LOCKED) { calculateTotal(); }   // keep saved snapshot as-is
        else           { fetchUnpaidBills(true); }
    }

    // 1. Load HQ based on State
    $('#state_id').change(function() {
        let stateId = $(this).val();
        $('#stockist_id').html('<option value="">-- Select HQ First --</option>');
        $('#mr_id').val('');
        resetTargetCards();
        resetBillsTable();

        if (stateId) {
            $('#hq_id').html('<option value="">Loading...</option>');
            $.post(BASE_URL + 'headquarter/getHqByStateAjax', { state_id: stateId }, function(res) {
                $('#hq_id').html(res).trigger('change');
            });
        } else {
            $('#hq_id').html('<option value="">-- Select State First --</option>').trigger('change');
        }
    });

    // 2. Load Stockists & MR Target Summary based on HQ
    $('#hq_id').change(function() {
        let hqId = $(this).val();
        resetBillsTable();

        if (hqId) {
            $('#stockist_id').html('<option value="">Loading...</option>');
            fetchTargetSummary();

            $.get(BASE_URL + 'payment/get_stockists_by_hq', { hq_id: hqId }, function(res) {
                if (res.success && res.data) {
                    let stkOptions = '<option value="">-- Select Stockist --</option>';
                    res.data.forEach(stk => {
                        stkOptions += `<option value="${stk.stockist_id}">${stk.stockist_name}</option>`;
                    });
                    $('#stockist_id').html(stkOptions);
                } else {
                    $('#stockist_id').html('<option value="">No Stockists found</option>');
                }
            }, 'json');
        } else {
            $('#stockist_id').html('<option value="">-- Select HQ First --</option>');
            resetTargetCards();
        }
    });


         $('#settlement_date').change(function() {
                if ($('#stockist_id').val()) {
                    fetchUnpaidBills();
                }
            });


    // 3. Fetch ALL Unpaid Bills & CD Calculation
    function fetchUnpaidBills(preselectSaved = false) {
        let stockistId  = $('#stockist_id').val();
        let meetingDate = ($('#meeting_date').val() || '').trim();

        if (!stockistId || !meetingDate) {
            resetBillsTable();
            return;
        }

        let currentlyCheckedIds = preselectSaved
            ? SAVED_BILL_IDS.map(Number)
            : $('.bill-checkbox:checked').map(function() { return parseInt($(this).val(), 10); }).get();

        $('#outstandingSummary').html('<div class="text-center py-2 small text-muted"><i class="fa fa-spinner fa-spin"></i> Loading unpaid bills & CD...</div>');
        $('#billsTableBody').html('<tr><td colspan="9" class="text-center py-3"><i class="fa fa-spinner fa-spin"></i> Fetching all unpaid bills...</td></tr>');
        $('#billsTableFoot').empty();
        resetMath();

        let settlementDate = ($('#settlement_date').val() || '').trim();

        $.get(BASE_URL + 'payment/get_outstanding',
          { stockist_id: stockistId, date: settlementDate, payment_date: settlementDate },
    function(res) {
            if (res.success) {
                let totalPending   = parseFloat(res.total_outstanding ?? res.outstanding ?? 0);
                let netPayable     = parseFloat(res.net_payable ?? 0);
                let eligibleCd     = parseFloat(res.eligible_cd ?? 0);
                let totalPenalty   = parseFloat(res.total_penalty ?? 0);
                let isHandDelivery = parseInt(res.is_hand_delivery ?? 0) === 1;
                let bills          = res.bill_details || res.bills || [];

                let apiIds = bills.map(b => parseInt(b.inward_id || 0, 10));
                    SAVED_BILLS.forEach(s => {
                        let id = parseInt(s.inward_id, 10);
                        if (apiIds.includes(id)) return;          // still unpaid: live data wins
                        bills.push({                              // already paid: use saved snapshot
                            is_snapshot: true,
                            inward_id: id,
                            inward_no: s.inward_no,
                            inward_date: s.bill_date,
                            business_value: s.gross_amount,
                            gross_amount: s.net_amount,
                            paid_amt: s.paid_amt,
                            pending_amount: s.pending_amount,
                            eligible_cd: s.cd_deducted,
                            penalty_amount: s.penalty_amount,
                            snapshot_net_payable: s.net_payable
                        });
                    });

                let hdBanner = isHandDelivery
                    ? `<div class="alert alert-primary py-1 px-2 mb-2 small text-start">
                           <span class="badge bg-primary me-1">Hand Delivery</span>
                           ${res.cd_rule_note || 'Eligible for 4% CD up to 30 days.'}
                       </div>`
                    : '';

                $('#outstandingSummary').html(`
                    ${hdBanner}
                    <div class="row text-center g-1 align-items-center">
                        <div class="col-4 border-end">
                            <small class="text-muted d-block" style="font-size:11px;">Gross Pending</small>
                            <strong class="text-dark fs-6">₹${formatINR(totalPending)}</strong>
                        </div>
                        <div class="col-4 border-end">
                            <small class="text-muted d-block" style="font-size:11px;">Total Eligible CD</small>
                            <strong class="text-success fs-6">- ₹${formatINR(eligibleCd)}</strong>
                            ${totalPenalty > 0 ? `<br><small class="text-danger" style="font-size:10px;">Penalty: +₹${formatINR(totalPenalty)}</small>` : ''}
                        </div>
                        <div class="col-4 bg-warning-subtle rounded py-1">
                            <small class="text-dark fw-bold d-block" style="font-size:11px;">All Bills Net</small>
                            <strong class="text-danger fs-6">₹${formatINR(Math.abs(netPayable))}</strong>
                        </div>
                    </div>
                `);

                if (bills.length > 0) {
                    let rows = '';
                    let sumGross = 0, sumPaid = 0, sumCd = 0, sumPen = 0, sumMrPayable = 0, sumNet = 0;

                    bills.forEach(b => {
                        let inwardId      = parseInt(b.inward_id || 0, 10);
                        let isChecked     = currentlyCheckedIds.includes(inwardId);
                        let cd4           = parseFloat(b.eligible_4_cd || 0);
                        let cd2           = parseFloat(b.eligible_2_cd || 0);
                        let cdEarned      = (cd4 + cd2 > 0) ? (cd4 + cd2) : parseFloat(b.eligible_cd || 0);
                        let billCdPercent = parseFloat(b.cd_percent || b.cd_applied_percent || 0);
                        let isCdInBill    = billCdPercent > 0;

                        let pen     = parseFloat(b.penalty_amount || b.cd_penalty_amt || 0);
                        let pending = parseFloat(b.pending_amount || 0);
                        let netAmt  = parseFloat(b.gross_amount || 0);
                        let gross   = parseFloat(b.business_value || b.grand_total || 0);
                        let paid    = parseFloat(b.paid_amt || 0);

                        let cdBadge = '';
                        if (isCdInBill) {
                            cdBadge = `<span class="badge bg-secondary ms-1"><i class="fa fa-check"></i> ${billCdPercent}% CD Given in Bill</span>`;
                        } else if (cd4 > 0) {
                            cdBadge = isHandDelivery
                                ? '<span class="badge bg-success ms-1">4% CD (Hand Delivery)</span>'
                                : '<span class="badge bg-success ms-1">4% CD</span>';
                        } else if (cd2 > 0) {
                            cdBadge = '<span class="badge bg-info text-dark ms-1">2% CD</span>';
                        } else if (cdEarned > 0) {
                            cdBadge = '<span class="badge bg-success ms-1">CD</span>';
                        }

                        let newBillBadge = (isEditMode && !isChecked)
                            ? '<span class="badge bg-primary ms-1">New Unpaid</span>'
                            : '';

                        let isAdvance      = (b.balance_type === 'credit' || pending < 0 || (b.inward_no && b.inward_no.includes('ADVANCE')));
                       let billNetPayable = b.is_snapshot
                        ? (parseFloat(b.snapshot_net_payable) || 0)
                        : (isAdvance ? pending : (pending - cdEarned + pen));
                        let ageText        = (b.bill_age_days !== undefined && b.bill_age_days !== null && !isAdvance)
                            ? `${b.bill_age_days} Days Old`
                            : '';

                        let cdCellHtml = '-';
                        if (isCdInBill) {
                            cdCellHtml = `<span class="text-muted small"><i class="fa fa-check-circle text-secondary"></i> ${billCdPercent}% in Bill</span>`;
                        } else if (cdEarned > 0) {
                            cdCellHtml = `- ₹${cdEarned.toFixed(2)}`;
                        }

                        sumGross     += gross;
                        sumPaid      += paid;
                        sumNet       += netAmt;
                        sumCd        += cdEarned;
                        sumPen       += pen;
                        sumMrPayable += billNetPayable;

                        let rowHighlight = isChecked ? 'table-warning' : (isAdvance ? 'table-success' : '');

                       rows += `
                            <tr class="${rowHighlight}">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input bill-checkbox" 
                                        value="${inwardId}"
                                        data-inward-no="${b.inward_no || 'OB'}"
                                        data-net="${billNetPayable.toFixed(2)}"
                                        data-net-amount="${netAmt.toFixed(2)}"
                                        data-paid-amt="${paid.toFixed(2)}"
                                        data-pending="${pending.toFixed(2)}"
                                        data-cd="${cdEarned.toFixed(2)}"
                                        data-penalty="${pen.toFixed(2)}"
                                        data-settled="${b.is_snapshot ? 1 : 0}"
                                        ${isChecked ? 'checked' : ''}>
                                </td>
                                <td>
                                    <strong>${b.inward_no || 'OB'}</strong>
                                    ${cdBadge}
                                    ${newBillBadge}
                                </td>
                                <td>
                                    ${b.dispatch_date || b.inward_date}<br>
                                    <small class="text-muted">${ageText}</small>
                                </td>
                                <td class="text-end">₹${formatINR(gross)}</td>
                                <td class="text-end">₹${formatINR(netAmt)}</td>
                                <td class="text-end text-primary">₹${formatINR(paid)}</td>
                                <td class="text-end text-success">${cdCellHtml}</td>
                                <td class="text-end text-danger">${pen > 0 ? '+ ₹' + formatINR(pen) : '-'}</td>
                                <td class="text-end fw-bold bg-warning-subtle ${billNetPayable < 0 ? 'text-success' : 'text-dark'}">
                                    ₹${formatINR(billNetPayable)}
                                </td>
                            </tr>
                        `;
                    });

                    let footRow = `
                        <tr>
                            <td colspan="3" class="text-end">All Pending Bills Total:</td>
                            <td class="text-end">₹${formatINR(sumGross)}</td>
                            <td class="text-end text-danger">₹${formatINR(sumNet)}</td>
                            <td class="text-end text-primary">₹${formatINR(sumPaid)}</td>
                            <td class="text-end text-success">- ₹${formatINR(sumCd)}</td>
                            <td class="text-end text-danger">+ ₹${formatINR(sumPen)}</td>
                            <td class="text-end bg-warning text-dark">₹${formatINR(sumMrPayable)}</td>
                        </tr>
                    `;

                    $('#billsTableBody').html(rows);
                    $('#billsTableFoot').html(footRow);

                    let totalBoxes   = $('.bill-checkbox').length;
                    let checkedBoxes = $('.bill-checkbox:checked').length;
                    $('#selectAll').prop('checked', totalBoxes > 0 && totalBoxes === checkedBoxes);
                    calculateTotal();
                } else {
                    $('#billsTableBody').html('<tr><td colspan="9" class="text-center text-success py-3 fw-bold">No pending bills for this stockist.</td></tr>');
                }
            } else {
                $('#outstandingSummary').html(`<span class="text-danger small">${res.msg || 'Error fetching data'}</span>`);
                $('#billsTableBody').html('<tr><td colspan="9" class="text-center text-danger py-3">Failed to load bills.</td></tr>');
            }
        }, 'json');
    }

    $('#stockist_id').change(function() {
        fetchTargetSummary();
        fetchUnpaidBills(false);
    });

    // 4. Dynamic Adjustment Rows (+ / -)
    function appendEmptyAdjustmentRow() {
        $('#adjustmentsList .btn-add-adj').replaceWith(
            '<button type="button" class="btn btn-danger btn-remove-adj"><i class="fa fa-trash"></i></button>'
        );
        
        let newRow = $(`
            <div class="row g-2 mb-2 adjustment-row">
                <div class="col-md-3">
                    <input type="text" class="form-control adj-desc" placeholder="Reason (Optional)">
                </div>
                <div class="col-md-3">
                    <select class="form-control adj-category">
                        <option value="">-- Select Head --</option>
                        <option value="From Comm">From Comm</option>
                        <option value="From Asm Comm">From Asm Comm</option>
                        <option value="From Freight">From Freight</option>
                        <option value="From Drc">From Drc</option>
                        <option value="From Incentive">From Incentive</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-control adj-type">
                        <option value="-">- (Deduct)</option>
                        <option value="+">+ (Add)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="number" class="form-control adj-amt" placeholder="Amount (₹)" step="0.01" min="0">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-success btn-add-adj"><i class="fa fa-plus"></i></button>
                </div>
            </div>
        `);
        $('#adjustmentsList').append(newRow);
    }

    $(document).on('click', '.btn-add-adj', appendEmptyAdjustmentRow);
    $('#btnAddEmptyRow').click(appendEmptyAdjustmentRow);
    $(document).on('click', '.btn-remove-adj', function() {
        $(this).closest('.adjustment-row').remove();
        calculateTotal();
    });

    // 5. Checkbox & Total Calculation Math
    $(document).on('input', '.adj-amt', calculateTotal);
    $(document).on('change', '.adj-type', calculateTotal);

    $(document).on('change', '.bill-checkbox', function() {
        $(this).closest('tr').toggleClass('table-warning', $(this).is(':checked'));
        let totalBoxes   = $('.bill-checkbox').length;
        let checkedBoxes = $('.bill-checkbox:checked').length;
        $('#selectAll').prop('checked', totalBoxes > 0 && totalBoxes === checkedBoxes);
        calculateTotal();
    });

    $('#selectAll').change(function() {
        let isChecked = $(this).is(':checked');
        $('.bill-checkbox').prop('checked', isChecked).each(function() {
            $(this).closest('tr').toggleClass('table-warning', isChecked);
        });
        calculateTotal();
    });

   function calculateTotal() {
    let billsNetTotal = 0, settledNet = 0, count = 0;

    $('.bill-checkbox:checked').each(function() {
        let net = parseFloat($(this).data('net')) || 0;
        billsNetTotal += net;
        if (parseInt($(this).data('settled'), 10) === 1) settledNet += net;   // paid since meeting
        count++;
    });

    let finalTotal = billsNetTotal;
    $('.adjustment-row').each(function() {
        let amt = parseFloat($(this).find('.adj-amt').val()) || 0;
        if (amt > 0) {
            finalTotal = ($(this).find('.adj-type').val() === '+') ? finalTotal + amt : finalTotal - amt;
        }
    });

    let roundedTotal = Math.round(finalTotal);

    $('#selectedCount').text(count);
    $('#finalMeetingAmount').text(formatINR(roundedTotal)).attr('data-raw', roundedTotal.toFixed(2));
    $('#selectedBillsNet').text(formatINR(billsNetTotal)).attr('data-raw', billsNetTotal.toFixed(2));

    $('#exactAmountNote').text(
        (finalTotal !== roundedTotal && count > 0) ? `(Exact: ₹${finalTotal.toFixed(2)})` : ''
    );

    // Remaining due: only when editing an open meeting
    if (isEditMode && !IS_LOCKED && count > 0) {
        $('#remainingDueAmt').text(formatINR(Math.max(0, roundedTotal - Math.round(settledNet))));
        $('#dueWrap').show();
    } else {
        $('#dueWrap').hide();
    }

    $('.action-btn').prop('disabled', count === 0);
}

function resetMath() {
    $('#selectedCount').text('0');
    $('#selectedBillsNet').text('0.00').attr('data-raw', '0.00');
    $('#finalMeetingAmount').text('0.00').attr('data-raw', '0.00');
    $('#exactAmountNote').text('');
    $('#remainingDueAmt').text('0.00');
    $('#dueWrap').hide();
    $('#selectAll').prop('checked', false);
    $('.action-btn').prop('disabled', true);
}
    function resetTargetCards() {
        $('#mr_id').val('');
        $('#mrNameBadge').text('Select HQ');
        $('#selectedMrBadge').hide();
        $('#mrTargetSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select Head Quarter to view MR target & primary sale.</span>');
        $('#stockistNameBadge').text('Select Stockist');
        $('#stockistTargetSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select Stockist to view target & primary sale.</span>');
    }

    function resetBillsTable() {
        $('#outstandingSummary').html('<span class="text-muted small"><i class="fa fa-info-circle"></i> Select stockist to view unpaid bills & CD.</span>');
        $('#billsTableBody').html('<tr><td colspan="9" class="text-center text-muted py-4">Select State, HQ, and Stockist to load pending bills.</td></tr>');
        $('#billsTableFoot').empty();
        resetMath();
    }

    // 6. Save Meeting Bills & Adjustments
    $('.action-btn').click(function() {
        let status = $(this).data('status');
        let selectedBills = [];

        $('.bill-checkbox:checked').each(function() {
                selectedBills.push({
                    inward_id:      $(this).val(),
                    inward_no:      $(this).data('inward-no'),
                    net_amount:     parseFloat($(this).data('net-amount')) || 0,
                    paid_amt:       parseFloat($(this).data('paid-amt')) || 0,
                    pending_amount: parseFloat($(this).data('pending')) || 0,
                    cd_deducted:    parseFloat($(this).data('cd')) || 0,
                    penalty_amount: parseFloat($(this).data('penalty')) || 0,
                    net_payable:    parseFloat($(this).data('net')) || 0
                });
        });

        if (selectedBills.length === 0) {
            alert('Please tick at least one bill.');
            return;
        }

        let adjustments = [];
        $('.adjustment-row').each(function() {
            let amt = parseFloat($(this).find('.adj-amt').val()) || 0;
            if (amt > 0) {
                adjustments.push({
                    description: $(this).find('.adj-desc').val(),
                    category:    $(this).find('.adj-category').val(),
                    type:        $(this).find('.adj-type').val(),
                    amount:      amt
                });
            }
        });

        let finalAmount   = $('#finalMeetingAmount').attr('data-raw');
        let billsNetTotal = $('#selectedBillsNet').attr('data-raw');

        let confirmMsg = status === 'Completed'
            ? `Confirm & Save Meeting Settlement?\nSelected Bills: ${selectedBills.length}\nFinal Amount: ₹${finalAmount}`
            : `Save Meeting as Draft?\nSelected Bills: ${selectedBills.length}\nFinal Amount: ₹${finalAmount}`;

        if (!confirm(confirmMsg)) return;

        $('.action-btn').prop('disabled', true);

        let payload = {
            state_id:        $('#state_id').val(),
            hq_id:           $('#hq_id').val(),
            mr_id:           $('#mr_id').val(),
            stockist_id:     $('#stockist_id').val(),
            meeting_date:    $('#meeting_date').val(),
            notes:           $('#meeting_notes').val(),
            bills:           JSON.stringify(selectedBills),
            adjustments:     JSON.stringify(adjustments),
            bills_net_total: billsNetTotal,
            final_amount:    finalAmount,
            status:          status
        };

        if (isEditMode) {
            payload.meeting_id = editMeetingId;
        }

        let endpoint = isEditMode
            ? BASE_URL + 'meeting/update_meeting'
            : BASE_URL + 'meeting/save_meeting';

        $.post(endpoint, payload, function(res) {
            if (res.success) {
                showAlert(res.msg || 'Meeting settlement saved successfully!', 'success');
                setTimeout(() => { window.location.href = BASE_URL + 'meeting/meeting_list'; }, 1200);
            } else {
                showAlert(res.msg || 'Failed to save meeting settlement.', 'danger');
                calculateTotal();
            }
        }, 'json').fail(function() {
            showAlert('Server error occurred while saving.', 'danger');
            calculateTotal();
        });
    });



if (IS_LOCKED) {
    $('#container').find('input, select, textarea, .btn-add-adj, .btn-remove-adj, #btnAddEmptyRow')
        .not('#btnCancelMeeting')
        .prop('disabled', true);
}

// Cancel meeting
$('#btnCancelMeeting').click(function() {
    if (!confirm('Are you sure you want to CANCEL this meeting settlement?\nThis cannot be undone.')) return;

    let $btn = $(this).prop('disabled', true);

    $.post(BASE_URL + 'meeting/cancel_meeting', { meeting_id: editMeetingId }, function(res) {
        if (res.success) {
            showAlert(res.msg || 'Meeting cancelled successfully.', 'success');
            setTimeout(() => { window.location.href = BASE_URL + 'meeting/meeting_list'; }, 1200);
        } else {
            showAlert(res.msg || 'Failed to cancel meeting.', 'danger');
            $btn.prop('disabled', false);
        }
    }, 'json').fail(function() {
        showAlert('Server error occurred while cancelling.', 'danger');
        $btn.prop('disabled', false);
    });
});
});
</script>