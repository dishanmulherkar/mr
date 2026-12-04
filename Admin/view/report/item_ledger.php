<?php
/**
 * item_ledger.php (View)
 * Vars from controller: $products, $stockists, $productId, $stockistId,
 * $from, $to, $rows, $productName, $totalQty, $totalAmt
 */
$pageTitle = "Item Ledger";
include 'view/layout/header.php';
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$totalQty = (int)($totalQty ?? 0);
$totalAmt = round((float)($totalAmt ?? 0), 2);
?>
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
<style>
    .detail { display: flex; justify-content: flex-end; padding: 6px; }
    .dt-search { float: right; }
    .btn-primary { margin-top: 1.5rem !important; }

    /* Clean Bordered UI Style */
    .tally-table { border-collapse: collapse; }
    .tally-table th {
        border: 1px solid #dee2e6 !important;
        border-bottom: 2px solid #333 !important;
        border-top: 2px solid #333 !important;
        background-color: #f8f9fa;
        vertical-align: middle;
    }
    .tally-table td {
        border: 1px solid #dee2e6 !important;
        padding: 8px 10px;
        vertical-align: middle;
    }
    .tally-footer td {
        border-top: 2px solid #333 !important;
        border-bottom: 2px solid #333 !important;
        font-weight: bold;
        background-color: #f8f9fa;
    }
</style>

<div id="container">
    <div class="detail">
        <a href="<?= BASE_URL ?>login/logout">
            <button type="button" class="btn btn-secondary btn-sm">Logout</button>
        </a>
    </div>

    <a href="javascript:history.back()" class="btn btn-secondary mb-3">
        <i class="fa fa-arrow-left"></i> Back
    </a>

    <!-- Filter Section -->
    <div class="container border px-3 py-3 mb-4 print-hide">
        <form method="GET" class="row mb-0">
            <input type="hidden" name="page" value="item_ledger">
            <div class="col-lg-4">
                <label>Select Item</label>
                <select name="product_id" id="product_id" class="form-control select2" required>
                    <option value="">Select Item</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int)$p['p_id'] ?>" <?= $productId == $p['p_id'] ? 'selected' : '' ?>>
                            <?= $e($p['product_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <label>Stockist</label>
                <select name="stockist_id" id="stockist_id" class="form-control select2">
                    <option value="0">All Stockists</option>
                    <?php foreach ($stockists as $s): ?>
                        <option value="<?= (int)$s['stockist_id'] ?>" <?= $stockistId == $s['stockist_id'] ? 'selected' : '' ?>>
                            <?= $e($s['stockist_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label>From Date</label>
                <input type="date" name="from" class="form-control" value="<?= $e($from) ?>">
            </div>
            <div class="col-md-2">
                <label>To Date</label>
                <input type="date" name="to" class="form-control" value="<?= $e($to) ?>">
            </div>
            <div class="col-md-1 text-end">
                <button type="submit" class="btn btn-primary px-3">Search</button>
            </div>
        </form>
    </div>

    <!-- Item Ledger Report Section -->
    <?php if ($productId > 0): ?>
    <div class="bg-white p-4 border" id="print-area">
        <div class="table-responsive">
            <table class="table table-striped table-hover tally-table w-100" id="itemLedgerTable">
                <thead>
                    <tr>
                        <th style="width: 10%">Date</th>
                        <th style="width: 30%">Particulars (Stockist)</th>
                        <th style="width: 12%">Bill No.</th>
                        <th style="width: 12%">Batch</th>
                        <th style="width: 8%" class="text-end">Qty</th>
                        <th style="width: 10%" class="text-end">Rate</th>
                        <th style="width: 8%" class="text-end">Disc %</th>
                        <th style="width: 10%" class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= $e(date('d-M-y', strtotime($r['inward_date']))) ?></td>
                            <td><?= $e($r['stockist_name']) ?></td>
                            <td><?= $e($r['bill_no']) ?></td>
                            <td><?= $e($r['batch_no']) ?></td>
                            <td class="text-end"><?= (int)$r['qty'] ?></td>
                            <td class="text-end"><?= number_format((float)$r['rate'], 2) ?></td>
                            <td class="text-end"><?= number_format((float)$r['discount'], 2) ?></td>
                            <td class="text-end"><?= number_format((float)$r['net_total'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="tally-footer">
                        <td colspan="4" class="text-end"><strong>Total</strong></td>
                        <td class="text-end"><?= $totalQty ?></td>
                        <td colspan="2"></td>
                        <td class="text-end"><?= number_format($totalAmt, 2) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'view/layout/footer.php'; ?>

<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script>
$(document).ready(function () {
    $('.select2').select2({ theme: 'bootstrap-5' });

    <?php if ($productId > 0): ?>
    $('#itemLedgerTable').DataTable({
        destroy: true,
        ordering: false,
        paging: false,
        info: false,
        dom: 'Bfrtip',
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="fa fa-file-excel"></i> Export Excel',
                className: 'btn btn-success me-2',
                title: '<?= addslashes($productName) ?> - Item Ledger (<?= date("j-M-y", strtotime($from)) ?> to <?= date("j-M-y", strtotime($to)) ?>)',
                filename: 'Item_Ledger_<?= preg_replace('/[^A-Za-z0-9]+/', '_', $productName) ?>',
                exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7], footer: false },
                customizeData: function (data) {
                    data.body.push(['', '', '', 'Total', '<?= $totalQty ?>', '', '', '<?= number_format($totalAmt, 2, '.', '') ?>']);
                }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="fa fa-file-pdf"></i> Export PDF',
                className: 'btn btn-danger',
                title: '',
                exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7], footer: false },
                customize: function (doc) {

                    // 1. Company Header
                    doc.content.unshift({
                        columns: [
                            {
                                width: '33%',
                                text: [
                                    { text: 'RUDRADEO INCORPORATES - (from 1-Apr-2019)\n', bold: true },
                                    'Railway Co-Operative Colony,\n',
                                    'Digha Ghat,\n',
                                    'Patna,\n',
                                    'Bihar.'
                                ],
                                fontSize: 9,
                                alignment: 'left'
                            },
                            {
                                width: '34%',
                                text: [
                                    { text: '<?= addslashes($productName) ?>\n', fontSize: 13, bold: true },
                                    { text: 'Item Ledger - Sales to Stockists\n', fontSize: 11 },
                                    { text: '<?= date("j-M-y", strtotime($from)) ?> to <?= date("j-M-y", strtotime($to)) ?>', fontSize: 9 }
                                ],
                                alignment: 'center',
                                margin: [0, 5, 0, 0]
                            },
                            {
                                width: '33%',
                                text: [
                                    'Registry Office\n',
                                    'Cinema Road\n',
                                    'Sheohar 843329, Bihar'
                                ],
                                fontSize: 9,
                                alignment: 'right'
                            }
                        ],
                        margin: [0, 0, 0, 15]
                    });

                    var tableNode = doc.content[1].table;
                    tableNode.widths = ['10%', '30%', '12%', '12%', '8%', '10%', '8%', '10%'];
                    doc.styles.tableHeader.alignment = 'left';

                    // 2. Right-align numeric columns
                    for (var i = 1; i < tableNode.body.length; i++) {
                        if (tableNode.body[i] && tableNode.body[i].length >= 8) {
                            for (var c = 4; c <= 7; c++) { tableNode.body[i][c].alignment = 'right'; }
                        }
                    }
                    for (var h = 4; h <= 7; h++) { tableNode.body[0][h].alignment = 'right'; }

                    // 3. Total row
                    tableNode.body.push([
                        { text: 'Total', colSpan: 4, alignment: 'right', bold: true, fillColor: '#f8f9fa' },
                        {}, {}, {},
                        { text: '<?= $totalQty ?>', alignment: 'right', bold: true, fillColor: '#f8f9fa' },
                        { text: '', fillColor: '#f8f9fa' },
                        { text: '', fillColor: '#f8f9fa' },
                        { text: '<?= number_format($totalAmt, 2) ?>', alignment: 'right', bold: true, fillColor: '#f8f9fa' }
                    ]);

                    // 4. Borders and padding
                    doc.content[1].layout = {
                        hLineWidth: function () { return 1; },
                        vLineWidth: function () { return 1; },
                        hLineColor: function () { return '#dee2e6'; },
                        vLineColor: function () { return '#dee2e6'; },
                        paddingTop: function () { return 4; },
                        paddingBottom: function () { return 4; }
                    };
                }
            }
        ]
    });
    <?php endif; ?>
});
</script>