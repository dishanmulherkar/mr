<?php
require_once 'modals/Meeting/meeting_mdl.php';

class MeetingController
{
    private $model;

    public function __construct($con)
    {
        $this->model = new MeetingModel($con);
    }

    // Manage Meeting (Create or Edit)
    public function manage_meeting($meeting_id = 0)
    {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: ' . BASE_URL . 'index');
            exit;
        }

        $states     = $this->model->getStates();
        $isEditMode = false;
        $editData   = [];

        if ((int)$meeting_id > 0) {
            $editData = $this->model->getMeetingById((int)$meeting_id);
            if ($editData) {
                $isEditMode = true;
            }
        }

        include 'view/meeting/meeting.php';
    }

    // AJAX: Save New Meeting
    public function save_meeting()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $bills       = json_decode($_POST['bills'] ?? '[]', true);
        $adjustments = json_decode($_POST['adjustments'] ?? '[]', true);

        if (empty($_POST['stockist_id']) || empty($bills)) {
            echo json_encode(['success' => false, 'msg' => 'Stockist and at least one bill are required.']);
            exit;
        }

        $result = $this->model->saveMeeting($_POST, $bills, $adjustments);
        if ($result['success']) {
            echo json_encode([
                'success' => true,
                'msg'     => "Meeting {$result['meeting_no']} saved successfully!"
            ]);
        } else {
            echo json_encode(['success' => false, 'msg' => $result['msg'] ?? 'Failed to save meeting.']);
        }
        exit;
    }

    // AJAX: Update Existing Meeting
    public function update_meeting()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $meeting_id  = (int)($_POST['meeting_id'] ?? 0);
        $bills       = json_decode($_POST['bills'] ?? '[]', true);
        $adjustments = json_decode($_POST['adjustments'] ?? '[]', true);

        if ($meeting_id <= 0 || empty($bills)) {
            echo json_encode(['success' => false, 'msg' => 'Invalid meeting or empty bills list.']);
            exit;
        }

        $result = $this->model->updateMeeting($meeting_id, $_POST, $bills, $adjustments);
        if ($result['success']) {
            echo json_encode(['success' => true, 'msg' => 'Meeting updated successfully!']);
        } else {
            echo json_encode(['success' => false, 'msg' => $result['msg'] ?? 'Failed to update meeting.']);
        }
        exit;
    }

    // Meeting List (Drafts, Completed/Done, All)
public function meeting_list()
{
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . 'index');
        exit;
    }

    if (isset($_GET['reset']) && $_GET['reset'] == '1') {
        unset($_SESSION['meeting_list_filters']);
        header('Location: ' . BASE_URL . 'meeting/meeting_list');
        exit;
    }

    if (isset($_GET['state_id']) || isset($_GET['hq_id']) || isset($_GET['status']) || isset($_GET['meeting_date'])) {
        $_SESSION['meeting_list_filters'] = [
            'state_id'     => $_GET['state_id'] ?? '',
            'hq_id'        => $_GET['hq_id'] ?? '',
            'status'       => $_GET['status'] ?? '',
            'meeting_date' => $_GET['meeting_date'] ?? ''
        ];
    }

    $filters = $_SESSION['meeting_list_filters'] ?? [
        'state_id'     => '',
        'hq_id'        => '',
        'status'       => '',
        'meeting_date' => ''
    ];

    $states   = $this->model->getStates();
    $meetings = $this->model->getAllMeetings($filters);

    include 'view/meeting/meeting_list.php';
}

// Delete Draft Meeting
public function delete_meeting($meeting_id = 0)
{
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . 'index');
        exit;
    }

    if ((int)$meeting_id > 0) {
        $this->model->deleteMeeting((int)$meeting_id);
    }

    header('Location: ' . BASE_URL . 'meeting/meeting_list?deleted=1');
    exit;
}

public function get_target_summary()
{
    header('Content-Type: application/json');

    $hq_id       = (int)($_GET['hq_id'] ?? 0);
    $stockist_id = (int)($_GET['stockist_id'] ?? 0);
    $date        = !empty($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : date('Y-m-d');

    if ($hq_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid HQ ID']);
        return;
    }

    $start_date = date('Y-m-01', strtotime($date));
    $end_date   = date('Y-m-t', strtotime($date));

    // 1. Fetch MR mapped to this HQ (getMrByHq returns a mysqli_result object)
    $mrData = null;
    $mrRes  = $this->model->getMrByHq($hq_id);

    if ($mrRes && is_object($mrRes) && mysqli_num_rows($mrRes) > 0) {
        $mr_id      = 0;
        $mr_names   = [];
        $mr_target  = 0.0;
        $mr_primary = 0.0;

        while ($row = mysqli_fetch_assoc($mrRes)) {
            $curr_mr_id = (int)$row['m_id'];
            if ($mr_id === 0) {
                $mr_id = $curr_mr_id;
            }
            $mr_names[]  = $row['mr_name'];
            $mr_target  += (float)($row['target_amount'] ?? $this->model->getTargetDetails($curr_mr_id, $date));
            $mr_primary += (float)$this->model->getPrimarySale($curr_mr_id, $start_date, $end_date, $hq_id);
        }

        $mrData = [
            'mr_id'        => $mr_id,
            'mr_name'      => implode(', ', $mr_names),
            'target'       => round($mr_target, 2),
            'primary_sale' => round($mr_primary, 2),
            'remaining'    => round($mr_target - $mr_primary, 2)
        ];
    }

    // 2. Fetch Individual Stockist Target & Primary Sale (excluding Sunvin pid = 59)
    $stockistData = null;
    if ($stockist_id > 0) {
        $stkRow = $this->model->getStockistTargetInfo($stockist_id, $date);
        if ($stkRow && is_object($stkRow)) {
            $stkRow = mysqli_fetch_assoc($stkRow);
        }

        if ($stkRow) {
            $stk_target  = (float)($stkRow['target_amount'] ?? 0);
            $stk_primary = (float)$this->model->getStockistPrimarySale($stockist_id, $start_date, $end_date);

            $stockistData = [
                'stockist_id'   => $stockist_id,
                'stockist_name' => $stkRow['stockist_name'] ?? '',
                'target'        => round($stk_target, 2),
                'primary_sale'  => round($stk_primary, 2),
                'remaining'     => round($stk_target - $stk_primary, 2)
            ];
        }
    }

    echo json_encode([
        'success'  => true,
        'mr'       => $mrData,
        'stockist' => $stockistData
    ]);
}

public function cancel_meeting()
{
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'msg' => 'Invalid request method.']);
        return;
    }

    $meetingId = (int)($_POST['meeting_id'] ?? 0);
    if ($meetingId <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid meeting ID.']);
        return;
    }

    $result = $this->model->cancelMeeting($meetingId);

    echo json_encode($result);
}


}