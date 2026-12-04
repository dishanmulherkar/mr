<?php 
$pageTitle = "Meeting #" . (int)$meeting['meeting_id'];
include 'view/layout/header.php'; 

$statusMap = [
    'Draft'     => ['badge-draft', 'In Process'],
    'Completed' => ['badge-completed', 'Settled'],
    'Cancelled' => ['badge-cancelled', 'Cancelled'],
];
[$badgeClass, $statusLabel] = $statusMap[$meeting['status']] ?? ['badge-draft', $meeting['status']];
?>
<style>
    .status-badge { color:#fff !important; font-size:14px; padding:6px 12px; border-radius:12px; font-weight:600; display:inline-block; }
    .badge-draft     { background:#ffc107; color:#212529 !important; }
    .badge-completed { background:#28a745; }
    .badge-cancelled { background:#dc3545; }

    .invoice-wrapper { background:#fff; border:1px solid #e0e0e0; border-radius:8px; padding:18px; margin-bottom:20px; box-shadow:0 2px 5px rgba(0,0,0,.02); }
    .meta-grid { display:grid; grid-template-columns:1fr 1fr; gap:10px 15px; font-size:13px; }
    .meta-grid small { display:block; color:#6c757d; font-size:11px; }

    .sum-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin:15px 0; }
    @media (min-width:768px) { .sum-grid { grid-template-columns:repeat(4,1fr); } }
    .sum-box { border:1px solid #e9ecef; border-radius:8px; padding:10px; text-align:center; background:#fafafa; }
    .sum-box small { display:block; font-size:11px; color:#6c757d; }
    .sum-box strong { font-size:1.05rem; }

    .section-title { font-size:13px; font-weight:700; color:#495057; text-transform:uppercase; letter-spacing:.4px; margin:18px 0 10px; }

    .bill-card { border:1px solid #e9ecef; border-radius:8px; padding:12px; margin-bottom:10px; background:#fff; }
    .bill-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
    .bill-no { font-weight:700; }
    .bill-date { font-size:12px; color:#6c757d; }
    .bill-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:6px; text-align:center; font-size:12px; }
    .bill-grid small { display:block; color:#6c757d; font-size:10px; }
    .bill-payable { margin-top:8px; padding-top:8px; border-top:1px dashed #dee2e6; display:flex; justify-content:space-between; font-weight:700; }

    .adj-row { display:flex; justify-content:space-between; align-items:center; padding:10px 12px; border:1px solid #e9ecef; border-radius:8px; margin-bottom:8px; }
    .adj-cat { font-size:11px; color:#6c757d; }

    .grand-total { background:#f8f9fa; border-radius:8px; padding:14px; display:flex; justify-content:space-between; align-items:center; font-weight:700; margin-top:15px; }
    .grand-total .amt { font-size:1.4rem; color:#28a745; }

    .text-success { color:#28a745 !important; }
    .text-danger  { color:#dc3545 !important; }

    .bt-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.05);margin-bottom:14px}
  .bt-wrap{width:100%;overflow-x:auto}
  .bt-table{width:100%;table-layout:fixed;border-collapse:collapse;font-size:12px;font-variant-numeric:tabular-nums;margin:0}

  .bt-table thead th{background:#1e293b;color:#f8fafc;font-size:10.5px;font-weight:600;text-transform:uppercase;letter-spacing:.4px;padding:8px 6px;text-align:left;vertical-align:middle}
  .bt-table tbody td{padding:8px 6px;border-bottom:1px solid #f1f5f9;color:#1e293b;vertical-align:middle;word-wrap:break-word}
  .bt-table tbody tr:nth-child(even){background:#f8fafc}
  .bt-table tbody tr:hover{background:#f1f5f9}
  .bt-table tfoot td{background:#f1f5f9;border-top:2px solid #cbd5e1;padding:8px 6px;font-size:11.5px;font-weight:700}

  .bt-table .bt-r{text-align:right}
  .bt-no{display:block;font-weight:700;color:#0f172a;line-height:1.2}
  .bt-date{display:block;font-size:10.5px;color:#64748b;margin-top:1px}

  .bt-blue{color:#2563eb}
  .bt-green{color:#16a34a;font-weight:600}
  .bt-red{color:#dc2626;font-weight:600;display:block}
  .bt-muted{color:#94a3b8}
  .bt-payable{background:rgba(254,243,199,.45);font-weight:700}
  .bt-table tfoot td.bt-payable-total{background:#f59e0b;color:#0f172a}
  .bt-empty{text-align:center;color:#64748b;padding:24px 6px}

  @media (max-width:480px){
    .bt-table{font-size:12px}
    .bt-table thead th{font-size:12px;padding:7px 3px}
    .bt-table tbody td,.bt-table tfoot td{padding:6px 3px}
    .bt-date{font-size:12px}
  }
</style>

<div class="page-content container mt-3 mb-5">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0">Meeting #<?= (int)$meeting['meeting_id'] ?></h5>
        <a href="<?= BASE_URL ?>meeting/mr_meetings" class="btn btn-secondary btn-sm">
            <i class="fa fa-arrow-left"></i> Back
        </a>
    </div>

    <?php if ($meeting['status'] === 'Cancelled'): ?>
        <div class="alert alert-danger py-2"><i class="fa fa-ban"></i> This meeting settlement has been cancelled.</div>
    <?php endif; ?>

    <div class="invoice-wrapper">

        <!-- Header -->
        <div class="d-flex justify-content-between align-items-start pb-3 mb-3 border-bottom">
            <div>
                <h5 class="text-primary mb-1">Meeting Settlement</h5>
                <span class="text-muted" style="font-size:13px;">
                    <i class="fa fa-calendar-alt"></i> <?= htmlspecialchars($meeting['meeting_date']) ?>
                </span>
            </div>
            <span class="status-badge <?= $badgeClass ?>"><?= $statusLabel ?></span>
        </div>

        <!-- Meta -->
        <div class="meta-grid">
            <div><small>Stockist</small><strong><?= htmlspecialchars($meeting['stockist_name']) ?></strong></div>
        </div>

        <?php
        $sumNet = $sumPaid = $sumCd = $sumRev = $sumPayable = 0;
        foreach (($bills ?? []) as $b) {
            $sumNet     += (float)($b['net_amount'] ?? $b['sub_total'] ?? $b['pending_amount'] ?? 0);
            $sumPaid    += (float)($b['paid_amt'] ?? 0);
            $sumCd      += (float)($b['cd_deducted'] ?? 0);
            $sumRev     += (float)($b['penalty_amount'] ?? 0);
            $sumPayable += (float)($b['net_payable'] ?? 0);
        }
        ?>
        <div class="bt-card">
          <div class="bt-wrap">
            <table class="bt-table">
              <thead>
                <tr>
                  <th style="width:22%;">Bill / Date</th>
                  <th class="bt-r" style="width:19%;">Net</th>
                  <th class="bt-r" style="width:18%;">Paid</th>
                  <th class="bt-r" style="width:20%;">CD / Rev</th>
                  <th class="bt-r" style="width:21%;">Payable</th>
                </tr>
              </thead>
              <tbody>
<?php if (!empty($bills)): ?>
  <?php foreach ($bills as $b):
      $net  = (float)($b['net_amount'] ?? $b['sub_total'] ?? $b['pending_amount'] ?? 0);
      $paid = (float)($b['paid_amt'] ?? 0);
      $cd   = (float)($b['cd_deducted'] ?? 0);
      $rev  = (float)($b['penalty_amount'] ?? 0);
      $pay  = (float)($b['net_payable'] ?? 0);
      $date = !empty($b['bill_date']) ? date('d/m/y', strtotime($b['bill_date'])) : '-';
  ?>
  <tr data-inward="<?= (int)$b['inward_id'] ?>"
    data-inward-no="<?= htmlspecialchars($b['inward_no'] ?? '') ?>"
    data-net="<?= $net ?>"
    data-saved-paid="<?= $paid ?>"
    data-saved-pay="<?= $pay ?>">
    <td>
      <span class="bt-no"><?= htmlspecialchars($b['inward_no'] ?? '-') ?></span>
      <span class="bt-date"><?= $date ?></span>
    </td>
    <td class="bt-r">₹<?= number_format($net, 2) ?></td>
    <td class="bt-r bt-blue js-paid">₹<?= number_format($paid, 2) ?></td>
    <td class="bt-r js-cd">
      <?php if ($rev > 0): ?>
        <span class="bt-red">+₹<?= number_format($rev, 2) ?></span>
      <?php elseif ($cd > 0): ?>
        <span class="bt-green">-₹<?= number_format($cd, 2) ?></span>
      <?php else: ?>
        <span class="bt-muted">—</span>
      <?php endif; ?>
    </td>
    <td class="bt-r bt-payable js-pay <?= $pay < 0 ? 'bt-green' : '' ?>">₹<?= number_format($pay, 2) ?></td>
  </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><td colspan="5" class="bt-empty">No bills attached.</td></tr>
<?php endif; ?>
</tbody>
<?php if (!empty($bills)): ?>
<tfoot>
  <tr>
    <td class="bt-r" style="font-size:10px;">TOTAL</td>
    <td class="bt-r">₹<?= number_format($sumNet, 2) ?></td>
    <td class="bt-r bt-blue" id="ftPaid">₹<?= number_format($sumPaid, 2) ?></td>
    <td class="bt-r" id="ftCd">
      <span class="bt-green">-₹<?= number_format($sumCd, 2) ?></span>
      <?php if ($sumRev > 0): ?><span class="bt-red">+₹<?= number_format($sumRev, 2) ?></span><?php endif; ?>
    </td>
    <td class="bt-r bt-payable-total" id="ftPay">₹<?= number_format($sumPayable, 2) ?></td>
  </tr>
</tfoot>
<?php endif; ?>
            </table>
          </div>
        </div>

        <!-- Adjustments -->
        <?php if (!empty($adjustments)): ?>
            <div class="section-title"><i class="fa fa-sliders-h"></i> Adjustments</div>
            <?php foreach ($adjustments as $adj): ?>
                <div class="adj-row">
                    <div>
                        <div><?= htmlspecialchars($adj['description'] ?: $adj['adj_category']) ?></div>
                        <?php if ( !empty($adj['description']) && !empty($adj['adj_category'])  ): ?>
                            <div class="adj-cat"><?= htmlspecialchars($adj['adj_category']) ?></div>
                        <?php endif; ?>
                    </div>
                    <strong class="<?= $adj['adj_type'] === '+' ? 'text-success' : 'text-danger' ?>">
                        <?= htmlspecialchars($adj['adj_type']) ?> ₹<?= number_format($adj['amount'], 2) ?>
                    </strong>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Notes -->
        <?php if (!empty($meeting['notes'])): ?>
            <div class="section-title"><i class="fa fa-sticky-note"></i> Remarks</div>
            <div class="p-2 border rounded bg-light" style="font-size:13px;">
                <?= nl2br(htmlspecialchars($meeting['notes'])) ?>
            </div>
        <?php endif; ?>

        <div class="grand-total">
    <div>
        <span>FINAL MEETING AMOUNT</span>
        <div><small class="text-muted" id="finalNote">Saved amount</small></div>
    </div>
    <span class="amt" id="finalAmt">₹<?= number_format($meeting['final_amount'], 2) ?></span>
</div>

<div class="grand-total" id="dueBox" style="background:#fff1f2;border:1px solid #fecdd3;display:none;">
    <div>
        <span>REMAINING DUE</span>
        <div><small class="text-muted">Final amount minus payments received since the meeting</small></div>
    </div>
    <span class="amt" id="dueAmt" style="color:#dc2626;">₹0.00</span>
</div>


        <?php
$payByBill = [];
foreach (($payments ?? []) as $p) { $payByBill[$p['inward_no']][] = $p; }
?>
<?php if (!empty($payByBill)): ?>
    <div class="section-title"><i class="fa fa-money-bill-wave"></i> Bill Payments</div>
    <div class="bt-card">
      <div class="bt-wrap">
        <table class="bt-table">
          <thead>
            <tr>
              <th style="width:34%;">Bill</th>
              <th style="width:33%;">Payment Date</th>
              <th class="bt-r" style="width:33%;">Pmt Amt</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($payByBill as $invNo => $rows): $billPaid = 0; ?>
            <?php foreach ($rows as $i => $p): $billPaid += (float)$p['pmt_amt']; ?>
              <tr>
                <td><?= $i === 0 ? '<span class="bt-no">'.htmlspecialchars($invNo).'</span>' : '' ?></td>
                <td><?= !empty($p['payment_date']) ? date('d/m/y', strtotime($p['payment_date'])) : '-' ?></td>
                <td class="bt-r bt-blue">₹<?= number_format((float)$p['pmt_amt'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($rows) > 1): ?>
              <tr>
                <td colspan="2" class="bt-r" style="font-size:10.5px;">Total paid on <?= htmlspecialchars($invNo) ?></td>
                <td class="bt-r bt-payable">₹<?= number_format($billPaid, 2) ?></td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
<?php endif; ?>

    </div>
</div>
<?php include 'view/layout/footer.php'; ?>
<?php
$paidAfter = [];   // payments on/after the meeting date, per bill (keyed by inward_no)
$paidAll   = [];   // all payments, per bill (keyed by inward_no)
$mDate = substr($meeting['meeting_date'], 0, 10);
foreach (($payments ?? []) as $p) {
    $key = (string)($p['inward_no'] ?? '');
    $amt = (float)($p['pmt_amt'] ?? 0);
    $paidAll[$key] = ($paidAll[$key] ?? 0) + $amt;
    if (!empty($p['payment_date']) && substr($p['payment_date'], 0, 10) >= $mDate) {
        $paidAfter[$key] = ($paidAfter[$key] ?? 0) + $amt;
    }
}
?>
<?php if ($meeting['status'] !== 'Cancelled'): ?>
<script>
$(function () {
    const BASE_URL    = "<?= BASE_URL ?>";
    const STOCKIST_ID = <?= (int)$meeting['stockist_id'] ?>;
    const TODAY       = "<?= date('Y-m-d') ?>";
    const SAVED_FINAL = <?= (float)$meeting['final_amount'] ?>;
    const ADJ_TOTAL   = <?= (float)($meeting['adjustments_total'] ?? 0) ?>;
    const PAID_AFTER  = <?= json_encode($paidAfter ?: new stdClass()) ?>;
    const PAID_ALL    = <?= json_encode($paidAll ?: new stdClass()) ?>;

    const inr = n => (parseFloat(n) || 0).toLocaleString('en-IN',
        { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const num = v => parseFloat(v) || 0;

    function showDue(finalAmt, paidSince) {
        $('#dueAmt').text('₹' + inr(Math.max(0, finalAmt - paidSince)));
        $('#dueBox').css('display', 'flex');
    }

    // Total paid since meeting across ALL attached bills (used by fallback)
    function totalPaidSinceMeeting() {
            let t = 0;
            $('tr[data-inward]').each(function () {
                t += paidSinceSaved($(this), null);
            });
            return t;
        }

    function fallback(msg) {
        $('#finalNote').text(msg);
        showDue(SAVED_FINAL, totalPaidSinceMeeting());
    }

    function applyLive(res) {
        if (!res || !res.success) {
            console.error('get_outstanding returned success=false', res);
            fallback('Live CD unavailable: ' + ((res && res.msg) || 'server said no') + ' (showing saved)');
            return;
        }

        const rows = res.bill_details || res.bills || [];
        const liveById = {}, liveByNo = {};
        rows.forEach(b => {
            if (b.inward_id !== undefined && b.inward_id !== null) liveById[parseInt(b.inward_id, 10)] = b;
            if (b.inward_no) liveByNo[String(b.inward_no)] = b;
        });

        let totalPay = 0, totalCd = 0, totalRev = 0,  paidSinceSettled = 0;

        $('tr[data-inward]').each(function () {
            const $tr = $(this);
            const id  = parseInt($tr.attr('data-inward'), 10);
            const no  = $tr.attr('data-inward-no') || '';
            const b   = liveById[id] || liveByNo[no] || null;
            paidSinceSettled += paidSinceSaved($tr, b);

            const pendingLive = b ? num(b.pending_amount) : 0;
            const isAdvance   = !!b && pendingLive < 0;
            const isSettled   = !b || pendingLive === 0;
            let payable;

            // Paid column
            // const paidNow = Math.max(num(PAID_ALL[no]), b ? num(b.paid_amt) : 0);
            // if (paidNow > 0) {
            //     $tr.find('.js-paid').text('₹' + inr(paidNow));
            //     totalPaid += paidNow;
            // } else {
            //     totalPaid += num($tr.find('.js-paid').text().replace(/[₹,]/g, ''));
            // }

            if (isAdvance) {
                payable = Math.round(pendingLive);
                $tr.find('.js-cd').html('<span class="bt-muted">—</span>');
            } else if (!isSettled) {
                const cd4 = num(b.eligible_4_cd), cd2 = num(b.eligible_2_cd);
                const cd  = (cd4 + cd2 > 0) ? (cd4 + cd2) : num(b.eligible_cd);
                const pen = num(b.penalty_amount ?? b.cd_penalty_amt);

                const savedPending = num($tr.attr('data-net')) - num($tr.attr('data-saved-paid'));
                payable = Math.round(savedPending - cd + pen);
                totalCd += cd; totalRev += pen;

                $tr.find('.js-cd').html(
                    pen > 0 ? `<span class="bt-red">+₹${inr(pen)}</span>`
                  : cd  > 0 ? `<span class="bt-green">-₹${inr(cd)}</span>`
                  :           '<span class="bt-muted">—</span>');
            } else {
                // fully paid: keep saved payable, count payments received since the meeting
                payable = num($tr.attr('data-saved-pay'));
            }

            totalPay += payable;
            $tr.find('.js-pay').text('₹' + inr(payable)).toggleClass('bt-green', payable < 0);
        });

        // $('#ftPaid').text('₹' + inr(totalPaid));
        $('#ftCd').html(
            `<span class="bt-green">-₹${inr(totalCd)}</span>` +
            (totalRev > 0 ? `<span class="bt-red">+₹${inr(totalRev)}</span>` : ''));
        $('#ftPay').text('₹' + inr(totalPay));

        const liveFinal = Math.round(totalPay + ADJ_TOTAL);
        const diff      = liveFinal - Math.round(SAVED_FINAL);

        $('#finalAmt').text('₹' + inr(liveFinal));
        $('#finalNote').text('Live (CD as of <?= date('d/m/Y') ?>)' +
            (diff === 0 ? '' : ' · saved ₹' + inr(SAVED_FINAL)));

        showDue(liveFinal, paidSinceSettled);
    }

    $.ajax({
        url: BASE_URL + 'payment/get_outstanding',
        type: 'GET',
        dataType: 'json',
        data: { stockist_id: STOCKIST_ID, date: TODAY, payment_date: TODAY }
    })
    .done(function (res) {
        try { applyLive(res); }
        catch (e) {
            console.error('applyLive error:', e);
            fallback('Live CD error (see console) · showing saved');
        }
    })
    .fail(function (xhr, status, err) {
        console.error('get_outstanding failed:', xhr.status, status, err,
                      (xhr.responseText || '').substring(0, 500));
        fallback('Could not load live CD (HTTP ' + xhr.status + ') · showing saved');
    });
});
</script>
<?php endif; ?>