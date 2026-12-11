<?php

class orderentry_mdl
{
    private $con;

    public function __construct()
    {
        global $con;
        $this->con = $con;
    }

    public function getStockists($mr_id)
    {
        $status = 1;
        $stmt = $this->con->prepare("
            SELECT 
                s.stockist_id,
                s.stockist_name,
                h.hq_name,
                s.gst_type
            FROM stockists s
            INNER JOIN mr_users m ON m.hq_id = s.hq_id
            LEFT JOIN headquarter h ON h.headquarter_id = s.hq_id
            WHERE m.m_id = ? AND s.status = ?
            ORDER BY s.stockist_name ASC
        ");

        $stmt->bind_param("ii", $mr_id, $status);
        $stmt->execute();

        $result = $stmt->get_result();

        $stockists = [];

        while ($row = $result->fetch_assoc()) {
            $stockists[] = $row;
        }

        $stmt->close();

        return $stockists;
    }

    public function getSuperStockistIdByMr($mr_id)
    {
        $mr_id = (int)$mr_id;
        $stmt = $this->con->prepare("
            SELECT h.super_stockist_id 
            FROM mr_users u
            INNER JOIN headquarter h ON u.hq_id = h.headquarter_id
            WHERE u.m_id = ?
            LIMIT 1
        ");
        $stmt->bind_param("i", $mr_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $stmt->close();
            return (int)($row['super_stockist_id'] ?? 0);
        }
        $stmt->close();
        return 0;
    }

    public function searchMedicine($super_stockist_id, $q = '')
    {
        if (!$super_stockist_id) {
            return [];
        }

        $stmt = $this->con->prepare("
            SELECT 
                p.p_id,
                p.product_name,
                MAX(pb.sale_rate) AS pts,
                MAX(pb.sale_tax) AS sale_tax,
                SUM(COALESCE(sl.qty_in, 0) - COALESCE(sl.qty_out, 0)) AS total_stock
            FROM stock_ledger sl
            INNER JOIN products p ON p.p_id = sl.p_id
            INNER JOIN product_batches pb ON pb.batch_id = sl.batch_id
            WHERE sl.stockist_id = ? 
            AND sl.stockist_type = 'Super-Stockist'
            AND p.product_name LIKE ?
            GROUP BY p.p_id, p.product_name
            HAVING total_stock > 0
            ORDER BY p.product_name ASC
            LIMIT 50
        ");

        if (!$stmt) {
            return [];
        }

        $like = "%{$q}%";
        $stmt->bind_param("is", $super_stockist_id, $like);
        $stmt->execute();

        $result = $stmt->get_result();
        $products = [];

        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id'       => (int)$row['p_id'],
                'name'     => $row['product_name'],
                'pts'      => (float)$row['pts'],
                'tax'      => (float)($row['sale_tax'] ?? 0),
                'discount' => 16.66,
                'stock'    => (int)$row['total_stock']
            ];
        }

        $stmt->close();
        return $products;
    }

   public function getOrderById($order_id, $mr_id)
    {
        $order_id = (int)$order_id;
        $mr_id    = (int)$mr_id;

        $stmt = $this->con->prepare("SELECT o.*, s.stockist_name,si.inward_no,si.inward_date FROM orders o 
                                        LEFT JOIN `stock_inward` si ON si.order_id = o.order_id
                                        LEFT JOIN stockists s ON o.stockist_id = s.stockist_id
                                         WHERE o.order_id = ? AND o.mr_id = ?");
        $stmt->bind_param("ii", $order_id, $mr_id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) return null;

        // UPDATED: Added approved_qty to the select statement
        $stmt = $this->con->prepare("
            SELECT 
                od.product_id,
                p.product_name AS name,
                SUM(od.qty) AS qty,
                SUM(od.approved_qty) AS approved_qty,
                MAX(od.rate) AS pts,
                MAX(od.gst) AS tax,
                MAX(od.discount) AS discount,
                SUM(od.amt) AS amt,
                SUM(od.net_total) AS net_total
            FROM order_details od
            INNER JOIN products p ON p.p_id = od.product_id
            WHERE od.order_id = ?
            GROUP BY od.product_id
        ");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = [
                'id'           => (int)$row['product_id'],
                'product_id'   => (int)$row['product_id'],
                'name'         => $row['name'],
                'qty'          => (int)$row['qty'],
                'approved_qty' => $row['approved_qty'] !== null ? (int)$row['approved_qty'] : null, // Null means not reviewed yet
                'pts'          => (float)$row['pts'],
                'tax'          => (float)$row['tax'],
                'discount'     => (float)$row['discount'],
                'amt'          => (float)$row['amt'],
                'net_total'    => (float)$row['net_total']
            ];
        }
        $stmt->close();

        $order['items'] = $items;
        return $order;
    }
    public function saveOrderRecord($data)
    {
        $mr_id       = $data['mr_id'];
        $stockist_id = $data['stockist_id'];
        $total_amt   = $data['total_amt'];
        $items       = $data['items'];

        // Combine incoming date with current time, or fallback to current datetime
        if (!empty($data['order_date'])) {
            // If frontend only passes 'YYYY-MM-DD', append current time:
            $order_date = strlen($data['order_date']) === 10 
                ? $data['order_date'] . ' ' . date('H:i:s') 
                : $data['order_date'];
        } else {
            $order_date = date('Y-m-d H:i:s');
        }

        if (!$stockist_id || empty($items)) {
            return ['success' => false, 'msg' => 'Missing required fields or empty cart.'];
        }

        try {
            $this->con->begin_transaction();

            // Pass date part for financial year sequence check
            $dateOnly = substr($order_date, 0, 10);
            $orderData = $this->generateOrderNo($stockist_id, $dateOnly);
            $order_no = $orderData['order_no'];

            // Insert into orders with full date + time
            $stmt = $this->con->prepare("
                INSERT INTO orders (stockist_id, mr_id, total_amt, order_date, order_no)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->bind_param("iidss", $stockist_id, $mr_id, $total_amt, $order_date, $order_no);
            $stmt->execute();
            $order_id = $this->con->insert_id;
            $stmt->close();

            if (!$order_id) {
                throw new Exception("Failed to create order header.");
            }

            $this->allocateAndInsertOrderItems($order_id, $mr_id, $items);

            $this->con->commit();

            return [
                'success'  => true,
                'msg'      => 'Order Saved Successfully.',
                'entry_id' => $order_id,
                'order_no' => $order_no 
            ];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    // Update method remains unchanged, ensuring it doesn't overwrite order_no
    public function updateOrderRecord($data)
    {
        $order_id    = (int)$data['order_id'];
        $mr_id       = (int)$data['mr_id'];
        $order_date  = $data['order_date'];
        $stockist_id = (int)$data['stockist_id'];
        $total_amt   = (float)$data['total_amt'];
        $items       = $data['items'];

        if (!$order_id || !$stockist_id || empty($items)) {
            return ['success' => false, 'msg' => 'Missing required fields or empty cart.'];
        }

        try {
            $this->con->begin_transaction();

            $stmt = $this->con->prepare("
                UPDATE orders 
                SET stockist_id = ?, total_amt = ?, order_date = ? 
                WHERE order_id = ? AND mr_id = ?
            ");
            $stmt->bind_param("idsii", $stockist_id, $total_amt, $order_date, $order_id, $mr_id);
            $stmt->execute();
            $stmt->close();

            $delStmt = $this->con->prepare("DELETE FROM order_details WHERE order_id = ?");
            $delStmt->bind_param("i", $order_id);
            $delStmt->execute();
            $delStmt->close();

            $this->allocateAndInsertOrderItems($order_id, $mr_id, $items);

            $this->con->commit();

            return [
                'success'  => true,
                'msg'      => 'Order Updated Successfully.',
                'entry_id' => $order_id
            ];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * Determines the Indian Financial Year (April 1st to March 31st)
     */
    private function getFinancialYear($dateString) 
    {
        $timestamp = strtotime($dateString);
        $month = (int)date('m', $timestamp);
        $year = (int)date('Y', $timestamp);
        
        if ($month >= 4) {
            return $year . '-' . substr($year + 1, 2); // e.g., 2026-27
        } else {
            return ($year - 1) . '-' . substr($year, 2); // e.g., 2025-26
        }
    }

    /**
     * Generates a "normal" dynamic order number without relying on a stored sequence table
     */
    private function generateOrderNo($stockist_id, $order_date) 
    {
        // 1. Fetch only the necessary prefix and FY settings (Locks row to prevent concurrent duplicates)
        $stmt = $this->con->prepare("
            SELECT 
                ss.super_stockist_id, 
                ss.order_prefix, 
                ss.fy_start_month 
            FROM stockists st
            INNER JOIN headquarter hq ON st.hq_id = hq.headquarter_id
            INNER JOIN super_stockist ss ON hq.super_stockist_id = ss.super_stockist_id
            WHERE st.stockist_id = ? 
            FOR UPDATE
        ");
        
        $stmt->bind_param("i", $stockist_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Super Stockist configuration not found for this Stockist.");
        }
        
        $stockist = $result->fetch_assoc();
        $stmt->close();

        $super_stockist_id = (int)$stockist['super_stockist_id'];
        $startMonth = (int)$stockist['fy_start_month'];

        // 2. Calculate current Financial Year boundaries based on the order's date
        $timestamp = strtotime($order_date);
        $orderMonth = (int)date('m', $timestamp);
        $orderYear = (int)date('Y', $timestamp);
        
        if ($orderMonth >= $startMonth) {
            $fy_start_year = $orderYear;
            $active_fy = $orderYear . '-' . substr($orderYear + 1, 2);
        } else {
            $fy_start_year = $orderYear - 1;
            $active_fy = ($orderYear - 1) . '-' . substr($orderYear, 2);
        }

        // Generate the exact starting date of this Financial Year (e.g., 2026-04-01)
        $fy_start_date = $fy_start_year . '-' . str_pad($startMonth, 2, '0', STR_PAD_LEFT) . '-01';

        // 3. Dynamically find the highest sequence used in THIS financial year
        $seqQuery = $this->con->prepare("
            SELECT o.order_no 
            FROM orders o 
            INNER JOIN stockists st ON o.stockist_id = st.stockist_id 
            INNER JOIN headquarter hq ON st.hq_id = hq.headquarter_id 
            WHERE hq.super_stockist_id = ? AND o.order_date >= ?
            ORDER BY o.order_id DESC 
            LIMIT 1
        ");
        $seqQuery->bind_param("is", $super_stockist_id, $fy_start_date);
        $seqQuery->execute();
        $seqRes = $seqQuery->get_result();
        
        $next_sequence = 1; // Default to 1 if it's the first order of the Financial Year
        
        if ($row = $seqRes->fetch_assoc()) {
            $last_order_no = $row['order_no'];
            // Extract the sequence number from the end of the string (e.g., ORD-26-27-5 -> gets 5)
            $parts = explode('-', $last_order_no);
            $last_seq = (int)end($parts);
            
            if ($last_seq > 0) {
                $next_sequence = $last_seq + 1;
            }
        }
        $seqQuery->close();

        // 4. Return the formatted normal order number (e.g., ORD-26-27-1)
        $prefix =  'ORD-';
        $order_no = $prefix . $next_sequence;

        return [
            'order_no' => $order_no,
            'sequence' => $next_sequence,
            'fy'       => $active_fy
        ];
    }

    /**
     * NEW PUBLIC METHOD: Call this for Previewing OR Saving.
     * Use $is_save = false for preview endpoints (does not lock database rows).
     * Use $is_save = true when actually inserting orders (locks rows FOR UPDATE).
     */
    public function calculateBatchAllocation($super_stockist_id, $product_id, $ordered_qty, $is_save = false)
    {
        $sql = "
            SELECT 
                pb.batch_id,
                pb.sale_rate AS rate,
                pb.sale_tax AS gst,
                pb.disc,
                (SUM(COALESCE(sl.qty_in, 0)) - SUM(COALESCE(sl.qty_out, 0))) AS current_qty
            FROM product_batches pb
            INNER JOIN stock_ledger sl ON sl.batch_id = pb.batch_id
            WHERE sl.stockist_id = ? 
            AND sl.stockist_type = 'Super-Stockist'
            AND pb.product_id = ?
            GROUP BY pb.batch_id
            HAVING current_qty > 0
            ORDER BY pb.expiry_date ASC, pb.batch_id ASC
        ";

        // Only lock rows if this is a live save transaction
        if ($is_save) {
            $sql .= " FOR UPDATE";
        }

        $batchStmt = $this->con->prepare($sql);
        $batchStmt->bind_param("ii", $super_stockist_id, $product_id);
        $batchStmt->execute();
        $batches = $batchStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $batchStmt->close();

        $total_available = array_sum(array_column($batches, 'current_qty'));
        if ($total_available < $ordered_qty) {
            throw new Exception("Insufficient stock for product ID {$product_id}: requested {$ordered_qty}, only {$total_available} available.");
        }

        $remaining_qty = $ordered_qty;
        $allocated_batches = [];

        foreach ($batches as $row) {
            if ($remaining_qty <= 0) break;

            $batch_id  = (int)$row['batch_id'];
            $available = (int)$row['current_qty'];

            $alloc_qty = min($remaining_qty, $available);
            if ($alloc_qty <= 0) continue;

            $rate      = (float)$row['rate'];
            $gst       = (float)($row['gst'] ?? 0);
            $discount  = (float)($row['disc'] ?? 0); // Fixed discount percentage

            $net_pts   = $rate * (1 - ($discount / 100));
            $amt       = $alloc_qty * $net_pts;
            $tax_amt   = $amt * ($gst / 100);
            $net_total = $amt + $tax_amt;

            $allocated_batches[] = [
                'batch_id'  => $batch_id,
                'alloc_qty' => $alloc_qty,
                'rate'      => $rate,
                'discount'  => $discount,
                'gst'       => $gst,
                'amt'       => $amt,
                'net_total' => $net_total
            ];

            $remaining_qty -= $alloc_qty;
        }

        if ($remaining_qty > 0) {
            throw new Exception("Batch allocation mismatch for product ID {$product_id}: {$remaining_qty} units left unallocated.");
        }

        return [
            'success'           => true,
            'product_id'        => $product_id,
            'requested_qty'     => $ordered_qty,
            'allocated_batches' => $allocated_batches
        ];
    }

    /**
     * UPDATED: Now delegates math to calculateBatchAllocation()
     */
    private function allocateAndInsertOrderItems($order_id, $mr_id, $items)
    {
        $super_stockist_id = $this->getSuperStockistIdByMr($mr_id);

        foreach ($items as $item) {
            $product_id  = (int)($item['product_id'] ?? $item['id'] ?? 0);
            $ordered_qty = (int)($item['qty'] ?? 0);

            if ($product_id <= 0 || $ordered_qty <= 0) continue;

            // $is_save is true, meaning "FOR UPDATE" row locking will apply
            $allocation = $this->calculateBatchAllocation($super_stockist_id, $product_id, $ordered_qty, true);

            foreach ($allocation['allocated_batches'] as $alloc) {
                $detailStmt = $this->con->prepare("
                    INSERT INTO order_details
                    (order_id, product_id, batch_id, qty, approved_qty, rate, discount, gst, amt, net_total)
                    VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?)
                ");
                
                $detailStmt->bind_param(
                    "iiiiiddid",
                    $order_id,
                    $product_id,
                    $alloc['batch_id'],
                    $alloc['alloc_qty'],
                    $alloc['rate'],
                    $alloc['discount'],
                    $alloc['gst'],
                    $alloc['amt'],
                    $alloc['net_total']
                );

                if (!$detailStmt->execute()) {
                    throw new Exception("Failed to insert order details (batch {$alloc['batch_id']}): " . $detailStmt->error);
                }
                $detailStmt->close();
            }
        }
    }

        public function getOrdersByMr($mr_id, $stockist_id = 0, $from_date = '', $to_date = '')
    {
        $mr_id = (int)$mr_id;

        // Fetch active financial year dates as defaults if from_date or to_date is empty
        if (empty($from_date) || empty($to_date)) {
            $fy_sql = "
                SELECT start_date, end_date
                FROM financial_year
                WHERE mr_id = ?
                AND status = '1'
                ORDER BY fy_id DESC
                LIMIT 1
            ";
            $fy_stmt = $this->con->prepare($fy_sql);
            if ($fy_stmt) {
                $fy_stmt->bind_param("i", $mr_id);
                $fy_stmt->execute();
                $fy_res = $fy_stmt->get_result();
                if ($fy_row = $fy_res->fetch_assoc()) {
                    if (empty($from_date)) {
                        $from_date = $fy_row['start_date'];
                    }
                    if (empty($to_date)) {
                        $to_date = $fy_row['end_date'];
                    }
                }
                $fy_stmt->close();
            }
        }

        $sql = "
            SELECT 
                o.order_id,
                o.order_no,
                o.order_date,
                o.total_amt,
                o.status,
                s.stockist_name,

                COALESCE(od.total_qty, 0) AS total_qty,

                CASE 
                    WHEN o.status = 'approved' 
                        THEN COALESCE(si.grand_total, o.total_amt)
                    ELSE o.total_amt
                END AS display_total

            FROM orders o

            INNER JOIN stockists s 
                ON s.stockist_id = o.stockist_id

        
                   LEFT JOIN (
                SELECT 
                    order_id,
                    SUM(qty) AS total_qty
                FROM order_details
                GROUP BY order_id
            ) od 
                ON od.order_id = o.order_id

            LEFT JOIN (
                SELECT 
                    order_id,
                    MAX(grand_total) AS grand_total,
                    MAX(inward_no) AS inward_no
                FROM stock_inward
                GROUP BY order_id
            ) si 
                ON si.order_id = o.order_id

            WHERE o.mr_id = ?
        ";

        $types = "i";
        $params = [$mr_id];

        if (!empty($stockist_id)) {
            $sql .= " AND o.stockist_id = ? ";
            $types .= "i";
            $params[] = $stockist_id;
        }

        if (!empty($from_date)) {
            $sql .= " AND DATE(o.order_date) >= ? ";
            $types .= "s";
            $params[] = date('Y-m-d', strtotime($from_date));
        }

        if (!empty($to_date)) {
            $sql .= " AND DATE(o.order_date) <= ? ";
            $types .= "s";
            $params[] = date('Y-m-d', strtotime($to_date));
        }

        $sql .= "
            ORDER BY o.order_date DESC, o.order_id DESC
        ";

        $stmt = $this->con->prepare($sql);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $orders = [];

        while ($row = $result->fetch_assoc()) {
            $orders[] = [
            'order_id'      => (int)$row['order_id'],
            'order_no'      => str_pad($row['order_no'], 3, '0', STR_PAD_LEFT),
            'inward_no'     => (int)($row['inward_no'] ?? 0),
            'order_date'    => date('d-m', strtotime($row['order_date'])),
            'stockist_name' => $row['stockist_name'],
            'total_qty'     => (int)$row['total_qty'],
            'total_amt'     => (float)$row['total_amt'],
            'grand_total'   => (float)$row['display_total'],
            'status'        => $row['status'] ?? 'Pending',
        ];
        }

        $stmt->close();

        return $orders;
    }

 // ==========================================
    // DELETE ORDER LOGIC (MODEL)
    // ==========================================

    public function deleteOrder($order_id)
    {
        $order_id = (int)$order_id;
        
        if ($order_id <= 0) {
            return ['success' => false, 'message' => 'Invalid Order ID.'];
        }

        $this->con->begin_transaction();

        try {
            // 1. Delete the order items (child records)
            // Updated to 'order_details' to match your saveOrderRecord logic
            $stmt_items = $this->con->prepare("DELETE FROM order_details WHERE order_id = ?");
            $stmt_items->bind_param("i", $order_id);
            
            if (!$stmt_items->execute()) {
                throw new Exception("Failed to delete order details: " . $stmt_items->error);
            }
            $stmt_items->close();

            // Note: If you do end up creating stock_ledger entries during order creation 
            // in the future, you will need to add the DELETE FROM stock_ledger query here.

            // 2. Delete the order header
            $stmt_order = $this->con->prepare("DELETE FROM orders WHERE order_id = ?");
            $stmt_order->bind_param("i", $order_id);
            
            if (!$stmt_order->execute()) {
                throw new Exception("Failed to delete order header: " . $stmt_order->error);
            }
            
            // Verify that the order actually existed and was deleted
            if ($stmt_order->affected_rows === 0) {
                $stmt_order->close();
                throw new Exception("Order not found or already deleted.");
            }
            $stmt_order->close();

            $this->con->commit();

            return ['success' => true, 'message' => 'Order deleted successfully.'];

        } catch (Exception $e) {
            $this->con->rollback();
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function getMrCreditLimitDetails($mr_id, $exclude_order_id = 0, $current_bill_amount = 0)
{
    $mr_id               = (int)$mr_id;
    $exclude_order_id    = (int)$exclude_order_id;
    $current_bill_amount = round((float)$current_bill_amount, 2);

    // 1. Fetch MR details, Headquarter ID, and Credit Limit
    $stmt_mr = $this->con->prepare("
        SELECT m_id, mr_name, hq_id, credit_limit 
        FROM mr_users 
        WHERE m_id = ? 
        LIMIT 1
    ");
    $stmt_mr->bind_param("i", $mr_id);
    $stmt_mr->execute();
    $mr = $stmt_mr->get_result()->fetch_assoc();
    $stmt_mr->close();

    if (!$mr) {
        return [
            'success' => false,
            'msg'     => 'MR not found'
        ];
    }

    $credit_limit = (float)($mr['credit_limit'] ?? 0.00);
    $hq_id        = (int)($mr['hq_id'] ?? 0);

    // 2. Pending Inward Bills across MR's territory
    $sql_bills = "
        SELECT 
            COUNT(inward_id) AS pending_bill_count,
            COALESCE(SUM(
                (COALESCE(grand_total, 0) + COALESCE(cd_penalty_amt, 0)) - 
                (COALESCE(paid_amt, 0) + COALESCE(cd_earned_amt, 0))
            ), 0.00) AS total_pending_amount
        FROM stock_inward
        WHERE mr_id = ? 
          AND pay_status != 'paid'
    ";

    if ($exclude_order_id > 0) {
        $sql_bills .= " AND order_id != ?";
        $stmt_bills = $this->con->prepare($sql_bills);
        $stmt_bills->bind_param("ii", $mr_id, $exclude_order_id);
    } else {
        $stmt_bills = $this->con->prepare($sql_bills);
        $stmt_bills->bind_param("i", $mr_id);
    }

    $stmt_bills->execute();
    $bills_data = $stmt_bills->get_result()->fetch_assoc();
    $stmt_bills->close();

    $bills_pending = round((float)$bills_data['total_pending_amount'], 2);
    $pending_count = (int)$bills_data['pending_bill_count'];

    // 3. Pending Opening Balance DEBT in MR's HQ
    $pending_ob_debt = 0.00;
    if ($hq_id > 0) {
        $stmt_ob_debt = $this->con->prepare("
            SELECT 
                COALESCE(SUM(
                    GREATEST(0, s.opening_balance - COALESCE(ob_paid.allocated_ob, 0))
                ), 0.00) AS total_pending_ob_debt
            FROM stockists s
            LEFT JOIN (
                SELECT 
                    pl.stockist_id,
                    SUM(pa.amount_allocated) AS allocated_ob
                FROM payment_allocations pa
                INNER JOIN payment_ledgers pl ON pl.id = pa.ledger_id
                WHERE (pa.inward_id IS NULL OR pa.inward_id = 0)
                GROUP BY pl.stockist_id
            ) ob_paid ON ob_paid.stockist_id = s.stockist_id
            WHERE s.hq_id = ? 
              AND LOWER(s.opening_balance_type) = 'debt'
              AND s.opening_balance > 0
        ");
        $stmt_ob_debt->bind_param("i", $hq_id);
        $stmt_ob_debt->execute();
        $ob_debt_row = $stmt_ob_debt->get_result()->fetch_assoc();
        $stmt_ob_debt->close();

        $pending_ob_debt = round((float)($ob_debt_row['total_pending_ob_debt'] ?? 0.00), 2);
    }

    // 4. Unutilized Opening Balance CREDIT in MR's HQ
    $unutilized_ob_advance = 0.00;
    if ($hq_id > 0) {
        $stmt_ob_credit = $this->con->prepare("
            SELECT 
                COALESCE(SUM(
                    GREATEST(0, s.opening_balance - COALESCE(ob_used.used_ob_credit, 0))
                ), 0.00) AS total_unutilized_ob_credit
            FROM stockists s
            LEFT JOIN (
                SELECT 
                    pl.stockist_id,
                    SUM(pa.amount_allocated) AS used_ob_credit
                FROM payment_allocations pa
                INNER JOIN payment_ledgers pl ON pl.id = pa.ledger_id
                WHERE pl.transaction_type = 'opening_balance'
                  AND (pl.ledger_type = 'credit' OR pl.balance_action = 'decrease')
                GROUP BY pl.stockist_id
            ) ob_used ON ob_used.stockist_id = s.stockist_id
            WHERE s.hq_id = ? 
              AND LOWER(s.opening_balance_type) = 'credit'
              AND s.opening_balance > 0
        ");
        $stmt_ob_credit->bind_param("i", $hq_id);
        $stmt_ob_credit->execute();
        $ob_credit_row = $stmt_ob_credit->get_result()->fetch_assoc();
        $stmt_ob_credit->close();

        $unutilized_ob_advance = round((float)($ob_credit_row['total_unutilized_ob_credit'] ?? 0.00), 2);
    }

    // 5. Unallocated Advances from Approved Payments
    $stmt_adv = $this->con->prepare("
        SELECT 
            COALESCE(
                (SELECT SUM(amount_paid) 
                 FROM payment_details 
                 WHERE mr_id = ? AND approval_status = 'approved'), 
                0
            ) - 
            COALESCE(
                (SELECT SUM(pa.amount_allocated) 
                 FROM payment_allocations pa 
                 INNER JOIN payment_ledgers pl ON pa.ledger_id = pl.id 
                 WHERE (pl.user_id = ? OR pl.reference_id IN (
                     SELECT id FROM payment_details WHERE mr_id = ? AND approval_status = 'approved'
                 ))), 
                0
            ) AS unallocated_payment_advance
    ");
    $stmt_adv->bind_param("iii", $mr_id, $mr_id, $mr_id);
    $stmt_adv->execute();
    $adv_row = $stmt_adv->get_result()->fetch_assoc();
    $stmt_adv->close();

    $unallocated_payment_advance = max(0, round((float)($adv_row['unallocated_payment_advance'] ?? 0.00), 2));

    // 6. Final Calculations
    $gross_pending = round($bills_pending + $pending_ob_debt, 2);
    $total_advance = round($unallocated_payment_advance + $unutilized_ob_advance, 2);

    // Net existing debt liability
    $net_pending_debt = round(max(0, $gross_pending - $total_advance), 2);

    // Base available limit BEFORE adding this new order/bill
    // Can be negative if net_pending_debt already exceeded credit_limit
    $base_avail_limit = round($credit_limit - $net_pending_debt, 2);

    // Projected debt after adding the current draft order/bill
    $total_projected_debt = round($net_pending_debt + $current_bill_amount, 2);

    // Final limit remaining after considering the current bill
    $net_remaining_limit = round($base_avail_limit - $current_bill_amount, 2);

    $is_exceeded     = ($net_remaining_limit < 0 && $credit_limit > 0);
    $exceeded_amount = $is_exceeded ? abs($net_remaining_limit) : 0.00;

    return [
        'success'              => true,
        'mr_id'                => $mr_id,
        'mr_name'              => $mr['mr_name'],
        'credit_limit'         => $credit_limit,
        'total_pending_bills'  => $pending_count,
        'bills_pending'        => $bills_pending,
        'pending_ob_debt'      => $pending_ob_debt,
        'gross_pending'        => $gross_pending,
        'unallocated_advance'  => $total_advance,
        'pending_amount'       => $net_pending_debt,    // Net existing debt
        'base_avail_limit'     => $base_avail_limit,    // Limit - Pending Debt (Used by JS)
        'current_bill_amount'  => $current_bill_amount,
        'total_projected_debt' => $total_projected_debt,
        'net_remaining_limit'  => $net_remaining_limit,
        'available_to_bill'    => max(0, $net_remaining_limit),
        'is_exceeded'          => $is_exceeded,
        'exceeded_amount'      => $exceeded_amount
    ];
}
}