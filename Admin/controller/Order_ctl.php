<?php

include 'modals/Order_mdl.php';

class OrderController
{
    private $model;

    public function __construct($con)
    {
        $this->model = new OrderModel($con);
    }

    public function index()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Reset session filters
        if (isset($_GET['reset']) && $_GET['reset'] == '1') {
            unset($_SESSION['order_list_filters']);
            header('Location: ' . BASE_URL . 'Order/index');
            exit;
        }

        // Save filter form submissions to session
        if (isset($_GET['state_id']) || isset($_GET['hq_id']) || isset($_GET['order_date']) || isset($_GET['status'])) {
            $_SESSION['order_list_filters'] = [
                'state_id'   => $_GET['state_id'] ?? '',
                'hq_id'      => $_GET['hq_id'] ?? '',
                'order_date' => $_GET['order_date'] ?? '',
                'status'     => $_GET['status'] ?? ''
            ];
        }

        // Load active filters from session
        $filters = $_SESSION['order_list_filters'] ?? [
            'state_id'   => '',
            'hq_id'      => '',
            'order_date' => '',
            'status'     => ''
        ];

        $states      = $this->model->getStates();
        $hq          = $this->model->getHQ();
        $getStockist = $this->model->getStockist();
        $orders      = $this->model->getOrders($filters);

        include 'view/Order/index.php';
    }

       

public function approve($order_id)
{
    $order_id = (int)$order_id;

    $ROW = $this->model->getOrderById($order_id);

    if (!$ROW) {
        header("Location: " . BASE_URL . "Order?error=" . urlencode("Order not found."));
        exit;
    }

    $mr_id = !empty($ROW['mr_id']) ? (int)$ROW['mr_id'] : 0;
    if ($mr_id <= 0 && !empty($ROW['stockist_id'])) {
        $mr_id = $this->model->getActiveMrByStockist($ROW['stockist_id']);
        $ROW['mr_id'] = $mr_id;
    }

    // EXCLUDE THIS ORDER ID: prevents double counting already-approved edits
    $credit_info = ($mr_id > 0) 
        ? $this->model->getMrCreditLimitDetails($mr_id, $order_id) 
        : ['success' => false, 'credit_limit' => 0.00, 'pending_amount' => 0.00, 'available_to_bill' => 0.00];

    $Products    = $this->model->getProductsBySuperStockist($ROW['super_stockist_id']);
    $ROW_DETAILS = $this->model->getOrderDetails($order_id);
    $gst         = $this->model->getgst($ROW['super_stockist_state'], $ROW['stockist_state']);

    include 'view/Order/approve.php';
}

public function Approved()
    {
        $order_id          = $_POST['order_id'] ?? null;
        $stockist_id       = $_POST['stockist_id'] ?? null;
        $super_stockist_id = $_POST['super_stockist_id'] ?? null;

        // Handle other charges safely
        $other_sign     = $_POST['other_charges_sign'] ?? '+';
        $other_val      = (float)($_POST['other_charges'] ?? 0);
        $other_charges  = ($other_sign === '-') ? -$other_val : $other_val;

        // ---> FIX: Fully mapped $data array <---
        $data = [
            'order_id'          => $order_id,
            'stockist_id'       => $stockist_id,
            'super_stockist_id' => $super_stockist_id,
            
            // 1. Array Data for Items (Now perfectly mapped to $_POST)
            'detail_id'         => $_POST['detail_id'] ?? [],
            'product_id'        => $_POST['product_id'] ?? [],
            'approved_qty'      => $_POST['approved_qty'] ?? [],
            'batch_id'          => $_POST['batch_id'] ?? [],
            'batch'             => $_POST['batch'] ?? [],
            'rate'              => $_POST['rate'] ?? [],
            'amount'            => $_POST['amount'] ?? [],
            'mrp'               => $_POST['mrp'] ?? [],    // Added missing MRP
            'tax'               => $_POST['tax'] ?? [],    // Added missing Tax
            'disc'              => $_POST['disc'] ?? [],   // Added missing Discount

            // 2. Transport Data
            'lr_no'             => $_POST['lr_no'] ?? '',
            'eway_bill_no'      => $_POST['eway_bill'] ?? '',
            'vehicle_no'        => $_POST['vehicle_no'] ?? '',
            'transport_name'    => $_POST['transport_name'] ?? '',
            'credit_days'       => (int)($_POST['credit_days'] ?? 0),
            'remarks'           => $_POST['remarks'] ?? '',
            'inc_bill'       =>  $_POST['inc_bill'] ? 1 : 0,

            // 3. Financial Data
            'total_qty'         => (float)($_POST['total_qty'] ?? 0),
            'header_discount'   => (float)($_POST['header_discount'] ?? 0),
            'gst_amt'           => (float)($_POST['gst_amt'] ?? 0),
            'cgst'              => (float)($_POST['cgst'] ?? 0),
            'sgst'              => (float)($_POST['sgst'] ?? 0),
            'igst'              => (float)($_POST['igst'] ?? 0),
            'other_charges'     => $other_charges,
            'grand_total'       => (float)($_POST['grand_total'] ?? 0),
            'round_off'         => (float)($_POST['round_off'] ?? 0), // <-- Added Round Off here
            'cd_percent'        => (float)($_POST['cd_percent'] ?? 0)
        ];

        // ===============================================
        // SMART ROUTING: Auto-Detect Insert vs Update
        // ===============================================
        $orderInfo = $this->model->getOrderById($order_id);
        
        if ($orderInfo && ($orderInfo['status'] === 'Approved' || $orderInfo['status'] === 'Processed')) {
            // ORDER ALREADY EXISTS: Run the Update & Replace logic
            $result = $this->model->updateApprovedOrder($data);
            if ($result['success']) {
                header("Location: " . BASE_URL . "Order/approve/" . $order_id . "?update=1");
                exit;
            }
        } else {
            // BRAND NEW APPROVAL: Run the Insert logic
            $result = $this->model->processOrderApproval($data);
            if ($result['success']) {
                header("Location: " . BASE_URL . "Order?success=1");
                exit;
            }
        }

        // Output error if either fails
        header("Location: " . BASE_URL . "Order/approve/$order_id?error=" . urlencode($result['msg']));
        exit;
    }
  

    // 3. DISPATCH ORDER
    public function Dispatch($order_id)
    {
        // Update status to 'Processed' or 'Dispatched'
        $result = $this->model->dispatchOrder($order_id);
        
        if ($result['success']) {
            header("Location: " . BASE_URL . "Order?dispatch=1");
        } else {
            header("Location: " . BASE_URL . "Order/approve/$order_id?error=Failed to dispatch");
        }
    }

    
   public function getBatchesByProduct()
    {
        if (!isset($_POST['super_stockist_id']) || !isset($_POST['product_id'])) {
            echo json_encode([]);
            exit;
        }

        $super_stockist_id = (int)$_POST['super_stockist_id'];
        $product_id        = (int)$_POST['product_id'];
        // Capture the currently editing order ID (defaults to 0 if not set)
        $current_order_id  = isset($_POST['current_order_id']) ? (int)$_POST['current_order_id'] : 0;

        // Pass the third parameter
        $batches = $this->model->getBatchesByStockistAndProduct(
            $super_stockist_id,
            $product_id,
            $current_order_id
        );

        header('Content-Type: application/json');
        echo json_encode($batches);
        exit;
    }

    public function Reject($order_id)
    {
        if (empty($order_id)) {
            header("Location: " . BASE_URL . "Order?error=Invalid Order ID");
            exit;
        }

        $result = $this->model->rejectOrder($order_id);
        
        if ($result['success']) {
            // Redirect back to the list with a success message
            header("Location: " . BASE_URL . "Order?error=Order Rejected Successfully");
            exit;
        } else {
            header("Location: " . BASE_URL . "Order/approve/$order_id?error=" . urlencode($result['msg']));
            exit;
        }
    }

    public function asm_order_list()
    {
        $asm_id = $_SESSION['admin_id'];
        $hq = $this->model->getHQbyAsm($asm_id);

        // $stockists = $this->model->getStockists($mr_id);
        include 'view/Asm/order/order_list.php';
    }
   public function get_stockists_by_hq()
    {
        if (isset($_POST['hq_id']) && !empty($_POST['hq_id'])) {
            $hq_id = $_POST['hq_id'];
            
            // Fetch stockists from the model
            $stockists = $this->model->getStockistsByHQ($hq_id);
            
            $data = [];
            while ($row = mysqli_fetch_assoc($stockists)) {
                $data[] = $row;
            }

            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'HQ ID is required']);
        }
        exit;
    }

public function list_orders()
{
    header('Content-Type: application/json');

    // Fetch filters from the GET request
    $hq_id       = isset($_GET['hq_id']) ? (int)$_GET['hq_id'] : 0;
    $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
    $from_date   =$_GET['from_date'] ?? '';

    // Pass the parameters to the model (to_date removed)
    $orders = $this->model->getOrdersByHQ($hq_id, $stockist_id,$from_date);

    echo json_encode(['success' => true, 'data' => $orders]);
    exit;
}

  public function details($order_id = 0)
    {
     
        $order_data = $this->model->getOrderById_asm($order_id);

        include 'view/Asm/order/details.php';
    }


    public function checkCredit()
    {
        header('Content-Type: application/json');

        $stockist_id = isset($_POST['stockist_id']) ? (int)$_POST['stockist_id'] : 0;

        if ($stockist_id <= 0) {
            echo json_encode([
                'success' => false, 
                'msg' => 'Invalid Stockist ID'
            ]);
            exit;
        }

        $details = $this->model->getCreditLimitDetails($stockist_id);
        echo json_encode($details);
        exit;
    }

    // Un-approve: reverse approval, order goes back to Pending
    public function Unapprove($order_id)
    {
        if (empty($order_id)) {
            header("Location: " . BASE_URL . "Order?error=" . urlencode("Invalid Order ID"));
            exit;
        }

        $result = $this->model->unapproveOrder($order_id);

        if ($result['success']) {
            header("Location: " . BASE_URL . "Order?error=" . urlencode("Order Un-approved Successfully"));
            exit;
        } else {
            header("Location: " . BASE_URL . "Order?error=" . urlencode($result['msg']));
            exit;
        }
    }

    // Delete an approved order completely (stock + ledger reversed)
    public function DeleteApproved($order_id)
    {
        if (empty($order_id)) {
            header("Location: " . BASE_URL . "Order?error=" . urlencode("Invalid Order ID"));
            exit;
        }

        $result = $this->model->deleteApprovedOrder($order_id);

        if ($result['success']) {
            header("Location: " . BASE_URL . "Order?error=" . urlencode("Order Deleted Successfully"));
            exit;
        } else {
            header("Location: " . BASE_URL . "Order?error=" . urlencode($result['msg']));
            exit;
        }
    }
}