<?php
$pageTitle = "DRC Distribution";
include 'view/layout/header.php';

// Expected from controller:
//   $mr_id (int)
//   $wallet_balance (float)  -> getDrcDistriBalance($mr_id)
$wallet_balance = (float)($wallet_balance ?? 0);
?>
<style>
    .wallet-card {
        background: linear-gradient(135deg, #0f766e, #14b8a6);
        color: #fff;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 14px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .wallet-card .wl-label { font-size: 13px; opacity: .9; }
    .wallet-card .wl-amount { font-size: 26px; font-weight: 700; }

    .dist-form {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px;
    }
    .dist-form .fld { margin-bottom: 14px; }
    .dist-form label { display: block; font-size: 13px; color: #64748b; margin-bottom: 4px; font-weight: 500; }
    .dist-form select,
    .dist-form input[type=number] {
        width: 100%;
        padding: 10px;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        font-size: 15px;
        box-sizing: border-box;
    }
    .dist-form input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 1px #3b82f6; }

    .remain-row {
        display: flex;
        justify-content: space-between;
        font-size: 13px;
        color: #64748b;
        margin-bottom: 14px;
    }
    .remain-row b { color: #1e293b; }
    .remain-row b.neg { color: #dc2626; }

    .btn-paid {
        width: 100%;
        padding: 12px;
        background: #16a34a;
        color: #fff;
        border: 0;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-paid:disabled { background: #94a3b8; cursor: not-allowed; }
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>config/config/salesentry.css">

<div class="page-content">

    <!-- ── Wallet ───────────────────────────────────── -->
    <div class="wallet-card">
        <div>
            <div class="wl-label">DRC Distribution Wallet</div>
            <div class="wl-amount" id="wallet-balance">₹ <?= number_format($wallet_balance, 2) ?></div>
        </div>
    </div>
     <div class="page-header d-flex justify-content-between align-items-center mb-3">
        <h4>DRC Settlement</h4>
        <a href="<?= BASE_URL ?>drc/drcDistributionList" style="padding: 6px 9px; background: #6c757d;" class="btn-submit">
            <i class="fa fa-arrow-left"></i> Back to List
        </a>
    </div>

    <!-- ── Form ─────────────────────────────────────── -->
    <div class="dist-form">
        <div class="fld">
            <label for="customer-select">Customer</label>
            <select id="customer-select" class="form-control">
                <option value="">Select Customer</option>
            </select>
        </div>

        <div class="fld">
            <label for="amount-input">Amount (₹)</label>
            <input type="number" id="amount-input" placeholder="0.00" min="0" step="0.01" inputmode="decimal">
        </div>

        <div class="remain-row">
            <span>Balance after payment</span>
            <b id="remain-amount">₹ <?= number_format($wallet_balance, 2) ?></b>
        </div>

        <button id="btn-paid" class="btn-paid" disabled>Paid</button>
    </div>

    <div id="toast"></div>
</div><!-- /.page-content -->

<script>
    const mr_id = <?= (int)$mr_id ?>;
    const BASE_URL = "<?= BASE_URL ?>";
    let walletBalance = <?= json_encode(round($wallet_balance, 2)) ?>;
</script>

<?php include 'view/layout/footer.php'; ?>

<script>
/* ════════════════════════════════════════════════════
   HELPERS
════════════════════════════════════════════════════ */
function inr(n) {
    return '₹ ' + Number(n).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function showToast(msg, ok) {
    const $t = $('#toast');
    $t.text(msg).css({
        position: 'fixed', bottom: '20px', left: '50%', transform: 'translateX(-50%)',
        padding: '10px 18px', borderRadius: '8px', color: '#fff', zIndex: 9999,
        background: ok ? '#16a34a' : '#dc2626'
    });
    setTimeout(() => $t.text('').removeAttr('style'), 3000);
}

function refreshForm() {
    const amt    = parseFloat($('#amount-input').val()) || 0;
    const remain = walletBalance - amt;

    $('#remain-amount').text(inr(remain)).toggleClass('neg', remain < 0);
    $('#btn-paid').prop('disabled', !($('#customer-select').val() && amt > 0 && amt <= walletBalance));
}

/* ════════════════════════════════════════════════════
   CUSTOMER LOADER & INIT  (all customers - no type)
════════════════════════════════════════════════════ */
function loadCustomers(type = '', savedCustomerId = null) {
    $.ajax({
        url: `${BASE_URL}SalesEntry/get_customer`,
        type: 'GET',
        data: {
            mr_id: mr_id,
            type: type
        },
        dataType: 'json',
        success: function(res) {
            let html = '<option value="">Select Customer</option>';

            $.each(res, function(i, row){
                html += `<option value="${row.c_id}">${row.customer_name}</option>`;
            });

            $('#customer-select').html(html);

            if (savedCustomerId) {
                $('#customer-select').val(savedCustomerId);
            }

            $('#customer-select').trigger('change.select2');
            refreshForm();
        },
        error: function() {
            showToast('Failed to load customers', false);
        }
    });
}

/* ════════════════════════════════════════════════════
   SUBMIT (PAID)
════════════════════════════════════════════════════ */
function submitDistribution() {
    $('#btn-paid').prop('disabled', true);

    $.ajax({
        url: `${BASE_URL}drc/drcDistribution`,   // change to your real controller/method
        type: 'POST',
        data: {
            customer_id: $('#customer-select').val(),
            amount: $('#amount-input').val()
        },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                walletBalance = parseFloat(res.balance);
                $('#wallet-balance').text(inr(walletBalance));
                $('#customer-select').val('').trigger('change.select2');
                $('#amount-input').val('');
                showToast(res.msg, true);
            } else {
                showToast(res.msg || 'Something went wrong', false);
            }
            refreshForm();
        },
        error: function() {
            showToast('Network error', false);
            refreshForm();
        }
    });
}

/* ════════════════════════════════════════════════════
   INIT
════════════════════════════════════════════════════ */
$(function () {
    if ($.fn.select2) {
        $('#customer-select').select2({ width: '100%' });
    }

    $('#customer-select').on('change', refreshForm);
    $('#amount-input').on('input', refreshForm);
    $('#btn-paid').on('click', submitDistribution);

    loadCustomers();   // no type = Chemist + Doctor together
    refreshForm();
});
</script>