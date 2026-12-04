<?php
require_once "modals/payment/Payment_mdl.php";

class PaymentApproval_ctl {
    private $model;

    public function __construct() {
        $this->model = new PaymentApproval_mdl();
    }

    // Load the View HTML
    public function index() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'PaymentApprovals';
        include 'view/payment/Approvel_list.php';
    }

    // Load Payment Entry View
    public function entry() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'Payment Entry';

        // Check if we are in Edit/Reverse mode
        $edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
        $edit_data = null;
        if ($edit_id > 0) {
            $edit_data = $this->model->getPaymentById($edit_id);
        }

        include 'view/payment/payment_entry.php';
    }

   // ==========================================
    // NEW AJAX Endpoint: Reverse Manual Entry
    // ==========================================
    public function reverse_manual_entry() {
        header('Content-Type: application/json');
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
        if ($payment_id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'Invalid Payment ID']);
            exit;
        }

        $result = $this->model->reverseManualEntry($payment_id, $_SESSION['admin_id']);
        echo json_encode($result);
        exit;
    }

    // AJAX Endpoint: Fetch the list of payments
   public function fetch_list() {
    header('Content-Type: application/json');
    
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $state_id = isset($_GET['state_id']) ? $_GET['state_id'] : '';
    $hq_id = isset($_GET['hq_id']) ? $_GET['hq_id'] : '';

    $data = $this->model->getPaymentsForAdmin($status, $state_id, $hq_id);
    
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}

    // AJAX Endpoint: Handle Approve/Reject action
    public function process() {
        header('Content-Type: application/json');

        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $admin_id = $_SESSION['admin_id'];
        $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
        $action = isset($_POST['action']) ? $_POST['action'] : ''; 
        $remarks       = trim($_POST['remarks'] ?? '');
        if ($payment_id <= 0 || !in_array($action, ['approved', 'rejected'])) {
            echo json_encode(['success' => false, 'msg' => 'Invalid request data.']);
            exit;
        }

        $result = $this->model->processApproval($payment_id, $admin_id, $action,$remarks);
        echo json_encode($result);
        exit;
    }

    // ==========================================
    // NEW AJAX ENDPOINTS FOR PAYMENT ENTRY
    // ==========================================

    public function get_mrs_by_hq() {
        header('Content-Type: application/json');
        $hq_id = isset($_GET['hq_id']) ? (int)$_GET['hq_id'] : 0;
        
        $mrs = $this->model->getMrsByHq($hq_id);
        if (empty($mrs)) {
            echo json_encode(['success' => false, 'msg' => 'No MR found']);
        } else {
            echo json_encode(['success' => true, 'data' => $mrs]);
        }
        exit;
    }

    public function get_stockists_by_hq() {
        header('Content-Type: application/json');
        $hq_id = isset($_GET['hq_id']) ? (int)$_GET['hq_id'] : 0;
        
        $stockists = $this->model->getStockistsByHq($hq_id);
        if (empty($stockists)) {
            echo json_encode(['success' => false, 'msg' => 'No Stockists found']);
        } else {
            echo json_encode(['success' => true, 'data' => $stockists]);
        }
        exit;
    }

  public function submit_manual_entry() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $admin_id = $_SESSION['admin_id'];
        $data = $_POST;
        
        // FIX: Check if EITHER asm_id OR mr_id exists
        $has_valid_user_id = !empty($data['asm_id']) || !empty($data['mr_id']);
        
        if (!$has_valid_user_id || empty($data['commission_type']) || empty($data['payment_type']) || empty($data['amount'])) {
            echo json_encode(['success' => false, 'msg' => 'Please fill in all required fields.']);
            exit;
        }

        $result = $this->model->submitManualEntry($data, $admin_id);
        echo json_encode($result);
        exit;
}

    // ==========================================
    // NEW: AJAX Endpoint to fetch MR/HQ Balance
    // ==========================================
    public function get_balance() {
        header('Content-Type: application/json');
        $hq_id = isset($_GET['hq_id']) ? (int)$_GET['hq_id'] : 0;
        $type = isset($_GET['type']) ? $_GET['type'] : '';
        
        if ($hq_id > 0 && in_array($type, ['MRC', 'DRC', 'ASM'])) {
            $balance = $this->model->getAvailableBalance($hq_id, $type);
            echo json_encode(['success' => true, 'balance' => $balance]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Invalid parameters']);
        }
        exit;
    }

   // ==========================================
    // NEW: Load Manual Payment History Page
    // ==========================================
    public function payment_list() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'Manual Payment History';
        // Loads the new view file we are about to create
        include 'view/payment/payment_entry_list.php';
    }

    // AJAX Endpoint: Fetch the list of payments (UPDATED WITH DATE FILTERS)
  public function fetch_list_pay_entry() {
        header('Content-Type: application/json');
        
        $status_filter = $_GET['status'] ?? ''; 
        $type_filter = $_GET['type'] ?? ''; 
        
        if ($type_filter === 'manual') {
            // Grab all filters for manual list including dates
            $filters = [
                'state_id'   => $_GET['state_id'] ?? '',
                'hq_id'      => $_GET['hq_id'] ?? '',
                'comm_type'  => $_GET['comm_type'] ?? '',
                'start_date' => $_GET['start_date'] ?? '',
                'end_date'   => $_GET['end_date'] ?? ''
            ];
            
            if (isset($filters['comm_type']) && strtolower($filters['comm_type']) === 'asm') {
                // FIXED: Changed $data to $payments, and passed $filters
                $payments = $this->model->getAsmManualPayments($filters);
            } else {
                // FIXED: Changed $data to $payments, and passed $filters
                $payments = $this->model->getManualPayments($filters);
            }
        } else {
            // Standard approvals
            $payments = $this->model->getPaymentsForAdmin($status_filter);
        }
        
        // Now $payments exists no matter which IF block runs
        echo json_encode(['success' => true, 'data' => $payments]);
        exit;
    }

      public function get_outstanding() 
        {
                // Ensure clean JSON output without any PHP warnings breaking it
                ob_clean(); 
                header('Content-Type: application/json');
                
                $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
                
                // Capture the custom settlement date, default to today if missing
                $settlement_date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : date('Y-m-d'); 
                
                if ($stockist_id > 0) {
                    // Pass BOTH stockist_id and settlement_date to the model
                    $data = $this->model->getStockistOutstandingWithCD($stockist_id, $settlement_date);
                    
                    // Encode and send all required keys to the frontend
                    echo json_encode([
                        'success'       => true, 
                        'is_hand_delivery'  => $data['is_hand_delivery'],
                        'outstanding'   => $data['total_outstanding'],
                        'eligible_cd'   => $data['eligible_cd'],      // Required by JS
                        'total_penalty' => $data['total_penalty'],    // Required by JS (The CD Revocation)
                        'net_payable'   => $data['net_payable'],
                        'bills'         => $data['bill_details']      // The array of bills
                    ]);
                } else {
                    echo json_encode(['success' => false, 'msg' => 'Invalid Stockist ID']);
                }
                exit;
            }

public function get_payment_allocations() {
        header('Content-Type: application/json');
        
        $payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
        
        if ($payment_id > 0) {
            $data = $this->model->getPaymentAllocations($payment_id);
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Invalid Payment ID']);
        }
        exit;
    }


     public function getAsmByStateAjax()
    {
        if (isset($_POST['state_id'])) {
            $state_id = (int)$_POST['state_id'];
            $selected_hq = $_POST['selected_hq'] ?? '';

            $hq_result = $this->model->getAsmByState($state_id);

            echo '<option value="">Select ASM</option>';
            while ($row = mysqli_fetch_assoc($hq_result)) {
                $selected = ($row['admin_id'] == $selected_hq) ? 'selected' : '';
                echo '<option value="' . $row['admin_id'] . '" ' . $selected . '>' . htmlspecialchars($row['admin_name']) . '</option>';
            }
        }
    }

    public function asm_satlement() {
        if (!isset($_SESSION['admin_id'])) { header('Location: index'); exit; }
        $states = $this->model->getStates();
        $edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
        $edit_data = null;
        if ($edit_id > 0) {
            $edit_data = $this->model->getPaymentById($edit_id);
        }
        include 'view/payment/payment_entry_asm.php'; // Update path if needed
    }

    public function get_hqs_by_asm() {
        header('Content-Type: application/json');
        $asm_id = isset($_GET['asm_id']) ? (int)$_GET['asm_id'] : 0;
        
        $hqs = $this->model->getHQByASM($asm_id);
        if (empty($hqs)) {
            echo json_encode(['success' => false, 'msg' => 'No HQs found']);
        } else {
            echo json_encode(['success' => true, 'data' => $hqs]);
        }
        exit;
    }

    // ==========================================
    // NEW: Load Manual Payment History Page
    // ==========================================
    public function asm_payment_list() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'Asm Payment History';
        // Loads the new view file we are about to create
        include 'view/payment/payment_entry_asm_list.php';
    }

    public function asm_pay_ledger()
    {
        $asm_id = $_SESSION['admin_id'];
        $hq = $this->model->getHQbyAsm($asm_id);
        
        // Get filter inputs from URL
        $hq_id       = isset($_GET['hq_id']) ? (int)$_GET['hq_id'] : 0;
        $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
        $start_date  = $_GET['start_date'] ?? '';
        $end_date    = $_GET['end_date'] ?? '';
        
        $from_date = !empty($start_date) ? $start_date : date('Y-m-01');
        $to_date   = !empty($end_date) ? $end_date : date('Y-m-d');

        $isEdit = false;
        $order_data = ['stockist_id' => ''];
        $hq_name = '';
        $stockist_name = '';
        $query = null;
        $opening_balance = 0;
        
        // Initialize empty array to prevent errors
        $stockists = []; 

        // REQUIRED: Fetch the stockists for the selected HQ so the dropdown populates
        if ($hq_id > 0) {
            // NOTE: Replace 'getStockistsByHq' with your actual model method for fetching stockists by HQ ID
            $stockists = $this->model->getStockistsByHq($hq_id); 
        }

        if ($stockist_id > 0) {
            // Get opening balance calculated before the start date
            $opening_balance = $this->model->getOpeningBalance($stockist_id, $from_date);
            
            // Get the actual ledger rows for the date range
            $query = $this->model->getReport($stockist_id, $from_date, $to_date);
        }
        
        include 'view/Asm/report/payment_ledger.php';
    }

     // Load Payment Entry View
    public function manual_entry() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'Payment Entry';

        // Check if we are in Edit/Reverse mode
        $edit_id = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
        $edit_data = null;
        if ($edit_id > 0) {
            $edit_data = $this->model->getPaymentById($edit_id);
        }

        include 'view/payment/manual_pay_entry.php';
    }


      public function submit_manual_pay_entry() {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $admin_id = $_SESSION['admin_id'];
        $data = $_POST;
        
        // FIX: Check if EITHER asm_id OR mr_id exists
        $has_valid_user_id = !empty($data['mr_id']);
        
        if (!$has_valid_user_id  ||  empty($data['amount'])) {
            echo json_encode(['success' => false, 'msg' => 'Please fill in all required fields.']);
            exit;
        }

        $result = $this->model->submitManualPayEntry($data, $admin_id);
        echo json_encode($result);
        exit;
}



// 2. Controller method to process reversal
public function reverse_manual_entrys() {
    header('Content-Type: application/json');

    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
        exit;
    }

    $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid payment ID.']);
        exit;
    }

    $admin_id = $_SESSION['admin_id'];
    $result = $this->model->reverseManualPayment($payment_id, $admin_id);
    echo json_encode($result);
    exit;
}


public function delete()
{
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'msg' => 'Invalid request method.']);
        exit;
    }

    // Accepts either 'payment_id' (from JS FormData) or 'id'
    $payment_id = (int)($_POST['payment_id'] ?? $_POST['id'] ?? 0);

    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid payment ID.']);
        exit;
    }

    $result = $this->model->deletePendingPayment($payment_id);

    echo json_encode($result);
    exit;
}

   public function manual_pay_list() {
        if (!isset($_SESSION['admin_id'])) {
            header('Location: index');
            exit;
        }
        $states = $this->model->getStates();
        $current_page = 'manual payment list';
        // Loads the new view file we are about to create
        include 'view/payment/manual_pay_list.php';
    }

    public function manual_pay_lists() 
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['admin_id'])) {
            echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
            exit;
        }

        $filters = [
            'start_date' => isset($_GET['start_date']) ? trim($_GET['start_date']) : '',
            'end_date'   => isset($_GET['end_date'])   ? trim($_GET['end_date'])   : '',
            'state_id'   => isset($_GET['state_id'])   ? (int)$_GET['state_id']    : 0,
            'hq_id'      => isset($_GET['hq_id'])      ? (int)$_GET['hq_id']       : 0,
        ];

        $result = $this->model->getManualPaymentList($filters);
        echo json_encode($result);
        exit;
    }

// AJAX Endpoint: Reverse an approved payment (sets it back to pending)
public function reverse() {
    header('Content-Type: application/json');

    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'msg' => 'Unauthorized']);
        exit;
    }

    $admin_id   = $_SESSION['admin_id'];
    $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;

    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid request data.']);
        exit;
    }

    $result = $this->model->reversePayment($payment_id, $admin_id);
    echo json_encode($result);
    exit;
}

public function curent_outstanding() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: index');
        exit;
    }

    $states = $this->model->getStates();
    $current_page = 'Current Outstanding Payments';

    // Load saved filters from session (if any)
    $saved_filters = $_SESSION['outstanding_filters'] ?? [
        'state_id'        => '',
        'hq_id'           => '',
        'mr_id'           => '',
        'stockist_id'     => '',
        'settlement_date' => date('Y-m-d')
    ];

    include 'view/payment/Current_Outstanding.php';
}

// AJAX endpoint to save or clear dropdown selections in $_SESSION
public function save_outstanding_filter() {
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false]);
        exit;
    }

    if (isset($_POST['clear']) && $_POST['clear'] == '1') {
        unset($_SESSION['outstanding_filters']);
        echo json_encode(['success' => true]);
        exit;
    }

    $_SESSION['outstanding_filters'] = [
        'state_id'        => $_POST['state_id'] ?? '',
        'hq_id'           => $_POST['hq_id'] ?? '',
        'mr_id'           => $_POST['mr_id'] ?? '',
        'stockist_id'     => $_POST['stockist_id'] ?? '',
        'settlement_date' => !empty($_POST['settlement_date']) ? $_POST['settlement_date'] : date('Y-m-d')
    ];

    echo json_encode(['success' => true]);
    exit;
}
}
?>