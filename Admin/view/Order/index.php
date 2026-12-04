<?php 
include 'view/layout/header.php'; 
$current_page = 'Order List';

$sel_state  = $filters['state_id'] ?? '';
$sel_hq     = $filters['hq_id'] ?? '';
$sel_date   = $filters['order_date'] ?? '';
$sel_status = $filters['status'] ?? '';
?>

<div id="container" class="container-fluid mt-3">
    
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i> Order approved successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['update'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i> Order Updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['dispatch'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i> Order Dispatched successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa fa-list"></i> Order List</h5>
        </div>
        
        <!-- FILTER SECTION -->
        <div class="card shadow-sm border-0 mb-3 border-bottom">
            <div class="card-body">
                <form method="GET" action="<?= BASE_URL ?>Order/index" class="row g-3 align-items-end">
                    
                    <!-- 1. State Dropdown -->
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted">State</label>
                        <select name="state_id" id="state_id" class="form-select form-select-sm select2">
                            <option value="">All States</option>
                            <?php foreach ($states as $srow): ?>
                                <option value="<?= htmlspecialchars($srow['state_id']); ?>"
                                    <?= ($sel_state == $srow['state_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($srow['state_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Headquarter Dropdown -->
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted">Headquarter</label>
                        <select name="hq_id" id="hq" class="form-select form-select-sm select2">
                            <option value="">Select State First</option>
                        </select>
                    </div>

                    <!-- 3. Status Dropdown -->
                    <!-- 3. Status Dropdown -->
                        <div class="col-md-2">
                            <label class="form-label small fw-bold text-muted">Status</label>
                            <select name="status" id="status" class="form-select form-select-sm select2">
                                <option value="">All Status</option>
                                <option value="Approved_Processed" <?= ($sel_status === 'Approved_Processed') ? 'selected' : '' ?>>Approved & Processed (Sequence)</option>
                                <option value="Pending"            <?= ($sel_status === 'Pending')            ? 'selected' : '' ?>>Pending</option>
                                <option value="Approved"           <?= ($sel_status === 'Approved')           ? 'selected' : '' ?>>Approved Only</option>
                                <option value="Processed"          <?= ($sel_status === 'Processed')          ? 'selected' : '' ?>>Processed Only</option>
                                <option value="Rejected"           <?= ($sel_status === 'Rejected')           ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>

                    <!-- 4. Order Date Filter -->
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted">Order Date</label>
                        <input type="date" name="order_date" class="form-control form-control-sm" value="<?= htmlspecialchars($sel_date) ?>">
                    </div>

                    <!-- 5. Action Buttons -->
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary btn-sm me-2">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                        <a href="<?= BASE_URL ?>Order/index?reset=1" class="btn btn-secondary btn-sm">
                            <i class="fa fa-sync"></i> Reset
                        </a>
                    </div>
                    
                </form>
            </div>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle table-striped" id="orderTable">
                    <thead class="table-dark text-center">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 10%;">Order ID</th>
                            <th style="width: 12%;">Date</th>
                            <th style="width: 14%;">Asm</th>
                            <th style="width: 14%;">MR</th>
                            <th style="width: 20%;">Stockist</th>
                            <th style="width: 10%;">Status</th>
                            <th style="width: 15%;">Grand Total</th>
                            <th style="width: 10%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (!empty($orders) && mysqli_num_rows($orders) > 0) {
                            $count = 1;
                            while ($row = mysqli_fetch_assoc($orders)) { 
                                $statusClass = 'bg-secondary';
                                if ($row['status'] == 'Approved') $statusClass = 'bg-success';
                                elseif ($row['status'] == 'Pending') $statusClass = 'bg-warning text-dark';
                                elseif ($row['status'] == 'Rejected') $statusClass = 'bg-danger';
                                elseif ($row['status'] == 'Processed') $statusClass = 'bg-info text-dark';
                        ?>
                            <tr>
                                <td class="text-center"><?= $count++; ?></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['order_no']); ?></td>
                                <td class="text-center"><?= date('d-m-Y', strtotime($row['order_date'])); ?></td>
                                <td><?= $row['admin_name'] ?? '<span class="text-muted">Unknown</span>'; ?></td>
                                <td><?= $row['mr_name'] ?? '<span class="text-muted">Unknown</span>'; ?></td>
                                <td><?= $row['ss_name'] ?? '<span class="text-muted">Unknown</span>'; ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $statusClass; ?>"><?= htmlspecialchars($row['status']); ?></span>
                                </td>
                                <td class="text-end fw-bold text-success">&#8377;<?= number_format($row['total_amt'], 2); ?></td>
                                
                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" id="actionDropdown<?= $row['order_id']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fa fa-cog"></i> Actions
                                        </button>
                                        
                                        <ul class="dropdown-menu shadow" aria-labelledby="actionDropdown<?= $row['order_id']; ?>">
                                            <?php if ($row['status'] == 'Pending') { ?>
                                                <li>
                                                    <a class="dropdown-item" href="<?= BASE_URL ?>Order/approve/<?= $row['order_id']; ?>" title="Review & Approve Order">
                                                        <i class="fa fa-check-circle text-primary me-2"></i> View
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>Order/DeleteApproved/<?= $row['order_id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this order?');" title="Delete Order">
                                                        <i class="fa fa-trash me-2"></i> Delete
                                                    </a>
                                                </li>
                                            <?php } elseif ($row['status'] == 'Approved') { ?>
                                                <li>
                                                    <a class="dropdown-item" href="<?= BASE_URL ?>Order/approve/<?= $row['order_id']; ?>" title="Review & Update Order">
                                                        <i class="fa fa-check-circle text-primary me-2"></i> Update
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="<?= BASE_URL ?>invoice/pdf/<?= $row['order_id']; ?>" target="_blank">
                                                        <i class="fa fa-download text-info me-2"></i> DOWNLOAD
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="<?= BASE_URL ?>Order/Unapprove/<?= $row['order_id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to unapprove this order?');" title="Unapprove Order">
                                                        <i class="fa fa-trash me-2"></i> UNAPPROVE
                                                    </a>
                                                </li>
                                            <?php } elseif ($row['status'] == 'Processed') { ?>
                                                <li>
                                                    <a class="dropdown-item" href="<?= BASE_URL ?>Order/approve/<?= $row['order_id']; ?>" title="Review & Update Order">
                                                        <i class="fa fa-check-circle text-primary me-2"></i> View
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="<?= BASE_URL ?>invoice/pdf/<?= $row['order_id']; ?>" target="_blank">
                                                        <i class="fa fa-download text-info me-2"></i> DOWNLOAD
                                                    </a>
                                                </li>
                                            <?php } ?>
                                            <li><hr class="dropdown-divider"></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php 
                            }
                        } 
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'view/layout/footer.php'; ?>

<script>
// Auto-hide ONLY success messages
setTimeout(function() {
    $('.alert-success').fadeOut('slow');
    
    let url = new URL(window.location.href);
    url.searchParams.delete('success');
    url.searchParams.delete('update');
    url.searchParams.delete('dispatch');
    window.history.replaceState({}, document.title, url.toString());
}, 5000);

$(document).ready(function() {
    
    if ($.fn.DataTable) {
    let table = $('#orderTable').DataTable({
        "order": [], // Preserve exact SQL invoice sequence (T-936, T-935, T-934...)
        "pageLength": 50,
        "columnDefs": [
            { "orderable": false, "targets": 0 } // Keep '#' column non-sortable
        ]
    });

    // Always keep row '#' sequential (1, 2, 3...)
    table.on('order.dt search.dt draw.dt', function() {
        let pageInfo = table.page.info();
        table.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, i) {
            cell.innerHTML = i + 1;
        });
    }).draw();
}

    if ($.fn.select2) {
        $('.select2').select2({ width: '100%' });
    }

    // Load Headquarter Function
    function loadHeadquarters(state_id, hq_id = '') {
        $('#hq').html('<option value="">Loading...</option>');

        $.ajax({
            url: '<?= BASE_URL ?>headquarter/getHqByStateAjax',
            type: 'POST',
            data: {
                state_id: state_id,
                selected_hq: hq_id
            },
            success: function(response) {
                $('#hq').html(response);
                if (hq_id) {
                    $('#hq').val(hq_id);
                }
                if ($('#hq').hasClass('select2-hidden-accessible')) {
                    $('#hq').select2('destroy'); 
                }
                $('#hq').select2({ width: '100%' }); 
            }
        });
    }

    // Restore HQ dropdown from session filters on page load
    let selectedStateId = "<?= htmlspecialchars($sel_state) ?>";
    let selectedHqId    = "<?= htmlspecialchars($sel_hq) ?>";
    
    if (selectedStateId) {
        loadHeadquarters(selectedStateId, selectedHqId);
    }

    // Reload HQ when State changes
    $('#state_id').change(function() {
        let stateId = $(this).val();
        if (stateId) {
            loadHeadquarters(stateId, '');
        } else {
            $('#hq').html('<option value="">Select State First</option>');
        }
    });

});
</script>