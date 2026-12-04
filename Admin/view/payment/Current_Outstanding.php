<?php 
$pageTitle = "Stockist Current Outstanding";
include 'view/layout/header.php'; 

$sel_state    = $saved_filters['state_id'] ?? '';
$sel_hq       = $saved_filters['hq_id'] ?? '';
$sel_mr       = $saved_filters['mr_id'] ?? '';
$sel_stockist = $saved_filters['stockist_id'] ?? '';
$sel_date     = !empty($saved_filters['settlement_date']) ? $saved_filters['settlement_date'] : date('Y-m-d');
?>

<div id="container" class="container-fluid mt-3 mb-5">
    
    <div id="alertContainer"></div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fa fa-file-invoice-dollar"></i> Stockist Current Outstanding & CD Check
            </h5>
            <div>
                <button type="button" id="btnResetFilters" class="btn btn-sm btn-warning text-dark fw-bold me-2">
                    <i class="fa fa-sync"></i> Reset Filters
                </button>
                <a href="<?= BASE_URL ?>payment/manual_pay_list" class="btn btn-sm btn-light text-primary fw-bold">
                    <i class="fa fa-list"></i> Payment List
                </a>
            </div>
        </div>
        
        <div class="card-body">
            
            <!-- ROW 1: Location & Personnel -->
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <div class="form-group">
                        <label class="fw-bold">Select State <span class="text-danger">*</span></label>
                        <select name="state_id" id="state_id" class="form-control select2" required>
                            <option value="">-- Select State --</option>
                            <?php if(isset($states) && is_object($states)): ?>
                                <?php mysqli_data_seek($states, 0); while($srow = mysqli_fetch_assoc($states)): ?>
                                    <option value="<?= htmlspecialchars($srow['state_id']); ?>" <?= ($sel_state == $srow['state_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($srow['state_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="form-group">
                        <label class="fw-bold">Head Quarter <span class="text-danger">*</span></label>
                        <select name="hq_id" id="hq_id" class="form-control select2" required>
                            <option value="">-- Select State First --</option>
                        </select>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="form-group">
                        <label class="fw-bold">Select MR</label>
                        <select name="mr_id" id="mr_id" class="form-control select2">
                            <option value="">-- Select HQ First --</option>
                        </select>
                    </div>
                </div>
            </div>

            <hr>

            <!-- ROW 2: Stockist Selection & Calculation Date -->
            <div class="row g-3 p-3 bg-light rounded border" id="stockistContainer">
                <div class="col-lg-4">
                    <div class="form-group">
                        <label class="fw-bold text-danger">Select Stockist <span class="text-danger">*</span></label>
                        <select name="stockist_id" id="stockist_id" class="form-control select2" required>
                            <option value="">-- Select HQ First --</option>
                        </select>
                    </div>
                </div>

                <div class="col-lg-3">
                    <div class="form-group">
                        <label class="fw-bold text-primary">Calculation Date (For CD Math) <span class="text-danger">*</span></label>
                        <input type="date" name="settlement_date" id="settlement_date" class="form-control" value="<?= htmlspecialchars($sel_date) ?>" required>
                        <small class="form-text text-muted">Change date to preview CD & MR collection amount.</small>
                    </div>
                </div>

                <div class="col-lg-5 d-flex align-items-center">
                    <div id="outstandingSummary" class="w-100 p-2 bg-white border rounded shadow-sm">
                        <span class="text-muted"><i class="fa fa-info-circle"></i> Select stockist to view current outstanding.</span>
                    </div>
                </div>

                <!-- Detailed Pending Bills Table -->
                <div class="col-lg-12 mt-4" id="billsTableContainer" style="display: none;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="fa fa-file-invoice"></i> Pending Bills Breakdown (After CD & Penalty)
                        </h6>
                        <span class="badge bg-dark" id="selectedMrBadge" style="display:none;"></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover bg-white mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Bill No</th>
                                    <th>Date (Age)</th>
                                    
                                    <th class="text-end">Gross Amt</th>
                                    <th class="text-end">Net Amt</th>
                                    <th class="text-end">Paid Amt</th>
                                    
                                    <th class="text-end text-success">CD Applicable </th>
                                    <th class="text-end text-danger">CD Reversed</th>
                                    <th class="text-end fw-bold bg-warning-subtle text-dark">Amt Payable</th>
                                </tr>
                            </thead>
                            <tbody id="billsTableBody"></tbody>
                            <tfoot class="table-light fw-bold" id="billsTableFoot"></tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
    const BASE_URL = "<?= BASE_URL ?>";
    const SESSION_FILTERS = <?= json_encode($saved_filters) ?>;
</script>

<?php include 'view/layout/footer.php'; ?>

<script>
$(document).ready(function() {
    
    $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });

    let isRestoring = false;

    // Save current dropdowns & date into PHP $_SESSION
    function saveFiltersToSession() {
        if (isRestoring) return;
        $.post(BASE_URL + 'payment/save_outstanding_filter', {
            state_id:        $('#state_id').val(),
            hq_id:           $('#hq_id').val(),
            mr_id:           $('#mr_id').val(),
            stockist_id:     $('#stockist_id').val(),
            settlement_date: $('#settlement_date').val()
        });
    }

    // 1. Load HQ based on State
    function loadHqs(stateId, preselectHqId = '', callback = null) {
        $('#mr_id').html('<option value="">-- Select HQ First --</option>');
        $('#stockist_id').html('<option value="">-- Select HQ First --</option>');
        $('#billsTableContainer').hide();
        $('#outstandingSummary').html('<span class="text-muted"><i class="fa fa-info-circle"></i> Select stockist to view current outstanding.</span>');

        if (stateId) {
            $('#hq_id').html('<option value="">Loading...</option>');
            $.post(BASE_URL + 'headquarter/getHqByStateAjax', { state_id: stateId }, function(res) {
                $('#hq_id').html(res);
                if (preselectHqId) {
                    $('#hq_id').val(preselectHqId);
                }
                $('#hq_id').trigger('change.select2');
                if (callback) callback();
            });
        } else {
            $('#hq_id').html('<option value="">-- Select State First --</option>').trigger('change.select2');
        }
    }

    // 2. Load MRs and Stockists based on HQ
    function loadMrAndStockists(hqId, preselectMrId = '', preselectStockistId = '', callback = null) {
        $('#billsTableContainer').hide();
        $('#outstandingSummary').html('<span class="text-muted"><i class="fa fa-info-circle"></i> Select stockist to view current outstanding.</span>');

        if (hqId) {
            $('#mr_id').html('<option value="">Loading...</option>');
            $('#stockist_id').html('<option value="">Loading...</option>');

            let mrReq = $.get(BASE_URL + 'payment/get_mrs_by_hq', { hq_id: hqId }, function(res) {
                if (res.success && res.data) {
                    let mrOptions = '<option value="">-- Select MR --</option>';
                    res.data.forEach(mr => {
                        mrOptions += `<option value="${mr.m_id}">${mr.mr_name}</option>`;
                    });
                    $('#mr_id').html(mrOptions);
                    if (preselectMrId) {
                        $('#mr_id').val(preselectMrId);
                    }
                } else {
                    $('#mr_id').html('<option value="">No MR found</option>');
                }
                $('#mr_id').trigger('change.select2');
                updateMrBadge();
            }, 'json');

            let stkReq = $.get(BASE_URL + 'payment/get_stockists_by_hq', { hq_id: hqId }, function(res) {
                if (res.success && res.data) {
                    let stkOptions = '<option value="">-- Select Stockist --</option>';
                    res.data.forEach(stk => {
                        stkOptions += `<option value="${stk.stockist_id}">${stk.stockist_name}</option>`;
                    });
                    $('#stockist_id').html(stkOptions);
                    if (preselectStockistId) {
                        $('#stockist_id').val(preselectStockistId);
                    }
                } else {
                    $('#stockist_id').html('<option value="">No Stockists found</option>');
                }
                $('#stockist_id').trigger('change.select2');
            }, 'json');

            $.when(mrReq, stkReq).always(function() {
                if (callback) callback();
            });
        } else {
            $('#mr_id').html('<option value="">-- Select HQ First --</option>').trigger('change.select2');
            $('#stockist_id').html('<option value="">-- Select HQ First --</option>').trigger('change.select2');
        }
    }

    function updateMrBadge() {
        let mrVal  = $('#mr_id').val();
        let mrText = $('#mr_id option:selected').text();
        if (mrVal) {
            $('#selectedMrBadge').text('MR: ' + mrText).show();
        } else {
            $('#selectedMrBadge').hide();
        }
    }

    // Event Listeners
    $('#state_id').change(function() {
        if (isRestoring) return;
        let stateId = $(this).val();
        loadHqs(stateId);
        saveFiltersToSession();
    });

    $('#hq_id').change(function() {
        if (isRestoring) return;
        let hqId = $(this).val();
        loadMrAndStockists(hqId);
        saveFiltersToSession();
    });

    $('#mr_id').change(function() {
        updateMrBadge();
        saveFiltersToSession();
    });

    $('#stockist_id, #settlement_date').change(function() {
        saveFiltersToSession();
        fetchOutstanding();
    });

    // Reset Filters Button (clears session & dropdowns)
    $('#btnResetFilters').click(function() {
        isRestoring = true;
        $('#state_id').val('').trigger('change.select2');
        $('#hq_id').html('<option value="">-- Select State First --</option>').trigger('change.select2');
        $('#mr_id').html('<option value="">-- Select HQ First --</option>').trigger('change.select2');
        $('#stockist_id').html('<option value="">-- Select HQ First --</option>').trigger('change.select2');
        $('#settlement_date').val('<?= date('Y-m-d') ?>');
        $('#billsTableContainer').hide();
        $('#selectedMrBadge').hide();
        $('#outstandingSummary').html('<span class="text-muted"><i class="fa fa-info-circle"></i> Select stockist to view current outstanding.</span>');
        isRestoring = false;

        $.post(BASE_URL + 'payment/save_outstanding_filter', { clear: '1' });
    });

    // 3. Central function to fetch Current Outstanding & CD calculation
    function fetchOutstanding() {
        let stockistId     = $('#stockist_id').val();
        let settlementDate = ($('#settlement_date').val() || '').trim();

        let dmyMatch = settlementDate.match(/^(\d{2})[\/\-](\d{2})[\/\-](\d{4})$/);
        if (dmyMatch) {
            settlementDate = `${dmyMatch[3]}-${dmyMatch[2]}-${dmyMatch[1]}`;
        }

        if (stockistId && settlementDate) {
            $('#outstandingSummary').html('<div class="text-center py-2"><i class="fa fa-spinner fa-spin"></i> Calculating outstanding & CD...</div>');
            $('#billsTableContainer').hide();
            
            $.get(BASE_URL + 'payment/get_outstanding', { stockist_id: stockistId, date: settlementDate }, function(res) {
                if (res.success) {
                    let totalPending   = parseFloat(res.total_outstanding ?? res.outstanding ?? 0);
                    let netPayable     = parseFloat(res.net_payable ?? 0);
                    let eligibleCd     = parseFloat(res.eligible_cd ?? 0);
                    let totalPenalty   = parseFloat(res.total_penalty ?? 0);
                    let isHandDelivery = parseInt(res.is_hand_delivery ?? 0) === 1;
                    
                    let bills = res.bill_details || res.bills || [];

                    let netPayableColor   = netPayable > 0 ? 'text-danger' : 'text-success';
                    let netPayableLabel   = netPayable < 0 ? 'Advance Credit' : 'Net Payable to MR';
                    let netPayableDisplay = Math.abs(netPayable).toFixed(2);

                    let hdBanner = isHandDelivery
                        ? `<div class="alert alert-primary py-1 px-2 mb-2 small text-start">
                               <span class="badge bg-primary me-1">Hand Delivery</span>
                               ${res.cd_rule_note || 'Eligible for 4% CD up to 30 days.'}
                           </div>`
                        : '';

                    $('#outstandingSummary').html(`
                        ${hdBanner}
                        <div class="row text-center g-1">
                            <div class="col-4 border-end">
                                <small class="text-muted d-block" style="font-size:11px;">Gross Pending</small>
                                <strong class="text-dark fs-6">₹${totalPending.toFixed(2)}</strong>
                            </div>
                            <div class="col-4 border-end">
                                <small class="text-muted d-block" style="font-size:11px;">CD Deducted</small>
                                <strong class="text-success fs-6">- ₹${eligibleCd.toFixed(2)}</strong>
                                ${totalPenalty > 0 ? `<br><small class="text-danger" style="font-size:10px;">Penalty: +₹${totalPenalty.toFixed(2)}</small>` : ''}
                            </div>
                            <div class="col-4 bg-warning-subtle rounded">
                                <small class="text-dark fw-bold d-block" style="font-size:11px;">${netPayableLabel}</small>
                                <strong class="${netPayableColor} fs-5">₹${netPayableDisplay}</strong>
                            </div>
                        </div>
                    `);

                    if (bills.length > 0) {
                        let rows = '';
                        let sumGross = 0, sumPaid = 0, sumPending = 0, sumCd = 0, sumPen = 0, sumMrPayable = 0, sumNet = 0;

                        bills.forEach(b => {
                            let cd4      = parseFloat(b.eligible_4_cd || 0);
                            let cd2      = parseFloat(b.eligible_2_cd || 0);
                            let cdEarned = (cd4 + cd2 > 0) ? (cd4 + cd2) : parseFloat(b.eligible_cd || 0);

                            // Check if CD was already given inside the bill
                            let billCdPercent = parseFloat(b.cd_percent || b.cd_applied_percent || 0);
                            let isCdInBill    = billCdPercent > 0;

                            let pen      = parseFloat(b.penalty_amount || b.cd_penalty_amt || 0);
                            let Net_amt  = parseFloat(b.gross_amount || 0);
                            let pending  = parseFloat(b.pending_amount || 0);
                            let gross    = parseFloat(b.business_value || b.grand_total || 0);
                            let paid     = parseFloat(b.paid_amt || 0);
                            
                            let cdBadge = '';
                            if (isCdInBill) {
                                cdBadge = `<span class="badge bg-secondary ms-1"><i class="fa fa-check"></i> ${billCdPercent}% CD Already Given (In Bill)</span>`;
                            } else if (cd4 > 0) {
                                cdBadge = isHandDelivery
                                    ? '<span class="badge bg-success ms-1">4% CD (Hand Delivery)</span>'
                                    : '<span class="badge bg-success ms-1">4% CD</span>';
                            } else if (cd2 > 0) {
                                cdBadge = '<span class="badge bg-info text-dark ms-1">2% CD</span>';
                            } else if (cdEarned > 0) {
                                cdBadge = '<span class="badge bg-success ms-1">CD</span>';
                            }

                            let isAdvance      = (b.balance_type === 'credit' || pending < 0 || (b.inward_no && b.inward_no.includes('ADVANCE')));
                            let billNetPayable = isAdvance ? pending : (pending - cdEarned + pen);
                            let ageText        = (b.bill_age_days !== undefined && b.bill_age_days !== null && !isAdvance)
                                ? `${b.bill_age_days} Days Old`
                                : '';

                            let cdCellHtml = '-';
                            if (isCdInBill) {
                                cdCellHtml = `<span class="text-muted small"><i class="fa fa-check-circle text-secondary"></i> ${billCdPercent}% Given in Bill</span>`;
                            } else if (cdEarned > 0) {
                                cdCellHtml = `- ₹${cdEarned.toFixed(2)}`;
                            }

                            sumGross     += gross;
                            sumPaid      += paid;
                            sumPending   += pending;
                            sumCd        += cdEarned;
                            sumPen       += pen;
                            sumMrPayable += billNetPayable;
                            sumNet       += Net_amt;

                            rows += `
                                <tr class="${isAdvance ? 'table-success' : ''}">
                                    <td>
                                        <strong>${b.inward_no || 'OB'}</strong>
                                        ${cdBadge}
                                    </td>
                                    <td>
                                        ${b.dispatch_date || b.inward_date}<br>
                                        <small class="text-muted">${ageText}</small>
                                    </td>
                                    
                                    <td class="text-end">₹${gross.toFixed(2)}</td>
                                    \<td class="text-end">₹${b.gross_amount.toFixed(2)}</td>
                                    <td class="text-end text-primary">₹${paid.toFixed(2)}</td>
                                    
                                    <td class="text-end text-success">${cdCellHtml}</td>
                                    <td class="text-end text-danger">${pen > 0 ? '+ ₹' + pen.toFixed(2) : '-'}</td>
                                    <td class="text-end fw-bold bg-warning-subtle ${billNetPayable < 0 ? 'text-success' : 'text-dark'}">
                                        ₹${billNetPayable.toFixed(2)}
                                    </td>
                                </tr>
                            `;
                        });

                        let footRow = `
                            <tr>
                                <td colspan="2" class="text-end">Total:</td>
                                <td class="text-end">₹${sumGross.toFixed(2)}</td>
                                <td class="text-end">₹${sumNet.toFixed(2)}</td>
                                <td class="text-end text-primary">₹${sumPaid.toFixed(2)}</td>
                                
                                <td class="text-end text-success">- ₹${sumCd.toFixed(2)}</td>
                                <td class="text-end text-danger">+ ₹${sumPen.toFixed(2)}</td>
                                <td class="text-end bg-warning text-dark fs-6">₹${sumMrPayable.toFixed(2)}</td>
                            </tr>
                        `;

                        $('#billsTableBody').html(rows);
                        $('#billsTableFoot').html(footRow);
                        $('#billsTableContainer').fadeIn();
                    } else {
                        $('#billsTableContainer').hide();
                        $('#outstandingSummary').append('<div class="text-center text-success small mt-2 fw-bold"><i class="fa fa-check-circle"></i> No pending bills for this stockist.</div>');
                    }

                } else {
                    $('#outstandingSummary').html('<span class="text-danger"><i class="fa fa-times-circle"></i> ' + (res.msg || 'Error fetching data') + '</span>');
                    $('#billsTableContainer').hide();
                }
            }, 'json').fail(function() {
                $('#outstandingSummary').html('<span class="text-danger"><i class="fa fa-times-circle"></i> Failed to connect to server</span>');
                $('#billsTableContainer').hide();
            });
        } else {
            $('#outstandingSummary').html('<span class="text-muted"><i class="fa fa-info-circle"></i> Select stockist and date to view balance.</span>');
            $('#billsTableContainer').hide();
        }
    }

    // 4. Restore saved session dropdowns sequentially on page load
    if (SESSION_FILTERS && SESSION_FILTERS.state_id) {
        isRestoring = true;
        loadHqs(SESSION_FILTERS.state_id, SESSION_FILTERS.hq_id, function() {
            if (SESSION_FILTERS.hq_id) {
                loadMrAndStockists(SESSION_FILTERS.hq_id, SESSION_FILTERS.mr_id, SESSION_FILTERS.stockist_id, function() {
                    isRestoring = false;
                    if (SESSION_FILTERS.stockist_id) {
                        fetchOutstanding();
                    }
                });
            } else {
                isRestoring = false;
            }
        });
    }

});
</script>