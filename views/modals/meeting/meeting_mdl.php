<?php
class MeetingModel1
{
    private $conn;

    public function __construct($con)
    {
        $this->conn = $con;
    }

    public function getMrStockists($mrId)
{
    $mrId = (int)$mrId;
    $stmt = mysqli_prepare($this->conn,
        "SELECT DISTINCT s.stockist_id, s.stockist_name
           FROM meetings m
           JOIN stockists s ON s.stockist_id = m.stockist_id
          WHERE m.mr_id = ?
          ORDER BY s.stockist_name");
    mysqli_stmt_bind_param($stmt, 'i', $mrId);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $rows = mysqli_fetch_all($res, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

public function getMrMeetings($mrId, $f = [])
{
    $sql = "SELECT m.meeting_id, m.meeting_date, m.status, m.final_amount,
                   s.stockist_name,
                   (SELECT COUNT(*) FROM meeting_bills mb
                     WHERE mb.meeting_id = m.meeting_id) AS bill_count
              FROM meetings m
              JOIN stockists s ON s.stockist_id = m.stockist_id
             WHERE m.mr_id = ?";
    $types  = 'i';
    $params = [(int)$mrId];

    if (!empty($f['status'])) {
        $sql .= " AND m.status = ?";
        $types .= 's';
        $params[] = $f['status'];
    }

    $sql .= " ORDER BY m.meeting_date DESC, m.meeting_id DESC";

    $stmt = mysqli_prepare($this->conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

public function getMrMeetingById($meetingId, $mrId)
{
    $stmt = mysqli_prepare($this->conn,
        "SELECT m.*, s.stockist_name, h.hq_name, mr.mr_name
           FROM meetings m
           JOIN stockists s    ON s.stockist_id = m.stockist_id
           LEFT JOIN headquarter h ON h.headquarter_id = m.hq_id
           LEFT JOIN mr_users mr    ON mr.m_id = m.mr_id
          WHERE m.meeting_id = ? AND m.mr_id = ?");
    $meetingId = (int)$meetingId; $mrId = (int)$mrId;
    mysqli_stmt_bind_param($stmt, 'ii', $meetingId, $mrId);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

public function getMeetingBills($meetingId)
{
    $stmt = mysqli_prepare($this->conn,
        "SELECT mb.inward_id, mb.inward_no, mb.pending_amount, mb.cd_deducted,
                mb.penalty_amount, mb.net_payable, i.inward_date AS bill_date,mb.net_amount,mb.paid_amt
           FROM meeting_bills mb
           LEFT JOIN stock_inward i ON i.inward_id = mb.inward_id
          WHERE mb.meeting_id = ?
          ORDER BY i.inward_date ASC");
    $meetingId = (int)$meetingId;
    mysqli_stmt_bind_param($stmt, 'i', $meetingId);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

public function getMeetingAdjustments($meetingId)
{
    $stmt = mysqli_prepare($this->conn,
        "SELECT description, adj_category, adj_type, amount
           FROM meeting_adjustments
          WHERE meeting_id = ?");
    $meetingId = (int)$meetingId;
    mysqli_stmt_bind_param($stmt, 'i', $meetingId);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}


public function getMeetingBillPayments($meeting_id)
{
    $meeting_id = (int)$meeting_id;
    $sql = "
        SELECT mb.inward_id, mb.inward_no,
               p.id AS payment_id, p.payment_date,
               pa.amount_allocated AS pmt_amt
        FROM meeting_bills mb
        JOIN payment_allocations pa ON pa.inward_id = mb.inward_id
        JOIN payment_ledgers pl     ON pl.id = pa.ledger_id
        JOIN payment_details p      ON p.id = pl.reference_id
        WHERE mb.meeting_id = $meeting_id
        ORDER BY mb.inward_no, p.payment_date, p.id
    ";
    $res  = mysqli_query($this->conn, $sql);
    $rows = [];
    while ($res && $r = mysqli_fetch_assoc($res)) { $rows[] = $r; }
    return $rows;
}

}