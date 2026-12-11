<?php

class Drc_settlement_model {
    private $con;

    public function __construct($con) {
        $this->con = $con;
    }

    // Stockists linked to this MR (via headquarter)
    public function getStockists($mr_id) {
        $mr_id = (int)$mr_id;
        $stmt = $this->con->prepare("
            SELECT s.stockist_id, s.stockist_name
            FROM stockists s
            INNER JOIN mr_users m ON m.hq_id = s.hq_id
            WHERE m.m_id = ?
            ORDER BY s.stockist_name ASC
        ");
        $stmt->bind_param("i", $mr_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // Check that a stockist belongs to the MR
    private function stockistBelongsToMr($stockist_id, $mr_id) {
        $stmt = $this->con->prepare("
            SELECT 1
            FROM stockists s
            INNER JOIN mr_users m ON m.hq_id = s.hq_id
            WHERE s.stockist_id = ? AND m.m_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $stockist_id, $mr_id);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }

    // Current DRC wallet balance of the MR (increase - decrease)
    public function getDrcWalletBalance($mr_id) {
        $mr_id = (int)$mr_id;
        $stmt = $this->con->prepare("
            SELECT COALESCE(SUM(CASE WHEN balance_action = 'increase' THEN amount ELSE -amount END), 0) AS bal
            FROM payment_ledgers
            WHERE user_id = ? AND ledger_type = 'drc_wallet'
        ");
        $stmt->bind_param("i", $mr_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return round((float)($row['bal'] ?? 0), 2);
    }

    // Outstanding debt of a stockist (used to cap the settlement)
    public function getStockistDebt($stockist_id) {
        $stockist_id = (int)$stockist_id;
        $stmt = $this->con->prepare("
            SELECT COALESCE(SUM(CASE WHEN balance_action = 'increase' THEN amount ELSE -amount END), 0) AS debt
            FROM payment_ledgers
            WHERE stockist_id = ? AND ledger_type = 'debt'
        ");
        $stmt->bind_param("i", $stockist_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (float)($row['debt'] ?? 0);
    }

    // History of DRC settlements of this MR
    public function getSettlements($mr_id, $stockist_id = 0, $from_date = '', $to_date = '') {
        $sql = "
            SELECT pd.id, pd.stockist_id, s.stockist_name, pd.amount_paid, pd.payment_date,
                   pd.payment_method, pd.bank_details AS notes, pd.approval_status
            FROM payment_details pd
            LEFT JOIN stockists s ON s.stockist_id = pd.stockist_id
            WHERE pd.approved_by = ? AND pd.commission_type = 'drc'
        ";
        $types  = "i";
        $params = [(int)$mr_id];

        if ($stockist_id > 0) {
            $sql .= " AND pd.stockist_id = ?";
            $types .= "i";
            $params[] = (int)$stockist_id;
        }
        if ($from_date !== '') {
            $sql .= " AND pd.payment_date >= ?";
            $types .= "s";
            $params[] = date('Y-m-d', strtotime($from_date));
        }
        if ($to_date !== '') {
            $sql .= " AND pd.payment_date <= ?";
            $types .= "s";
            $params[] = date('Y-m-d', strtotime($to_date));
        }
        $sql .= " ORDER BY pd.id DESC";

        $stmt = $this->con->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    // =====================================================================
    // MR pays a stockist's bills from the DRC wallet. Settles immediately
    // (no approval). Same logic as admin submitManualEntry (old_bill, DRC).
    //
    // NOTE: settleOpeningBalance() and settleInwardBills() must exist in
    // this class. Copy them from the admin payment model.
    // =====================================================================


      /**
     * CD day-windows + Hand Delivery flag for a stockist.
     */
    private function getStockistCdRules($stockist_id)
    {
        $rules = ['cd_4_days' => 10, 'cd_2_days' => 30, 'is_hand_delivery' => 0];

        $stmt = $this->con->prepare("
            SELECT
                COALESCE(s.is_hand_delivery, 0) AS is_hand_delivery,
                r.cd_4_percent_days,
                r.cd_2_percent_days
            FROM stockists s
            LEFT JOIN headquarter h ON h.headquarter_id = s.hq_id
            LEFT JOIN super_stockist_cd_rules r ON r.super_stockist_id = h.super_stockist_id
            WHERE s.stockist_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("i", $stockist_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $rules['is_hand_delivery'] = (int)$row['is_hand_delivery'];
            if ($row['cd_4_percent_days'] !== null) {
                $rules['cd_4_days'] = (int)$row['cd_4_percent_days'];
            }
            if ($row['cd_2_percent_days'] !== null) {
                $rules['cd_2_days'] = (int)$row['cd_2_percent_days'];
            }
        }
        return $rules;
    }

    /**
     * Settle inward bills (oldest first) with CD logic.
     * Used by processApproval, submitManualEntry (old_bill) and submitManualPayEntry.
     * Returns the cash still unallocated.
     *
     * cd_percent is only READ. We write cd_applied_percent, cd_penalty_amt, cd_earned_amt.
     */
    private function settleInwardBills($stockist_id, $mr_id, $ledger_id, $payment_id, $payment_date, $remaining_payment)
    {
        $remaining_payment = round((float)$remaining_payment, 2);
        if ($remaining_payment <= 0) {
            return $remaining_payment;
        }

        $rules            = $this->getStockistCdRules($stockist_id);
        $cd_4_days        = $rules['cd_4_days'];
        $cd_2_days        = $rules['cd_2_days'];
        $is_hand_delivery = $rules['is_hand_delivery'];

        // Hand Delivery stockists keep the 4% window for the full $cd_2_days (30 days)
        if ($is_hand_delivery === 1) {
            $cd_4_days = $cd_2_days;
        }

        $stmt_bills = $this->con->prepare("
            SELECT
                si.inward_id,
                si.grand_total,
                si.paid_amt,
                si.inward_no,
                si.sub_total,
                COALESCE(si.business_value, si.sub_total, 0) AS business_value,
                COALESCE(si.cd_percent, 0)         AS cd_percent,
                COALESCE(si.cd_applied_percent, 0) AS cd_applied_percent,
                COALESCE(si.cd_penalty_amt, 0)     AS cd_penalty_amt,
                COALESCE(si.cd_earned_amt, 0)      AS cd_earned_amt,
                DATEDIFF(?, COALESCE(o.dispatch_date, si.inward_date)) AS age_days
            FROM stock_inward si
            LEFT JOIN `orders` o ON si.order_id = o.order_id
            WHERE si.stockist_id = ? AND LOWER(si.pay_status) != 'paid'
            ORDER BY COALESCE(o.dispatch_date, si.inward_date) ASC, si.inward_id ASC
            FOR UPDATE
        ");
        $stmt_bills->bind_param("si", $payment_date, $stockist_id);
        $stmt_bills->execute();
        $unpaid_bills = $stmt_bills->get_result();
        $stmt_bills->close();

        if ($unpaid_bills->num_rows === 0) {
            return $remaining_payment;
        }

        // Cash allocation to an invoice
        $stmt_alloc = $this->con->prepare("
            INSERT INTO payment_allocations (ledger_id, inward_id, amount_allocated)
            VALUES (?, ?, ?)
        ");
        $alloc_ledger_id = $ledger_id;
        $alloc_inward_id = 0;
        $alloc_amount    = 0.00;
        $stmt_alloc->bind_param("iid", $alloc_ledger_id, $alloc_inward_id, $alloc_amount);

        // Invoice update. cd_percent is intentionally NOT touched.
        $stmt_update = $this->con->prepare("
            UPDATE stock_inward
            SET paid_amt = ?, pay_status = ?, cd_applied_percent = ?,
                cd_penalty_amt = cd_penalty_amt + ?, cd_earned_amt = cd_earned_amt + ?
            WHERE inward_id = ?
        ");
        $upd_paid_amt = 0; $upd_status = ""; $upd_applied_pct = 0;
        $upd_penalty = 0; $upd_earned = 0; $upd_inward_id = 0;
        $stmt_update->bind_param("dsiddi", $upd_paid_amt, $upd_status, $upd_applied_pct, $upd_penalty, $upd_earned, $upd_inward_id);

        // Earned CD ledger (decreases debt)
        $stmt_cd = $this->con->prepare("
            INSERT INTO payment_ledgers (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
            VALUES (?, ?, 'debt', 'payment_made', ?, ?, 'decrease', ?)
        ");
        $cd_stockist_id = 0; $cd_inward_id = 0; $cd_amount = 0; $cd_notes = "";
        $stmt_cd->bind_param("iiids", $cd_stockist_id, $mr_id, $cd_inward_id, $cd_amount, $cd_notes);

        // Reversed CD (penalty) ledger (increases debt)
        $stmt_penalty = $this->con->prepare("
            INSERT INTO payment_ledgers (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
            VALUES (?, ?, 'debt', 'bill_added', ?, ?, 'increase', ?)
        ");
        $pen_stockist_id = 0; $pen_inward_id = 0; $pen_amount = 0; $pen_notes = "";
        $stmt_penalty->bind_param("iiids", $pen_stockist_id, $mr_id, $pen_inward_id, $pen_amount, $pen_notes);

        while ($bill = $unpaid_bills->fetch_assoc()) {
            if ($remaining_payment <= 0) {
                break;
            }

            $inward_id   = (int)$bill['inward_id'];
            $grand_total = (float)$bill['grand_total'];
            $paid_amt    = (float)$bill['paid_amt'];
            $inward_no   = $bill['inward_no'];
            $age_days    = (int)$bill['age_days'];

            $biz_value = (float)$bill['business_value'];
            if ($biz_value <= 0) {
                $biz_value = (float)($bill['sub_total'] ?? 0) > 0 ? (float)$bill['sub_total'] : $grand_total;
            }

            $bill_cd      = (int)$bill['cd_percent'];            // printed on bill, read-only
            $applied_pct  = (int)$bill['cd_applied_percent'];
            $prev_penalty = round((float)$bill['cd_penalty_amt'], 2);
            $prev_earned  = round((float)$bill['cd_earned_amt'], 2);

            // Guard for rows that were not backfilled
            if ($bill_cd > 0 && $prev_penalty == 0 && $applied_pct == 0) {
                $applied_pct = $bill_cd;
            }

            $applied_penalty   = 0.00;
            $applied_earned_cd = 0.00;

            // CD % this payment date qualifies for
            $tier_pct = ($age_days <= $cd_4_days) ? 4 : (($age_days <= $cd_2_days) ? 2 : 0);

            if ($bill_cd > 0) {
                // ---- A) Bill HAS CD printed: reverse it if payment is late ----
                // Idempotent: charge only the part not already charged.
                $allowed_pct     = min($tier_pct, $bill_cd);
                $target_penalty  = round($biz_value * ($bill_cd - $allowed_pct) / 100, 2);
                $applied_penalty = max(0.00, round($target_penalty - $prev_penalty, 2));

                if ($applied_penalty > 0) {
                    $applied_pct = $allowed_pct;

                    $pen_stockist_id = $stockist_id;
                    $pen_inward_id   = $inward_id;
                    $pen_amount      = $applied_penalty;
                    $pen_notes       = "CD Reversed for {$inward_no} [PID:{$payment_id}]";
                    $stmt_penalty->execute();
                }
            } elseif ($prev_earned <= 0 && $tier_pct > 0) {
                // ---- B) Bill has NO CD printed: earn CD once on early clearance ----
                $potential_cd           = round($biz_value * $tier_pct / 100, 2);
                $required_cash_to_clear = round($grand_total - $paid_amt - $potential_cd, 2);

                // 1.00 rupee tolerance
                if ($potential_cd > 0 && $remaining_payment >= ($required_cash_to_clear - 1.00)) {
                    $applied_earned_cd = $potential_cd;
                    $applied_pct       = $tier_pct;   // remembers 2% or 4%

                    $hd_label = ($is_hand_delivery === 1 && $tier_pct === 4) ? " (Hand Delivery)" : "";

                    $cd_stockist_id = $stockist_id;
                    $cd_inward_id   = $inward_id;
                    $cd_amount      = $applied_earned_cd;
                    $cd_notes       = "{$tier_pct}% CD{$hd_label} on Invoice {$inward_no} [PID:{$payment_id}]: ₹" . number_format($applied_earned_cd, 2);
                    $stmt_cd->execute();
                }
            }

            // Cumulative figures (so earlier partial payments are counted)
            $total_penalty = round($prev_penalty + $applied_penalty, 2);
            $total_earned  = round($prev_earned + $applied_earned_cd, 2);

            // Cash needed. The penalty is part of the bill liability, so it is paid
            // from the cash allocated to the invoice (it is NOT also deducted from $remaining_payment).
            $required_cash_balance = round(($grand_total + $total_penalty) - $paid_amt - $total_earned, 2);
            $new_paid_amt          = $paid_amt;

            if ($required_cash_balance > 0) {
                $allocate_amount = min($remaining_payment, $required_cash_balance);

                if ($allocate_amount > 0) {
                    $alloc_ledger_id = $ledger_id;
                    $alloc_inward_id = $inward_id;
                    $alloc_amount    = $allocate_amount;
                    $stmt_alloc->execute();

                    $new_paid_amt      = round($paid_amt + $allocate_amount, 2);
                    $remaining_payment = round($remaining_payment - $allocate_amount, 2);
                }
            }

            // Status (force close on a gap of up to 1.00 rupee)
            $total_cleared   = round($new_paid_amt + $total_earned, 2);
            $total_liability = round($grand_total + $total_penalty, 2);
            $diff_remaining  = round($total_liability - $total_cleared, 2);

            if ($diff_remaining <= 1.00 && $diff_remaining >= 0.00 && $total_cleared > 0) {
                $new_status   = 'paid';
                $new_paid_amt = round($total_liability - $total_earned, 2);
            } else {
                $new_status = ($total_cleared >= $total_liability) ? 'paid' : 'partial';
            }

            $upd_paid_amt    = $new_paid_amt;
            $upd_status      = $new_status;
            $upd_applied_pct = $applied_pct;
            $upd_penalty     = $applied_penalty;   // increment only
            $upd_earned      = $applied_earned_cd; // increment only
            $upd_inward_id   = $inward_id;
            $stmt_update->execute();
        }

        $stmt_alloc->close();
        $stmt_update->close();
        $stmt_cd->close();
        $stmt_penalty->close();

        return $remaining_payment;
    }

     /**
     * Settle opening-balance debt first. Returns the cash still unallocated.
     */
    private function settleOpeningBalance($stockist_id, $ledger_id, $remaining_payment)
    {
        $remaining_payment = round((float)$remaining_payment, 2);
        if ($remaining_payment <= 0) {
            return $remaining_payment;
        }

        $stmt_stk = $this->con->prepare("
            SELECT opening_balance, opening_balance_type
            FROM stockists
            WHERE stockist_id = ?
            LIMIT 1
            FOR UPDATE
        ");
        $stmt_stk->bind_param("i", $stockist_id);
        $stmt_stk->execute();
        $stk_info = $stmt_stk->get_result()->fetch_assoc();
        $stmt_stk->close();

        $ob_amount = (float)($stk_info['opening_balance'] ?? 0);
        $ob_type   = strtolower($stk_info['opening_balance_type'] ?? 'debt');

        if ($ob_amount > 0 && $ob_type === 'debt') {
            $stmt_ob = $this->con->prepare("
                SELECT COALESCE(SUM(pa.amount_allocated), 0) AS total_ob_paid
                FROM payment_allocations pa
                INNER JOIN payment_ledgers pl ON pl.id = pa.ledger_id
                WHERE pl.stockist_id = ? AND (pa.inward_id IS NULL OR pa.inward_id = 0)
            ");
            $stmt_ob->bind_param("i", $stockist_id);
            $stmt_ob->execute();
            $ob_res = $stmt_ob->get_result()->fetch_assoc();
            $stmt_ob->close();

            $already_paid_ob = (float)($ob_res['total_ob_paid'] ?? 0);
            $pending_ob      = max(0.00, round($ob_amount - $already_paid_ob, 2));

            if ($pending_ob > 0) {
                $alloc_to_ob = min($remaining_payment, $pending_ob);

                $stmt_alloc_ob = $this->con->prepare("
                    INSERT INTO payment_allocations (ledger_id, inward_id, amount_allocated)
                    VALUES (?, NULL, ?)
                ");
                $stmt_alloc_ob->bind_param("id", $ledger_id, $alloc_to_ob);
                $stmt_alloc_ob->execute();
                $stmt_alloc_ob->close();

                $remaining_payment = round($remaining_payment - $alloc_to_ob, 2);
            }
        }

        return $remaining_payment;
    }

    public function submitSettlement($data, $mr_id) 
    {
        try {
            $mr_id           = (int)$mr_id;
            $stockist_id     = isset($data['stockist_id']) ? (int)$data['stockist_id'] : 0;
            $amount          = round((float)($data['amount_paid'] ?? $data['amount'] ?? 0), 2);
            $notes           = trim($data['notes'] ?? '');
            $settlement_date = !empty($data['settlement_date']) ? date('Y-m-d', strtotime($data['settlement_date'])) : date('Y-m-d');

            $ledger_wallet_type = 'drc_wallet';
            $settlement_type    = 'drc_settlement';
            $comm_short         = 'drc';

            if ($mr_id <= 0) {
                throw new Exception("Invalid MR session.");
            }
            if ($amount <= 0) {
                throw new Exception("A valid positive amount is required.");
            }
            if ($stockist_id <= 0) {
                throw new Exception("Please select a stockist.");
            }
            if (!$this->stockistBelongsToMr($stockist_id, $mr_id)) {
                throw new Exception("Selected stockist is not linked to you.");
            }

            $this->con->begin_transaction();

            // Lock the MR's wallet rows so parallel submits can't overspend
            $lock = $this->con->prepare("SELECT 1 FROM payment_ledgers WHERE user_id = ? AND ledger_type = 'drc_wallet' FOR UPDATE");
            $lock->bind_param("i", $mr_id);
            $lock->execute();
            $lock->get_result();
            $lock->close();

            $balance = $this->getDrcWalletBalance($mr_id);
            if ($amount > $balance) {
                throw new Exception("Amount exceeds your DRC balance (₹" . number_format(max($balance, 0), 2) . ").");
            }

            $debt = $this->getStockistDebt($stockist_id);
            if ($debt <= 0) {
                throw new Exception("This stockist has no outstanding bills.");
            }
            if ($amount > $debt) {
                throw new Exception("Amount exceeds stockist outstanding (₹" . number_format($debt, 2) . ").");
            }

           // Receipt record (auto-approved by the settling MR)
                $payment_method = 'Commission Adjustment';
                $stmt_pd = $this->con->prepare("
                    INSERT INTO payment_details
                    (stockist_id, mr_id, amount_paid, payment_date, payment_method, bank_details, approval_status, approved_by, approved_at, commission_type)
                    VALUES (?, ?, ?, ?, ?, ?, 'approved', ?, NOW(), ?)
                ");
                $stmt_pd->bind_param(
                    "iidsssis",
                    $stockist_id,
                    $mr_id,
                    $amount,
                    $settlement_date,
                    $payment_method,
                    $notes,
                    $mr_id,
                    $comm_short
                );
                if (!$stmt_pd->execute()) {
                    throw new Exception("Failed to record payment details: " . $stmt_pd->error);
                }
                $payment_id = $this->con->insert_id;
                $stmt_pd->close();

            // Deduct from DRC wallet
            $stmt_w = $this->con->prepare("
                INSERT INTO payment_ledgers
                (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
                VALUES (?, ?, ?, 'settled_to_bill', ?, ?, 'decrease', ?)
            ");
            $stmt_w->bind_param("iisids", $stockist_id, $mr_id, $ledger_wallet_type, $payment_id, $amount, $notes);
            $stmt_w->execute();
            $stmt_w->close();

            // Decrease stockist debt
            $stmt_d = $this->con->prepare("
                INSERT INTO payment_ledgers
                (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
                VALUES (?, ?, 'debt', ?, ?, ?, 'decrease', ?)
            ");
            $stmt_d->bind_param("iisids", $stockist_id, $mr_id, $settlement_type, $payment_id, $amount, $notes);
            $stmt_d->execute();
            $ledger_id = $this->con->insert_id;
            $stmt_d->close();

            // Priority 1: opening balance, Priority 2: inward bills (with CD rules)
            $remaining_payment = $amount;
            $remaining_payment = $this->settleOpeningBalance($stockist_id, $ledger_id, $remaining_payment);
            $remaining_payment = $this->settleInwardBills($stockist_id, $mr_id, $ledger_id, $payment_id, $settlement_date, $remaining_payment);

            $this->con->commit();
            return [
                'success' => true,
                'msg'     => 'DRC settlement completed successfully.' . ($remaining_payment > 0 ? " (₹" . round($remaining_payment, 2) . " saved as unallocated advance)" : '')
            ];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }


    private function rollbackPaymentEffects($payment_id, $stockist_id, $created_at)
{
    $pid_tag = "%[PID:" . (int)$payment_id . "]%";

    // 1. Main ledger rows of this payment. CD / penalty rows are excluded because their
    //    reference_id is an inward_id, which can equal a payment id by coincidence.
    $stmt = $this->con->prepare("
        SELECT id
        FROM payment_ledgers
        WHERE reference_id = ? AND stockist_id = ?
          AND transaction_type IN ('paid_to_bank','settled_to_bill','mrc_settlement','drc_settlement','asm_settlement','payment_made')
         AND (notes IS NULL OR (notes NOT LIKE '%CD%on Invoice%' AND notes NOT LIKE 'CD Reversed%'))
    ");
    $stmt->bind_param("ii", $payment_id, $stockist_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $main_ledger_ids = [];
    while ($r = $res->fetch_assoc()) {
        $main_ledger_ids[] = (int)$r['id'];
    }
    $stmt->close();

    $inwards = []; // inward_id => ['paid','earned','penalty']
    $touch = function ($id) use (&$inwards) {
        if (!isset($inwards[$id])) {
            $inwards[$id] = ['paid' => 0.0, 'earned' => 0.0, 'penalty' => 0.0];
        }
    };

    // 2. Cash allocated to invoices
    if (!empty($main_ledger_ids)) {
        $ledger_in = implode(',', $main_ledger_ids);
        $res = $this->con->query("
            SELECT inward_id, SUM(amount_allocated) AS amt
            FROM payment_allocations
            WHERE ledger_id IN ({$ledger_in}) AND inward_id IS NOT NULL AND inward_id > 0
            GROUP BY inward_id
        ");
        while ($r = $res->fetch_assoc()) {
            $id = (int)$r['inward_id'];
            $touch($id);
            $inwards[$id]['paid'] = (float)$r['amt'];
        }
    }

    // 3. Earned CD rows
    $cd_ledger_ids = [];
    $stmt = $this->con->prepare("
        SELECT id, reference_id AS inward_id, amount
        FROM payment_ledgers
        WHERE stockist_id = ? AND ledger_type = 'debt' AND transaction_type = 'payment_made'
         AND notes LIKE '%CD%on Invoice%'
          AND (notes LIKE ? OR (notes NOT LIKE '%[PID:%' AND created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 5 SECOND)))
    ");
    $stmt->bind_param("isss", $stockist_id, $pid_tag, $created_at, $created_at);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $id = (int)$r['inward_id'];
        $touch($id);
        $inwards[$id]['earned'] += (float)$r['amount'];
        $cd_ledger_ids[] = (int)$r['id'];
    }
    $stmt->close();

    // 4. Penalty rows
    $pen_ledger_ids = [];
    $stmt = $this->con->prepare("
        SELECT id, reference_id AS inward_id, amount
        FROM payment_ledgers
        WHERE stockist_id = ? AND ledger_type = 'debt' AND transaction_type = 'bill_added'
          AND notes LIKE 'CD Reversed for%'
          AND (notes LIKE ? OR (notes NOT LIKE '%[PID:%' AND created_at BETWEEN ? AND DATE_ADD(?, INTERVAL 5 SECOND)))
    ");
    $stmt->bind_param("isss", $stockist_id, $pid_tag, $created_at, $created_at);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $id = (int)$r['inward_id'];
        $touch($id);
        $inwards[$id]['penalty'] += (float)$r['amount'];
        $pen_ledger_ids[] = (int)$r['id'];
    }
    $stmt->close();

    // 5. Roll back each invoice
    if (!empty($inwards)) {
        $stmt_get = $this->con->prepare("
            SELECT grand_total, paid_amt, cd_penalty_amt, cd_earned_amt,
                   COALESCE(cd_percent, 0) AS cd_percent, sub_total,
                   COALESCE(business_value, sub_total, 0) AS business_value
            FROM stock_inward WHERE inward_id = ? FOR UPDATE
        ");
        $stmt_upd = $this->con->prepare("
            UPDATE stock_inward
            SET paid_amt = ?, pay_status = ?, cd_applied_percent = ?,
                cd_penalty_amt = ?, cd_earned_amt = ?
            WHERE inward_id = ?
        ");
        $u_paid = 0; $u_status = ''; $u_applied = 0; $u_pen = 0; $u_earn = 0; $u_id = 0;
        $stmt_upd->bind_param("dsiddi", $u_paid, $u_status, $u_applied, $u_pen, $u_earn, $u_id);

        foreach ($inwards as $inward_id => $d) {
            if ($inward_id <= 0) {
                continue;
            }
            $stmt_get->bind_param("i", $inward_id);
            $stmt_get->execute();
            $inv = $stmt_get->get_result()->fetch_assoc();
            if (!$inv) {
                continue;
            }

            $grand_total = (float)$inv['grand_total'];
            $new_paid    = max(0, round((float)$inv['paid_amt']       - $d['paid'],    2));
            $new_pen     = max(0, round((float)$inv['cd_penalty_amt'] - $d['penalty'], 2));
            $new_earn    = max(0, round((float)$inv['cd_earned_amt']  - $d['earned'],  2));

            $liability = round($grand_total + $new_pen, 2);
            $cleared   = round($new_paid + $new_earn, 2);

            if ($new_paid <= 0 && $new_earn <= 0) {
                $new_status = 'unpaid';
            } elseif (($liability - $cleared) <= 1.00) {
                $new_status = 'paid';
            } else {
                $new_status = 'partial';
            }

            $biz = (float)$inv['business_value'];
            if ($biz <= 0) {
                $biz = (float)($inv['sub_total'] ?? 0) > 0 ? (float)$inv['sub_total'] : $grand_total;
            }
            $bill_cd = (int)$inv['cd_percent'];
            if ($bill_cd > 0) {
                $lost_pct    = ($biz > 0 && $new_pen > 0) ? (int)round($new_pen * 100 / $biz) : 0;
                $new_applied = max(0, $bill_cd - $lost_pct);
            } else {
                $new_applied = ($biz > 0 && $new_earn > 0) ? (int)round($new_earn * 100 / $biz) : 0;
            }

            $u_paid    = $new_paid;
            $u_status  = $new_status;
            $u_applied = $new_applied;
            $u_pen     = $new_pen;
            $u_earn    = $new_earn;
            $u_id      = $inward_id;
            $stmt_upd->execute();
        }
        $stmt_get->close();
        $stmt_upd->close();
    }

    // 6. Delete allocations and ledger rows (only the exact rows found above)
    if (!empty($main_ledger_ids)) {
        $this->con->query("DELETE FROM payment_allocations WHERE ledger_id IN (" . implode(',', $main_ledger_ids) . ")");
    }
    $all_ids = array_unique(array_merge($main_ledger_ids, $cd_ledger_ids, $pen_ledger_ids));
    if (!empty($all_ids)) {
        $this->con->query("DELETE FROM payment_ledgers WHERE id IN (" . implode(',', $all_ids) . ")");
    }
}

    // REVERSE a DRC settlement: wallet back, debt re-opened, bills un-applied.
       // REVERSE a DRC settlement (same flow as admin reverseManualEntry)
    public function reverseSettlement($payment_id, $mr_id)
    {
        try {
            $payment_id = (int)$payment_id;
            $mr_id      = (int)$mr_id;

            if ($payment_id <= 0) {
                throw new Exception("Invalid payment ID.");
            }

            $this->con->begin_transaction();

            // Only the MR's own DRC settlement can be reversed
            $stmt = $this->con->prepare("
                SELECT stockist_id, approval_status, created_at
                FROM payment_details
                WHERE id = ? AND mr_id = ? AND commission_type = 'drc'
                FOR UPDATE
            ");
            $stmt->bind_param("ii", $payment_id, $mr_id);
            $stmt->execute();
            $payment = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$payment || $payment['approval_status'] === 'reversed') {
                throw new Exception("Payment not found or already reversed.");
            }

            // Undo ledgers, allocations and cash discounts (admin logic)
            $this->rollbackPaymentEffects($payment_id, (int)$payment['stockist_id'], $payment['created_at']);

            $stmt_rev = $this->con->prepare("
                UPDATE payment_details
                SET approval_status = 'reversed',
                    bank_details = CONCAT(COALESCE(bank_details, ''), ' [REVERSED by MR on ', NOW(), ']')
                WHERE id = ?
            ");
            $stmt_rev->bind_param("i", $payment_id);
            $stmt_rev->execute();
            $stmt_rev->close();

            $this->con->commit();
            return ['success' => true, 'msg' => 'Settlement reversed. Amount returned to your DRC balance and bills re-opened.'];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'msg' => 'Error: ' . $e->getMessage()];
        }
    }
    /**
     * Undo what settleOpeningBalance() + settleInwardBills() did for a payment:
     *  - paid_amt on each invoice (from payment_allocations)
     *  - CD earned / CD penalty on each invoice (from ledger rows tagged [PID:x])
     *  - opening-balance allocation rows
     */
    private function reverseBillAllocations($payment_id, $stockist_id, $mr_id)
    {
        // 1) The debt ledger row created by this settlement
        $stmt = $this->con->prepare("
            SELECT id FROM payment_ledgers
            WHERE stockist_id = ? AND ledger_type = 'debt'
              AND transaction_type = 'drc_settlement' AND reference_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("ii", $stockist_id, $payment_id);
        $stmt->execute();
        $led = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$led) {
            throw new Exception("Settlement ledger entry not found.");
        }
        $settle_ledger_id = (int)$led['id'];

        // 2) Cash allocated per invoice
        $paid_back = [];
        $stmt = $this->con->prepare("
            SELECT inward_id, SUM(amount_allocated) AS amt
            FROM payment_allocations
            WHERE ledger_id = ? AND inward_id IS NOT NULL AND inward_id > 0
            GROUP BY inward_id
        ");
        $stmt->bind_param("i", $settle_ledger_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $paid_back[(int)$r['inward_id']] = (float)$r['amt'];
        }
        $stmt->close();

        // 3) CD earned / CD reversed (penalty) rows written for this payment
        $earned = []; $penalty = [];
        $tag  = '%[PID:' . $payment_id . ']%';
        $stmt = $this->con->prepare("
            SELECT reference_id, transaction_type, amount
            FROM payment_ledgers
            WHERE stockist_id = ? AND ledger_type = 'debt'
              AND transaction_type IN ('payment_made', 'bill_added')
              AND notes LIKE ?
        ");
        $stmt->bind_param("is", $stockist_id, $tag);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $iid = (int)$r['reference_id'];
            if ($r['transaction_type'] === 'payment_made') {
                $earned[$iid]  = ($earned[$iid]  ?? 0) + (float)$r['amount'];
            } else {
                $penalty[$iid] = ($penalty[$iid] ?? 0) + (float)$r['amount'];
            }
        }
        $stmt->close();

        $inward_ids = array_unique(array_merge(array_keys($paid_back), array_keys($earned), array_keys($penalty)));

        // 4) Restore each invoice
        foreach ($inward_ids as $inward_id) {
            $stmt = $this->con->prepare("
                SELECT grand_total, paid_amt, cd_percent, cd_applied_percent, cd_penalty_amt, cd_earned_amt, inward_no
                FROM stock_inward WHERE inward_id = ? FOR UPDATE
            ");
            $stmt->bind_param("i", $inward_id);
            $stmt->execute();
            $b = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$b) { continue; }

            $rev_earned  = round($earned[$inward_id]  ?? 0, 2);
            $rev_penalty = round($penalty[$inward_id] ?? 0, 2);

            $new_paid    = max(0, round((float)$b['paid_amt'] - ($paid_back[$inward_id] ?? 0), 2));
            $new_penalty = max(0, round((float)$b['cd_penalty_amt'] - $rev_penalty, 2));
            $new_earned  = max(0, round((float)$b['cd_earned_amt'] - $rev_earned, 2));

            // settleInwardBills may have force-closed a gap of up to 1 rupee
            if ($new_paid <= 1.00) { $new_paid = 0.00; }

            $applied = (int)$b['cd_applied_percent'];
            if ($new_penalty <= 0 && $new_earned <= 0) {
                $applied = (int)$b['cd_percent'];
            }

            $liability = round((float)$b['grand_total'] + $new_penalty, 2);
            $cleared   = round($new_paid + $new_earned, 2);
            if ($cleared <= 0) {
                $status = 'unpaid';
            } elseif ($liability - $cleared <= 1.00) {
                $status = 'paid';
            } else {
                $status = 'partial';
            }

            $stmt = $this->con->prepare("
                UPDATE stock_inward
                SET paid_amt = ?, pay_status = ?, cd_penalty_amt = ?, cd_earned_amt = ?, cd_applied_percent = ?
                WHERE inward_id = ?
            ");
            $stmt->bind_param("dsddii", $new_paid, $status, $new_penalty, $new_earned, $applied, $inward_id);
            $stmt->execute();
            $stmt->close();

            // Earned CD had decreased debt -> put it back
            if ($rev_earned > 0) {
                $n = "CD earned reversed for {$b['inward_no']} [REV:PID:{$payment_id}]";
                $s = $this->con->prepare("
                    INSERT INTO payment_ledgers (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
                    VALUES (?, ?, 'debt', 'bill_added', ?, ?, 'increase', ?)
                ");
                $s->bind_param("iiids", $stockist_id, $mr_id, $inward_id, $rev_earned, $n);
                $s->execute();
                $s->close();
            }
            // CD penalty had increased debt -> take it off
            if ($rev_penalty > 0) {
                $n = "CD penalty reversed for {$b['inward_no']} [REV:PID:{$payment_id}]";
                $s = $this->con->prepare("
                    INSERT INTO payment_ledgers (stockist_id, user_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes)
                    VALUES (?, ?, 'debt', 'payment_made', ?, ?, 'decrease', ?)
                ");
                $s->bind_param("iiids", $stockist_id, $mr_id, $inward_id, $rev_penalty, $n);
                $s->execute();
                $s->close();
            }
        }

        // 5) Remove allocation rows (also frees any opening-balance allocation)
        $stmt = $this->con->prepare("DELETE FROM payment_allocations WHERE ledger_id = ?");
        $stmt->bind_param("i", $settle_ledger_id);
        $stmt->execute();
        $stmt->close();
    }

     public function getCustomer($hq_id, $type = '')
    {
        $status = 1;

        if (!empty($type)) {
            $stmt = $this->con->prepare("
                SELECT
                    c_id,
                    customer_name
                FROM customers
                WHERE hq_id = ?
                AND customer_type = ?
                AND status = ?
                ORDER BY customer_name
            ");
            $stmt->bind_param("isi", $hq_id, $type, $status);
        } else {
            $stmt = $this->con->prepare("
                SELECT
                    c_id,
                    customer_name
                FROM customers
                WHERE hq_id = ?
                AND status = ?
                ORDER BY customer_name
            ");
            $stmt->bind_param("ii", $hq_id, $status);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $customers = [];

        while ($row = $result->fetch_assoc()) {
            $customers[] = $row;
        }

        $stmt->close();
        return $customers;
    }

    // Current balance of the DRC Distribution wallet for an MR
    public function getDrcDistriBalance($mr_id)
    {
        $mr_id = (int)$mr_id;
        $stmt = $this->con->prepare("
            SELECT COALESCE(SUM(CASE WHEN balance_action = 'increase' THEN amount ELSE -amount END), 0) AS balance
            FROM payment_ledgers
            WHERE user_id = ? AND ledger_type = 'drc_distri_wallet'
        ");
        $stmt->bind_param("i", $mr_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return round((float)$row['balance'], 2);
    }

    // Distribute amount from DRC Distribution wallet to a customer
    public function createDrcDistribution($mr_id, $customer_id, $amount)
    {
        try {
            $mr_id       = (int)$mr_id;
            $customer_id = (int)$customer_id;
            $amount      = round((float)$amount, 2);

            if ($customer_id <= 0) throw new Exception("Please select a customer.");
            if ($amount <= 0)      throw new Exception("Enter a valid amount.");

            $this->con->begin_transaction();

            // Lock this MR's wallet rows so two submits can't overspend
            $stmt = $this->con->prepare("
                SELECT COALESCE(SUM(CASE WHEN balance_action = 'increase' THEN amount ELSE -amount END), 0) AS balance
                FROM payment_ledgers
                WHERE user_id = ? AND ledger_type = 'drc_distri_wallet'
                FOR UPDATE
            ");
            $stmt->bind_param("i", $mr_id);
            $stmt->execute();
            $balance = round((float)$stmt->get_result()->fetch_assoc()['balance'], 2);
            $stmt->close();

            if ($amount > $balance) {
                throw new Exception("Insufficient DRC Distribution wallet balance. Available: ₹" . number_format($balance, 2));
            }

            $stockist_id = 0;
            $ledger_type = 'drc_distri_wallet';
            $action      = 'decrease';
            $notes       = "DRC Distribution to Customer #$customer_id";

            $stmt_l = $this->con->prepare("
                INSERT INTO payment_ledgers
                (user_id, stockist_id, ledger_type, transaction_type, reference_id, amount, balance_action, notes, created_at)
                VALUES (?, ?, ?, 'drc_distribution', ?, ?, ?, ?, NOW())
            ");
            $stmt_l->bind_param("iisidss", $mr_id, $stockist_id, $ledger_type, $customer_id, $amount, $action, $notes);

            if (!$stmt_l->execute()) {
                throw new Exception("Failed to save distribution: " . $stmt_l->error);
            }
            $stmt_l->close();

            $this->con->commit();
            return ['success' => true, 'msg' => 'DRC Distribution saved.', 'balance' => $balance - $amount];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

        public function getDrcDistributionList($mr_id, $from = '', $to = '')
    {
        $mr_id = (int)$mr_id;

        $sql = "
            SELECT pl.created_at, pl.amount, pl.reference_id, c.customer_name
            FROM payment_ledgers pl
            LEFT JOIN customers c ON c.c_id = pl.reference_id
            WHERE pl.user_id = ?
            AND pl.ledger_type = 'drc_distri_wallet'
            AND pl.transaction_type = 'drc_distribution'
        ";
        $types  = "i";
        $params = [$mr_id];

        if (!empty($from)) {
            $sql .= " AND DATE(pl.created_at) >= ?";
            $types .= "s";
            $params[] = $from;
        }
        if (!empty($to)) {
            $sql .= " AND DATE(pl.created_at) <= ?";
            $types .= "s";
            $params[] = $to;
        }

        $sql .= " ORDER BY pl.created_at DESC";

        $stmt = $this->con->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
}
?>