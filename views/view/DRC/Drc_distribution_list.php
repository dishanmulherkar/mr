<?php
$pageTitle = "DRC Distribution List";
include 'view/layout/header.php';

// Expected from controller: $mr_id (int)
?>
<style>
    .list-filter {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
        margin-bottom: 12px;
    }
    .list-filter label { font-size: 13px; color: #64748b; }
    .list-filter input[type=date] {
        padding: 8px 6px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 14px;
    }
    .btn-filter {
        padding: 8px 16px;
        background: #0f766e;
        color: #fff;
        border: 0;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-add {
        margin-left: auto;
        padding: 8px 16px;
        background: #16a34a;
        color: #fff;
        border-radius: 6px;
        font-weight: 600;
        text-decoration: none;
    }
    .sum-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 12px;
        display: flex;
        justify-content: space-between;
        font-size: 14px;
    }
    .sum-card b { color: #0f766e; font-size: 16px; }
    .amt-col { text-align: right; font-weight: 600; }
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>config/config/salesentry.css">

<div class="page-content">

    <!-- ── Filter ───────────────────────────────────── -->
    <div class="list-filter">
        <label>From</label>
        <input type="date" id="from-date">
        <label>To</label>
        <input type="date" id="to-date">
        <button id="btn-filter" class="btn-filter">Filter</button>
        <a class="btn-add" href="<?= BASE_URL ?>drc/drcDistribution">+ New</a>
    </div>

    <!-- ── Total ────────────────────────────────────── -->
    <div class="sum-card">
        <span>Total Distributed: <b id="sum-total">₹ 0.00</b></span>
        <span>Entries: <b id="sum-count">0</b></span>
    </div>

    <!-- ── List ─────────────────────────────────────── -->
    <div class="inv-table-wrap">
        <table class="inv-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th class="amt-col">Amount</th>
                </tr>
            </thead>
            <tbody id="list-tbody">
                <tr>
                    <td colspan="4" style="text-align:center;color:var(--txt-muted);padding:22px 0;">Loading…</td>
                </tr>
            </tbody>
        </table>
    </div>

</div><!-- /.page-content -->

<script>
    const mr_id = <?= (int)$mr_id ?>;
    const BASE_URL = "<?= BASE_URL ?>";
</script>

<?php include 'view/layout/footer.php'; ?>

<script>
function inr(n) {
    return '₹ ' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function esc(s) {
    return $('<div>').text(s ?? '').html();
}

function formatDate(d) {
    const dt = new Date(d.replace(' ', 'T'));
    if (isNaN(dt)) return esc(d);
    return dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function loadList() {
    $.ajax({
        url: `${BASE_URL}drc/drcDistributionData`,   // change to your real controller/method
        type: 'GET',
        data: {
            mr_id: mr_id,
            from: $('#from-date').val(),
            to: $('#to-date').val()
        },
        dataType: 'json',
        success: function(res) {
            let html = '';
            let total = 0;

            if (!res.length) {
                html = '<tr><td colspan="4" style="text-align:center;color:var(--txt-muted);padding:22px 0;">No distributions found</td></tr>';
            } else {
                $.each(res, function(i, row) {
                    total += parseFloat(row.amount);
                    html += `<tr>
                        <td>${i + 1}</td>
                        <td>${formatDate(row.created_at)}</td>
                        <td>${esc(row.customer_name || ('Customer #' + row.reference_id))}</td>
                        <td class="amt-col">${inr(row.amount)}</td>
                    </tr>`;
                });
            }

            $('#list-tbody').html(html);
            $('#sum-total').text(inr(total));
            $('#sum-count').text(res.length);
        },
        error: function() {
            $('#list-tbody').html('<tr><td colspan="4" style="text-align:center;color:#dc2626;padding:22px 0;">Failed to load list</td></tr>');
        }
    });
}

$(function () {
    $('#btn-filter').on('click', loadList);
    loadList();
});
</script>