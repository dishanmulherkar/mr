<?php
require_once 'modals/meeting/meeting_mdl.php';

class MeetingController
{
    private $meetingModel;

    public function __construct($con)
    {
        $this->meetingModel = new MeetingModel1($con);
    }

    // Page 1: list
public function index()
{
    $mr_id = (int)($_SESSION['mr_id'] ?? 0);          // adjust to your session key
    $stockists = $this->meetingModel->getMrStockists($mr_id);
    include 'view/Meeting/Meeting_list.php';
}

// AJAX data for list
// AJAX data for list
public function get_mr_meeting_datas()
{
    header('Content-Type: application/json');
    $mr_id = (int)($_SESSION['mr_id'] ?? 0);
    if ($mr_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Session expired.']);
        return;
    }

    try {
        $data = $this->meetingModel->getMrMeetings($mr_id, [
            'status' => trim($_GET['status'] ?? ''),
        ]);
        echo json_encode([
            'success' => true,
            'data'    => $data,
            'msg'     => empty($data) ? 'No meetings found.' : ''
        ]);
    } catch (Throwable $e) {
        error_log('get_mr_meeting_data: ' . $e->getMessage());
        echo json_encode(['success' => false, 'msg' => $e->getMessage()]);
    }
}

// Page 2: detail
public function mr_view($meeting_id = 0)
{
    $mr_id      = (int)($_SESSION['mr_id'] ?? 0);
    $meeting_id = (int)$meeting_id;

    $meeting = $this->meetingModel->getMrMeetingById($meeting_id, $mr_id);
    if (!$meeting) {
        header('Location: ' . BASE_URL . 'meeting/mr_meetings');
        exit;
    }

    $bills       = $this->meetingModel->getMeetingBills($meeting_id);
    $adjustments = $this->meetingModel->getMeetingAdjustments($meeting_id);
        $payments = $this->meetingModel->getMeetingBillPayments($meeting_id);

    // Summary totals
    $sumPending = $sumCd = $sumPenalty = 0;
    foreach ($bills as $b) {
        $sumPending += (float)$b['pending_amount'];
        $sumCd      += (float)$b['cd_deducted'];
        $sumPenalty += (float)$b['penalty_amount'];
    }
    $summary = [
        'pending' => $sumPending,
        'cd'      => $sumCd,
        'penalty' => $sumPenalty,
        'net'     => (float)$meeting['bills_net_total'],
    ];

    include 'view/Meeting/meeting_data.php';
}


}