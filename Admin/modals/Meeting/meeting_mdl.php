<?php
class MeetingModel
{
    private $con;

    public function __construct($con)
    {
        $this->con = $con;
    }

    public function getStates()
    {
        return mysqli_query($this->con, "SELECT state_id, state_name FROM state ORDER BY state_name ASC");
    }

       public function getTargetDetails($mr_id)
    {
        $mr_id = (int)$mr_id;

        // Strict MR isolation: fetch active FY directly by mr_id
        $query = "
            SELECT
                fy.fy_id,
                fy.target_amount,
                fy.start_date,
                fy.end_date
            FROM financial_year fy
            WHERE fy.mr_id = '$mr_id'
            AND fy.status = '1'
            ORDER BY fy.fy_id DESC
            LIMIT 1
        ";

        $result = mysqli_query($this->con, $query);

        if (!$result) {
            die(mysqli_error($this->con));
        }

        return mysqli_fetch_assoc($result);
    }
// Primary Sale
    public function getPrimarySale($mr_id, $start_date = '', $end_date = '', $hq_id = 0)
    {
        $mr_id = (int)$mr_id;

        $date_condition = "";
        if (!empty($start_date) && !empty($end_date)) {
            $start = mysqli_real_escape_string($this->con, date('Y-m-d', strtotime($start_date)));
            $end   = mysqli_real_escape_string($this->con, date('Y-m-d', strtotime($end_date)));
            $date_condition = " AND DATE(si.inward_date) BETWEEN '$start' AND '$end'";
        }

        // Query from mr_users first so primary_op is always fetched even if 0 bills exist
        // Exclude any stock_inward bill containing pid = 59 (Sunvin)
        $query = "
            SELECT 
                COALESCE(mr.primary_op, 0) AS opening_sale,
                COALESCE(SUM(si.business_value), 0) AS inward_sale,
                (COALESCE(mr.primary_op, 0) + COALESCE(SUM(si.business_value), 0)) AS total_primary_sale
            FROM mr_users mr
            LEFT JOIN stock_inward si 
                ON mr.m_id = si.mr_id 
                $date_condition
                AND NOT EXISTS (
                    SELECT 1 
                    FROM stock_inward_details sid 
                    WHERE sid.inward_id = si.inward_id 
                    AND sid.p_id = 59
                )
            WHERE mr.m_id = '$mr_id'
            GROUP BY mr.m_id, mr.primary_op
        ";

        $result = mysqli_query($this->con, $query);

        if (!$result) {
            die(mysqli_error($this->con));
        }

        $row = mysqli_fetch_assoc($result);

        return $row ? round((float)$row['total_primary_sale'], 2) : 0.00;
    }

    // Save New Meeting Settlement
    public function saveMeeting($data, $bills, $adjustments)
    {
        $this->con->begin_transaction();

        try {
            $state_id        = (int)($data['state_id'] ?? 0);
            $hq_id           = (int)($data['hq_id'] ?? 0);
            $mr_id           = !empty($data['mr_id']) ? (int)$data['mr_id'] : null;
            $stockist_id     = (int)($data['stockist_id'] ?? 0);
            $meeting_date    = $data['meeting_date'] ?? date('Y-m-d');
            $bills_net_total = (float)($data['bills_net_total'] ?? 0);
            $final_amount    = (float)($data['final_amount'] ?? 0);
            $notes           = trim($data['notes'] ?? '');
            $status          = ($data['status'] === 'Completed') ? 'Completed' : 'Draft';
            $admin_id        = (int)($_SESSION['admin_id'] ?? 0);

            // Calculate net adjustments total
            $adj_total = 0.00;
            foreach ($adjustments as $adj) {
                $amt = (float)($adj['amount'] ?? 0);
                if ($amt > 0) {
                    $adj_total += (($adj['type'] ?? '-') === '+') ? $amt : -$amt;
                }
            }

            // 1. Insert into `meetings`
            $stmt = $this->con->prepare("
                INSERT INTO meetings (
                    state_id, hq_id, mr_id, stockist_id, meeting_date,
                    bills_net_total, adjustments_total, final_amount,
                    notes, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iiiisdddssi",
                $state_id, $hq_id, $mr_id, $stockist_id, $meeting_date,
                $bills_net_total, $adj_total, $final_amount,
                $notes, $status, $admin_id
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to insert meeting: " . $stmt->error);
            }

            $meeting_id = $this->con->insert_id;
            $stmt->close();

            // Generate formatted Meeting No (e.g., MTG-0001)
            $meeting_no = 'MTG-' . str_pad($meeting_id, 4, '0', STR_PAD_LEFT);
            $updNo = $this->con->prepare("UPDATE meetings SET meeting_no = ? WHERE meeting_id = ?");
            $updNo->bind_param("si", $meeting_no, $meeting_id);
            $updNo->execute();
            $updNo->close();

            // 2. Insert selected bills & adjustments
            $this->insertMeetingChildren($meeting_id, $bills, $adjustments);

            $this->con->commit();
            return ['success' => true, 'meeting_id' => $meeting_id, 'meeting_no' => $meeting_no];

        } catch (Exception $e) {
            $this->con->rollback();
            error_log("Save Meeting Error: " . $e->getMessage());
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    // Update Existing Meeting Settlement
    public function updateMeeting($meeting_id, $data, $bills, $adjustments)
    {
        $this->con->begin_transaction();

        try {
            $meeting_id      = (int)$meeting_id;
            $meeting_date    = $data['meeting_date'] ?? date('Y-m-d');
            $bills_net_total = (float)($data['bills_net_total'] ?? 0);
            $final_amount    = (float)($data['final_amount'] ?? 0);
            $notes           = trim($data['notes'] ?? '');
            $status          = ($data['status'] === 'Completed') ? 'Completed' : 'Draft';

            $adj_total = 0.00;
            foreach ($adjustments as $adj) {
                $amt = (float)($adj['amount'] ?? 0);
                if ($amt > 0) {
                    $adj_total += (($adj['type'] ?? '-') === '+') ? $amt : -$amt;
                }
            }

            $stmt = $this->con->prepare("
                UPDATE meetings SET
                    meeting_date = ?,
                    bills_net_total = ?,
                    adjustments_total = ?,
                    final_amount = ?,
                    notes = ?,
                    status = ?
                WHERE meeting_id = ?
            ");
            $stmt->bind_param(
                "sdddssi",
                $meeting_date, $bills_net_total, $adj_total, $final_amount,
                $notes, $status, $meeting_id
            );

            if (!$stmt->execute()) {
                throw new Exception("Failed to update meeting: " . $stmt->error);
            }
            $stmt->close();

            // Replace old child rows cleanly
            $delBills = $this->con->prepare("DELETE FROM meeting_bills WHERE meeting_id = ?");
            $delBills->bind_param("i", $meeting_id);
            $delBills->execute();
            $delBills->close();

            $delAdj = $this->con->prepare("DELETE FROM meeting_adjustments WHERE meeting_id = ?");
            $delAdj->bind_param("i", $meeting_id);
            $delAdj->execute();
            $delAdj->close();

            // Re-insert updated bills & adjustments
            $this->insertMeetingChildren($meeting_id, $bills, $adjustments);

            $this->con->commit();
            return ['success' => true];

        } catch (Exception $e) {
            $this->con->rollback();
            error_log("Update Meeting Error: " . $e->getMessage());
            return ['success' => false, 'msg' => $e->getMessage()];
        }
    }

    // Shared Helper for Child Inserts
    private function insertMeetingChildren($meeting_id, $bills, $adjustments)
    {
        if (!empty($bills)) {
                $billStmt = $this->con->prepare("
                    INSERT INTO meeting_bills (
                        meeting_id, inward_id, inward_no, net_amount, paid_amt,
                        pending_amount, cd_deducted, penalty_amount, net_payable
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                foreach ($bills as $b) {
                    $inward_id      = (int)($b['inward_id'] ?? 0);
                    $inward_no      = $b['inward_no'] ?? '';
                    $net_amount     = (float)($b['net_amount'] ?? 0);
                    $paid_amt       = (float)($b['paid_amt'] ?? 0);
                    $pending_amount = (float)($b['pending_amount'] ?? 0);
                    $cd_deducted    = (float)($b['cd_deducted'] ?? 0);
                    $penalty_amount = (float)($b['penalty_amount'] ?? 0);
                    $net_payable    = (float)($b['net_payable'] ?? 0);

                    $billStmt->bind_param(
                        "iisddddd" . "d",
                        $meeting_id, $inward_id, $inward_no, $net_amount, $paid_amt,
                        $pending_amount, $cd_deducted, $penalty_amount, $net_payable
                    );
                    if (!$billStmt->execute()) {
                        throw new Exception("Error saving meeting bill: " . $billStmt->error);
                    }
                }
                $billStmt->close();
            }

        if (!empty($adjustments)) {
            $adjStmt = $this->con->prepare("
                INSERT INTO meeting_adjustments (meeting_id, description, adj_type, adj_category, amount)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($adjustments as $adj) {
                $amt = (float)($adj['amount'] ?? 0);
                if ($amt <= 0) continue;

                $desc         = trim($adj['description'] ?? '');
                $adj_type     = (($adj['type'] ?? '-') === '+') ? '+' : '-';
                $adj_category = !empty($adj['category']) ? trim($adj['category']) : null;

                $adjStmt->bind_param("isssd", $meeting_id, $desc, $adj_type, $adj_category, $amt);
                if (!$adjStmt->execute()) {
                    throw new Exception("Error saving meeting adjustment: " . $adjStmt->error);
                }
            }
            $adjStmt->close();
        }
    }

    // Fetch All Meetings for List Page
    // Fetch Filtered Meetings List with ASM & MR details
public function getAllMeetings($filters = [])
{
    $sql = "SELECT m.*, 
                   s.stockist_name, 
                   h.hq_name, 
                   a.admin_name AS asm_name,
                   mr.mr_name,
                   (SELECT COUNT(*) FROM meeting_bills mb WHERE mb.meeting_id = m.meeting_id) AS bill_count
            FROM meetings m
            LEFT JOIN stockists s ON s.stockist_id = m.stockist_id
            LEFT JOIN headquarter h ON h.headquarter_id = m.hq_id
            LEFT JOIN admins a ON a.admin_id = h.asm_id
            LEFT JOIN mr_users mr ON mr.m_id = m.mr_id";

    // Restrict non-Super Admins to their assigned states
    if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'Super Admin') {
        $sql .= " INNER JOIN admin_state ast ON m.state_id = ast.state_id";
    }

    $sql .= " WHERE 1=1";
    $params = [];
    $types  = "";

    if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] !== 'Super Admin') {
        $sql .= " AND ast.admin_id = ?";
        $params[] = (int)$_SESSION['admin_id'];
        $types .= "i";
    }

    if (!empty($filters['state_id'])) {
        $sql .= " AND m.state_id = ?";
        $params[] = (int)$filters['state_id'];
        $types .= "i";
    }

    if (!empty($filters['hq_id'])) {
        $sql .= " AND m.hq_id = ?";
        $params[] = (int)$filters['hq_id'];
        $types .= "i";
    }

    if (!empty($filters['status'])) {
        $sql .= " AND m.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }

    if (!empty($filters['meeting_date'])) {
        $sql .= " AND DATE(m.meeting_date) = ?";
        $params[] = $filters['meeting_date'];
        $types .= "s";
    }

    // Sequence by ASM Name -> MR Name -> Latest Meeting
    $sql .= " ORDER BY 
                COALESCE(a.admin_name, 'ZZZ') ASC,
                COALESCE(mr.mr_name, 'ZZZ') ASC,
                m.meeting_id DESC";

    $stmt = $this->con->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();

    return $stmt->get_result();
}

    // Delete Draft Meeting
    public function deleteMeeting($meeting_id)
    {
        $meeting_id = (int)$meeting_id;
        $stmt = $this->con->prepare("DELETE FROM meetings WHERE meeting_id = ? AND status = 'Draft'");
        $stmt->bind_param("i", $meeting_id);
        return $stmt->execute();
    }

    // Fetch Single Meeting with Bills & Adjustments for Edit Mode
    public function getMeetingById($meeting_id)
    {
        $meeting_id = (int)$meeting_id;
        $res = mysqli_query($this->con, "
            SELECT m.*, s.stockist_name, h.hq_name AS hq_name, mr.mr_name
            FROM meetings m
            LEFT JOIN stockists s ON s.stockist_id = m.stockist_id
            LEFT JOIN headquarter h ON h.headquarter_id = m.hq_id
            LEFT JOIN mr_users mr ON mr.m_id = m.mr_id
            WHERE m.meeting_id = $meeting_id
            LIMIT 1
        ");

        if (!$res || mysqli_num_rows($res) === 0) return null;

        $meeting = mysqli_fetch_assoc($res);

        // Fetch saved bills joined with inward details
        $billsRes = mysqli_query($this->con, "
            SELECT mb.*, i.inward_date AS bill_date, i.business_value AS gross_amount,
                   COALESCE(i.paid_amt, 0) AS paid_amt, 1 AS is_selected
            FROM meeting_bills mb
            LEFT JOIN stock_inward i ON i.inward_id = mb.inward_id
            WHERE mb.meeting_id = $meeting_id
        ");
        $meeting['bills'] = [];
        while ($b = mysqli_fetch_assoc($billsRes)) {
            $meeting['bills'][] = $b;
        }

        // Fetch saved adjustments
        $adjRes = mysqli_query($this->con, "SELECT * FROM meeting_adjustments WHERE meeting_id = $meeting_id");
        $meeting['adjustments'] = [];
        while ($a = mysqli_fetch_assoc($adjRes)) {
            $meeting['adjustments'][] = $a;
        }

        return $meeting;
    }

    public function getStockistPrimarySale($stockist_id, $start_date = '', $end_date = '')
{
    $stockist_id = (int)$stockist_id;

    $date_condition = "";
    if (!empty($start_date) && !empty($end_date)) {
        $start = mysqli_real_escape_string($this->con, date('Y-m-d', strtotime($start_date)));
        $end   = mysqli_real_escape_string($this->con, date('Y-m-d', strtotime($end_date)));
        $date_condition = " AND DATE(si.inward_date) BETWEEN '$start' AND '$end'";
    }

    $query = "
        SELECT COALESCE(SUM(si.business_value), 0) AS total_primary_sale
        FROM stock_inward si
        WHERE si.stockist_id = '$stockist_id'
          $date_condition
          AND NOT EXISTS (
              SELECT 1
              FROM stock_inward_details sid
              WHERE sid.inward_id = si.inward_id
                AND sid.p_id = 59
          )
    ";

    $result = mysqli_query($this->con, $query);
    if (!$result) {
        die(mysqli_error($this->con));
    }

    $row = mysqli_fetch_assoc($result);
    return $row ? round((float)$row['total_primary_sale'], 2) : 0.00;
}
public function getMrByHq($hq_id)
        {
            $hq_id = intval($hq_id);
            return mysqli_query(
                $this->con, 
                "SELECT m_id, mr_name FROM mr_users WHERE hq_id = '$hq_id' AND status = '1' ORDER BY mr_name ASC"
            );
        }


        public function getMrTarget($mr_id, $date = '')
{
    $mr_id = (int)$mr_id;
    $res = mysqli_query(
        $this->con,
        "SELECT COALESCE(target_amount, 0) AS target_amount FROM mr_users WHERE m_id = '$mr_id' LIMIT 1"
    );
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return (float)$row['target_amount'];
    }
    return 0.00;
}

public function getStockistTargetInfo($stockist_id, $date = '')
{
    $stockist_id = (int)$stockist_id;
    $res = mysqli_query(
        $this->con,
        "SELECT stockist_id, stockist_name, COALESCE(target, 0) AS target_amount 
         FROM stockists 
         WHERE stockist_id = '$stockist_id' 
         LIMIT 1"
    );
    return ($res && mysqli_num_rows($res) > 0) ? mysqli_fetch_assoc($res) : null;
}


public function cancelMeeting($meetingId)
{
    $meetingId = (int)$meetingId;

    mysqli_begin_transaction($this->con);

    try {
        // 1. Lock the row and check current status
        $stmt = mysqli_prepare($this->con,
            "SELECT status FROM meetings WHERE meeting_id = ? FOR UPDATE");
        mysqli_stmt_bind_param($stmt, 'i', $meetingId);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$row) {
            mysqli_rollback($this->con);
            return ['success' => false, 'msg' => 'Meeting not found.'];
        }

        if ($row['status'] === 'Cancelled') {
            mysqli_rollback($this->con);
            return ['success' => false, 'msg' => 'Meeting is already cancelled.'];
        }

        // 2. Mark as cancelled
        $stmt = mysqli_prepare($this->con,
            "UPDATE meetings SET status = 'Cancelled' WHERE meeting_id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $meetingId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // 3. If it was Completed, reverse its effects here (bills / ledger / payments)
        // if ($row['status'] === 'Completed') { ... }

        mysqli_commit($this->con);
        return ['success' => true, 'msg' => 'Meeting cancelled successfully.'];

    } catch (Throwable $e) {
        mysqli_rollback($this->con);
        error_log('cancelMeeting error: ' . $e->getMessage());
        return ['success' => false, 'msg' => 'Failed to cancel meeting.'];
    }
}
}