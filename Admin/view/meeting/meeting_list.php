<?php 
$pageTitle = "Meeting Settlements List";
include 'view/layout/header.php'; 

$sel_state  = $filters['state_id'] ?? '';
$sel_hq     = $filters['hq_id'] ?? '';
$sel_status = $filters['status'] ?? '';
$sel_date   = $filters['meeting_date'] ?? '';
?>

<div id="container" class="container-fluid mt-3 mb-5">

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa fa-check-circle"></i> Draft meeting deleted successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fa fa-handshake"></i> Meeting Settlements List</h5>
            <a href="<?= BASE_URL ?>meeting/manage_meeting" class="btn btn-sm btn-light text-primary fw-bold">
                <i class="fa fa-plus-circle"></i> New Meeting Entry
            </a>
        </div>

        <!-- FILTER SECTION -->
        <div class="card-body bg-light border-bottom">
            <form method="GET" action="<?= BASE_URL ?>meeting/meeting_list" class="row g-3 align-items-end">
                
                <!-- State -->
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">State</label>
                    <select name="state_id" id="state_id" class="form-select form-select-sm select2">
                        <option value="">All States</option>
                        <?php if (isset($states) && is_object($states)): ?>
                            <?php mysqli_data_seek($states, 0); while ($srow = mysqli_fetch_assoc($states)): ?>
                                <option value="<?= htmlspecialchars($srow['state_id']); ?>"
                                    <?= ($sel_state == $srow['state_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($srow['state_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Headquarter -->
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-muted">Headquarter</label>
                    <select name="hq_id" id="hq_id" class="form-select form-select-sm select2">
                        <option value="">Select State First</option>
                    </select>
                </div>

                <!-- Status (All, Draft, Completed/Done) -->
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">Status</label>
                    <select name="status" id="status" class="form-select form-select-sm select2">
                        <option value="">All (Draft & Done)</option>
                        <option value="Draft"     <?= ($sel_status === 'Draft')     ? 'selected' : '' ?>>Draft</option>
                        <option value="Completed" <?= ($sel_status === 'Completed') ? 'selected' : '' ?>>Done (Completed)</option>
                        <option value="Cancelled" <?= ($sel_status === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <!-- Meeting Date -->
                <div class="col-md-2">
                    <label class="form-label small fw-bold text-muted">Meeting Date</label>
                    <input type="date" name="meeting_date" class="form-control form-control-sm" value="<?= htmlspecialchars($sel_date) ?>">
                </div>

                <!-- Buttons -->
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm me-2">
                        <i class="fa fa-filter"></i> Filter
                    </button>
                    <a href="<?= BASE_URL ?>meeting/meeting_list?reset=1" class="btn btn-secondary btn-sm">
                        <i class="fa fa-sync"></i> Reset
                    </a>
                </div>

            </form>
        </div>

        <!-- DATA TABLE -->
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle table-striped" id="meetingTable">
                    <thead class="table-dark text-center">
                        <tr>
                            <th style="width: 4%;">#</th>
                            <th>Meeting No</th>
                            <th>Date</th>
                            <th>ASM</th>
                            <th>MR</th>
                            <th>HQ</th>
                            <th>Stockist</th>
                            <th>Bills</th>
                            <th>Bills Net</th>
                            <th>Adj.</th>
                            <th>Final Amt</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (!empty($meetings) && mysqli_num_rows($meetings) > 0) {
                            $count = 1;
                            while ($row = mysqli_fetch_assoc($meetings)) {
                                $isDone = ($row['status'] === 'Completed');
                                $statusBadge = $isDone 
                                    ? '<span class="badge bg-success"><i class="fa fa-check-circle"></i> Done</span>'
                                    : ($row['status'] === 'Draft' 
                                        ? '<span class="badge bg-warning text-dark"><i class="fa fa-edit"></i> Draft</span>' 
                                        : '<span class="badge bg-danger">' . htmlspecialchars($row['status']) . '</span>');

                                $adj = (float)$row['adjustments_total'];
                                $adjDisplay = $adj == 0 
                                    ? '<span class="text-muted">₹0.00</span>' 
                                    : ($adj > 0 
                                        ? '<span class="text-success">+₹' . number_format($adj, 2) . '</span>' 
                                        : '<span class="text-danger">-₹' . number_format(abs($adj), 2) . '</span>');
                        ?>
                            <tr>
                                <td class="text-center"><?= $count++; ?></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($row['meeting_no'] ?? ('MTG-' . $row['meeting_id'])); ?></td>
                                <td class="text-center"><?= date('d-m-Y', strtotime($row['meeting_date'])); ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['asm_name'] ?? 'Independent'); ?></td>
                                <td><?= htmlspecialchars($row['mr_name'] ?? 'N/A'); ?></td>
                                <td><?= htmlspecialchars($row['headquarter_name'] ?? '-'); ?></td>
                                <td><strong><?= htmlspecialchars($row['stockist_name'] ?? '-'); ?></strong></td>
                                <td class="text-center">
                                    <span class="badge bg-info text-dark"><?= (int)$row['bill_count']; ?> Bills</span>
                                </td>
                                <td class="text-end">₹<?= number_format((float)$row['bills_net_total'], 2); ?></td>
                                <td class="text-end"><?= $adjDisplay; ?></td>
                                <td class="text-end fw-bold text-success fs-6">₹<?= number_format((float)$row['final_amount'], 2); ?></td>
                                <td class="text-center"><?= $statusBadge; ?></td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>meeting/manage_meeting/<?= (int)$row['meeting_id']; ?>" 
                                       class="btn btn-sm <?= $isDone ? 'btn-outline-primary' : 'btn-warning text-dark fw-bold'; ?>"
                                       title="<?= $isDone ? 'View / Edit Settlement' : 'Resume Draft'; ?>">
                                        <i class="fa <?= $isDone ? 'fa-eye' : 'fa-edit'; ?>"></i> <?= $isDone ? 'View' : 'Edit Draft'; ?>
                                    </a>

                                    <?php if ($row['status'] === 'Draft'): ?>
                                        <a href="<?= BASE_URL ?>meeting/delete_meeting/<?= (int)$row['meeting_id']; ?>" 
                                           class="btn btn-sm btn-outline-danger ms-1"
                                           onclick="return confirm('Delete this draft meeting?');"
                                           title="Delete Draft">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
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
setTimeout(function() {
    $('.alert-success').fadeOut('slow');
    let url = new URL(window.location.href);
    url.searchParams.delete('deleted');
    window.history.replaceState({}, document.title, url.toString());
}, 4000);

$(document).ready(function() {

    if ($.fn.DataTable) {
        let table = $('#meetingTable').DataTable({
            "order": [], // Preserve exact ASM -> MR -> Meeting sequence from SQL
            "pageLength": 50,
            "columnDefs": [
                { "orderable": false, "targets": [0, 12] }
            ]
        });

        table.on('order.dt search.dt draw.dt', function() {
            table.column(0, { search: 'applied', order: 'applied' }).nodes().each(function(cell, i) {
                cell.innerHTML = i + 1;
            });
        }).draw();
    }

    if ($.fn.select2) {
        $('.select2').select2({ theme: 'bootstrap-5', width: '100%' });
    }

    function loadHeadquarters(stateId, selectedHq = '') {
        $('#hq_id').html('<option value="">Loading...</option>');
        $.post('<?= BASE_URL ?>headquarter/getHqByStateAjax', {
            state_id: stateId,
            selected_hq: selectedHq
        }, function(res) {
            $('#hq_id').html(res);
            if (selectedHq) {
                $('#hq_id').val(selectedHq);
            }
            if ($('#hq_id').hasClass('select2-hidden-accessible')) {
                $('#hq_id').select2('destroy');
            }
            $('#hq_id').select2({ theme: 'bootstrap-5', width: '100%' });
        });
    }

    let savedState = "<?= htmlspecialchars($sel_state) ?>";
    let savedHq    = "<?= htmlspecialchars($sel_hq) ?>";

    if (savedState) {
        loadHeadquarters(savedState, savedHq);
    }

    $('#state_id').change(function() {
        let stateId = $(this).val();
        if (stateId) {
            loadHeadquarters(stateId, '');
        } else {
            $('#hq_id').html('<option value="">Select State First</option>');
        }
    });

});
</script>