<?php
$pageTitle = "DRC Settlement List";
include 'view/layout/header.php';
?>
<style>
    .list-card { background:#fff; padding:13px; border-radius:8px; box-shadow:0 2px 4px rgba(0,0,0,0.1); }
    .balance-box { background:#e8f4fd; border:1px solid #b6daf5; border-radius:8px; padding:10px 16px; display:inline-block; }
    .badge-reversed { background:#6c757d; color:#fff; }
    .text_size { font-size:13px; }
    .th_size th { font-size:14px; }
    .text_size .btn {
    font-size: 11px;
    padding: 1px 6px;
    line-height: 1.2;
}
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>config/config/salesentry.css">

<div class="page-content">

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show mt-3" role="alert">
        <i class="fa fa-check-circle"></i> <?= htmlspecialchars($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success_msg']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show mt-3" role="alert">
        <i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error_msg']); ?>
<?php endif; ?>

    <div class="page-header d-flex justify-content-between align-items-center mb-1">
        
          <div class="mb-3">
                <div class="balance-box">
                    <strong>DRC Balance:</strong> ₹<?= number_format($wallet_balance, 2) ?>
                </div>
            </div>
        <a href="<?= BASE_URL ?>drc" style="padding: 6px 9px; background: #28a745;" class="btn-submit">
            <i class="fa fa-plus"></i> New Settlement
        </a>
    </div>

   

    <div class="list-card">
        <form method="GET" action="<?= BASE_URL ?>drc_settlement/history" class="row g-2 mb-3">
            <div class="col-md-4">
                <select name="stockist_id" class="form-control">
                    <option value="">-- All Stockists --</option>
                    <?php foreach ($stockists as $s): ?>
                        <option value="<?= $s['stockist_id'] ?>" <?= ($f_stockist == $s['stockist_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['stockist_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($f_from) ?>">
            </div>
            <div class="col-md-3">
                <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($f_to) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fa fa-filter"></i> Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-striped table-hover align-middle">
                <thead class="table-dark text-center th_size">
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Stockist</th>
                        <th>Amount (₹)</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($settlements)): ?>
                    <?php
                        $sr = 0;
                        foreach ($settlements as $row): 
                         $sr++;
                        ?>
                        <?php $reversed = ($row['approval_status'] === 'reversed'); ?>
                        <tr>
                            <td class="text-center"><?= $sr ?></td>
                            <td class="text-center text_size"><?= date('d/m', strtotime($row['payment_date'])) ?></td>
                            <td class="text_size"><?= htmlspecialchars($row['stockist_name'] ?? '-') ?></td>
                            <td class="text-end fw-bold text_size"><?= number_format($row['amount_paid'], 2) ?></td>
                            <td class="text-center text_size">
                                <?php if ($reversed): ?>
                                    <span class="badge badge-reversed">Reversed</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Settled</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center text_size">
                                <?php if (!$reversed): ?>
                                    <form method="POST" action="<?= BASE_URL ?>drc/reverse" class="d-inline reverse-form">
                                        <input type="hidden" name="payment_id" value="<?= (int)$row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0">
                                            <i class="fa fa-undo"></i> Reverse
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-3">No DRC settlements found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<?php include 'view/layout/footer.php'; ?>
<script>
$(function () {
    $('.reverse-form').on('submit', function (e) {
        if (!confirm('Reverse this DRC settlement? The amount will go back to your DRC balance and the bills will be re-opened.')) {
            e.preventDefault();
            return;
        }
        $(this).find('button').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Reversing...');
    });
});
</script>