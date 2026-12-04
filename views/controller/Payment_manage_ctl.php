<?php

// Include the model
require_once 'modals/Payment_manage_mdl.php';

class payment_manage_ctl {
    private $con;
    private $model;

    public function __construct($con) {
        $this->con = $con;
        // Initialize the model
        $this->model = new Payment_model($this->con);
    }

    // Default action: Show the payment list
    public function index($id = null) {
        // Fetch all payments from the model
        if (!isset($_SESSION['mr_id'])) {
            header('Location: index');
            exit;
        }

        $mr_id = $_SESSION['mr_id'];
        $payments = $this->model->getAllPayments();
        $stockists = $this->model->getStockists($mr_id);
        // Define active menu for sidebar highlighting
        $current_page = 'view_payments';

        // Load the view (adjust the path to match your actual view folder structure)
        include 'view/payment/view_payments.php';
    }

    // Action: Show the payment entry form
    public function entry($id = null) {
         if (!isset($_SESSION['mr_id'])) {
            header('Location: index');
            exit;
        }

        $mr_id = $_SESSION['mr_id'];
        $payments = $this->model->getAllPayments();
        $stockists = $this->model->getStockists($mr_id);
        $superstockistid = $this->model->getSuperStockistIdByMr($mr_id);

        $data['LinkedBanks'] = $this->model->getBanksBySuperStockist($superstockistid);
        
        // Define active menu
        $current_page = 'payment_entry';

        // Load the view
        include 'view/payment/payment_entry.php';
    }

    // Action: Handle form submission for a new payment
    public function save($id = null) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            
            // Pass $_POST data and $_FILES to the model
            $result = $this->model->addPayment($_POST, $_FILES);

            if ($result['success']) {
                // Set the success message in the session
                $_SESSION['success_msg'] = "Payment submitted successfully. It will reflect in your ledger once the Admin approves it.";
                header("Location: " . BASE_URL . "payment");
                exit;
            } else {
                // Set the error message in the session (using the message from your model)
                $_SESSION['error_msg'] = $result['msg'];
                // Redirect back to the entry form
                header("Location: " . BASE_URL . "payment/entry");
                exit;
            }
        } else {
            // Direct access not allowed, push back to index
            header("Location: " . BASE_URL . "payment");
            exit;
        }
    }

    // Action: Return JSON data for the AJAX table
    public function fetch_list() {
        header('Content-Type: application/json');
        
        try {
            // Get filters from the AJAX request
            $mr_id = isset($_GET['mr_id']) ? (int)$_GET['mr_id'] : 0;
            $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
            $from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
            
            // NEW: Capture view_mode (Defaults to 'bills')
            $view_mode = isset($_GET['view_mode']) ? $_GET['view_mode'] : 'bills';

            // Fetch data based on the view mode
            if ($view_mode === 'payments') {
                // Fetch submitted payments waiting for approval
                $payments = $this->model->getSubmittedPayments($mr_id, $stockist_id, $from_date);
            } else {
                // Fetch the ledger/bill list
                $payments = $this->model->getFilteredPayments($mr_id, $stockist_id, $from_date);
            }

            // Output success JSON
            echo json_encode(['success' => true, 'payments' => $payments]);
            exit;

        } catch (Exception $e) {
            // Output error JSON
            echo json_encode(['success' => false, 'msg' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }

   public function get_outstanding() {
        // Ensure clean JSON output without any PHP warnings breaking it
        ob_clean(); 
        header('Content-Type: application/json');
        
        $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;

        $payment_date = trim($_GET['payment_date'] ?? '');
        
        if ($stockist_id > 0) {
            // Fetch the comprehensive data from the model
            $data = $this->model->getStockistOutstandingWithCD($stockist_id, $payment_date);
            
            // Encode and send all required keys to the frontend
            echo json_encode([
                'success'           => true, 
                'outstanding'       => $data['total_outstanding'],
                'eligible_cd'       => $data['eligible_cd'],      // Required by JS
                'total_penalty'     => $data['total_penalty'],    // Required by JS (The CD Revocation)
                'net_payable'       => $data['net_payable'],
                'bills'             => $data['bill_details']      // The array of bills
            ]);
        } else {
            echo json_encode(['success' => false, 'msg' => 'Invalid Stockist ID']);
        }
        exit;
    }

    // Action: Return JSON payment & settlement breakdown for a specific bill
public function get_bill_breakdown() {
    header('Content-Type: application/json');
    
    try {
        $inward_id = isset($_GET['inward_id']) ? (int)$_GET['inward_id'] : 0;
        
        if ($inward_id <= 0) {
            echo json_encode(['success' => false, 'msg' => 'Invalid Inward Bill ID']);
            exit;
        }

        // Fetch payment breakdown from model
        $data = $this->model->getBillPaymentBreakdown($inward_id);
        echo json_encode($data);
        exit;

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'msg' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}

public function delete()
{
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'msg' => 'Invalid request method.']);
        exit;
    }

    $payment_id = (int)($_POST['id'] ?? 0);

    if ($payment_id <= 0) {
        echo json_encode(['success' => false, 'msg' => 'Invalid payment ID.']);
        exit;
    }

    $result = $this->model->deletePendingPayment($payment_id);

    echo json_encode($result);
    exit;
}

public function pdf_outstanding()
{
    if (!isset($_SESSION['mr_id']) && !isset($_SESSION['admin_id'])) {
        exit("Unauthorized");
    }

    $stockist_id = (int)($_GET['stockist_id'] ?? 0);
    $date        = $_GET['date'] ?? date('Y-m-d');

    if ($stockist_id <= 0) {
        exit("Invalid Stockist");
    }

    require_once __DIR__ . '/../config/fpdf/fpdf.php';

    // Fetch Stockist Name & HQ Name
    $stkRes = mysqli_query($this->con, "
        SELECT s.stockist_name, h.hq_name
        FROM stockists s
        LEFT JOIN headquarter h ON h.headquarter_id = s.hq_id
        WHERE s.stockist_id = $stockist_id
        LIMIT 1
    ");
    $stockist      = ($stkRes && mysqli_num_rows($stkRes) > 0) ? mysqli_fetch_assoc($stkRes) : [];
    $stockist_name = $stockist['stockist_name'] ?? 'Stockist';
    $hq_name       = $stockist['hq_name'] ?? '-';

    // Fetch MR Name if logged in as MR
    $mr_name = '';
    if (!empty($_SESSION['mr_id'])) {
        $mr_id  = (int)$_SESSION['mr_id'];
        $mrRes  = mysqli_query($this->con, "SELECT mr_name FROM mr_users WHERE m_id = $mr_id LIMIT 1");
        $mrRow  = ($mrRes && mysqli_num_rows($mrRes) > 0) ? mysqli_fetch_assoc($mrRes) : [];
        $mr_name = $mrRow['mr_name'] ?? '';
    }

    // Fetch exact same outstanding data as get_outstanding()
    // Replace getStockistOutstanding() below with your existing model method name
    $data = $this->model->getStockistOutstandingWithCD($stockist_id, $date);

    $total_pending  = (float)($data['total_outstanding'] ?? $data['outstanding'] ?? 0);
    $net_payable    = round((float)($data['net_payable'] ?? 0));
    $eligible_cd    = (float)($data['eligible_cd'] ?? 0);
    $total_penalty  = (float)($data['total_penalty'] ?? 0);
    $is_hand_del    = (int)($data['is_hand_delivery'] ?? 0) === 1;
    $bills          = $data['bill_details'] ?? $data['bills'] ?? [];

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();

    $logo = __DIR__ . '/../config/img/logo.jpg';
    if (file_exists($logo)) {
        $pdf->Image($logo, 165, 8, 30);
    }

    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(190, 10, 'PENDING BILLS STATEMENT', 0, 1, 'C');
    $pdf->Ln(5);

    // Header Details
    $pdf->SetFont('Arial', '', 11);

    $pdf->Cell(40, 7, 'Stockist Name');
    $pdf->Cell(110, 7, ': ' . $stockist_name . ($is_hand_del ? ' (Hand Delivery)' : ''));
    $pdf->Ln();

    $pdf->Cell(40, 7, 'HQ Name');
    $pdf->Cell(110, 7, ': ' . $hq_name);
    $pdf->Ln();

    if ($mr_name !== '') {
        $pdf->Cell(40, 7, 'MR Name');
        $pdf->Cell(110, 7, ': ' . $mr_name);
        $pdf->Ln();
    }

    $pdf->Cell(40, 7, 'Statement Date');
    $pdf->Cell(110, 7, ': ' . date('d-m-Y', strtotime($date)));
    $pdf->Ln(8);

    // Summary Strip Box (Total width = 190mm)
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(241, 245, 249);
    $pdf->Cell(47.5, 6, 'Pending Balance', 1, 0, 'C', true);
    $pdf->Cell(47.5, 6, 'CD Applied', 1, 0, 'C', true);
    $pdf->Cell(47.5, 6, 'CD Reversed', 1, 0, 'C', true);
    $pdf->SetFillColor(254, 243, 199);
    $pdf->Cell(47.5, 6, ($net_payable < 0 ? 'Advance Credit' : 'Amt Payable'), 1, 1, 'C', true);

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(47.5, 7, 'Rs. ' . number_format($total_pending, 2), 1, 0, 'C');
    $pdf->Cell(47.5, 7, '- Rs. ' . number_format($eligible_cd, 2), 1, 0, 'C');
    $pdf->Cell(47.5, 7, '+ Rs. ' . number_format($total_penalty, 2), 1, 0, 'C');
    $pdf->Cell(47.5, 7, 'Rs. ' . number_format(abs($net_payable), 2), 1, 1, 'C');
    $pdf->Ln(8);

    // Bills Table Header (Total width = 190mm)
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(30, 41, 59);
    $pdf->SetTextColor(255, 255, 255);

    $pdf->Cell(12, 8, '#', 1, 0, 'C', true);
    $pdf->Cell(43, 8, 'Bill No / Date', 1, 0, 'C', true);
    $pdf->Cell(32, 8, 'Net Amt', 1, 0, 'C', true);
    $pdf->Cell(30, 8, 'Paid Amt', 1, 0, 'C', true);
    $pdf->Cell(38, 8, 'CD / Rev', 1, 0, 'C', true);
    $pdf->Cell(35, 8, 'Payable', 1, 1, 'C', true);

    // Table Rows
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(0, 0, 0);

    $i = 1;
    $sumNet = 0; $sumPaid = 0; $sumCd = 0; $sumRev = 0;

    if (!empty($bills)) {
        foreach ($bills as $b) {
            $isOB      = (int)($b['is_opening_balance'] ?? 0) === 1;
            $pending   = (float)($b['pending_amount'] ?? 0);
            $isAdvance = (($b['balance_type'] ?? '') === 'credit' || $pending < 0);

            $grossAmt  = (float)($b['gross_amount'] ?? $b['grand_total'] ?? $b['business_value'] ?? $pending);
            $netAmt    = (float)($b['business_value'] ?? $b['sub_total'] ?? $grossAmt);
            $paidAmt   = (float)($b['paid_amt'] ?? 0);

            $cdApp     = ((float)($b['eligible_4_cd'] ?? 0) + (float)($b['eligible_2_cd'] ?? 0)) ?: (float)($b['eligible_cd'] ?? 0);
            $cdRev     = (float)($b['penalty_amount'] ?? $b['cd_penalty_amt'] ?? 0);
            $existCd   = (float)($b['cd_percent'] ?? $b['cd_applied_percent'] ?? 0);

            $payable   = $isAdvance ? round($pending) : round($pending - $cdApp + $cdRev);

            $rawDate   = !empty($b['dispatch_date']) ? $b['dispatch_date'] : ($b['inward_date'] ?? '');
            $shortDate = $rawDate ? date('d/m/y', strtotime($rawDate)) : '-';
            $billLabel = ($b['inward_no'] ?? 'OB') . ' (' . $shortDate . ')';

            $cdText = '-';
            if ($isOB) {
                $cdText = 'OB';
            } elseif ($isAdvance) {
                $cdText = 'Advance';
            } elseif ($cdRev > 0) {
                $cdText = '+' . number_format($cdRev, 2) . ' (Rev)';
            } elseif ($cdApp > 0) {
                $pct = ((float)($b['eligible_4_cd'] ?? 0) > 0) ? '4%' : '2%';
                $cdText = '-' . number_format($cdApp, 2) . ' (' . $pct . ')';
            } elseif ($existCd > 0) {
                $cdText = $existCd . '% Given';
            }

            $sumNet += $netAmt;
            $sumPaid += $paidAmt;
            $sumCd += $cdApp;
            $sumRev += $cdRev;

            $pdf->Cell(12, 8, $i++, 1, 0, 'C');
            $pdf->Cell(43, 8, $billLabel, 1, 0, 'L');
            $pdf->Cell(32, 8, number_format($netAmt, 2), 1, 0, 'R');
            $pdf->Cell(30, 8, number_format($paidAmt, 2), 1, 0, 'R');
            $pdf->Cell(38, 8, $cdText, 1, 0, 'R');
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->Cell(35, 8, number_format($payable, 2), 1, 1, 'R');
            $pdf->SetFont('Arial', '', 9);
        }
    } else {
        $pdf->Cell(190, 8, 'No pending bills found.', 1, 1, 'C');
    }

    // Footer Total Row
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(241, 245, 249);
    $cdFoot = '-' . number_format($sumCd, 2) . ($sumRev > 0 ? ' / +' . number_format($sumRev, 2) : '');

    $pdf->Cell(55, 9, 'Grand Total', 1, 0, 'R', true);
    $pdf->Cell(32, 9, number_format($sumNet, 2), 1, 0, 'R', true);
    $pdf->Cell(30, 9, number_format($sumPaid, 2), 1, 0, 'R', true);
    $pdf->Cell(38, 9, $cdFoot, 1, 0, 'R', true);
    $pdf->SetFillColor(245, 158, 11);
    $pdf->Cell(35, 9, 'Rs. ' . number_format($net_payable, 2), 1, 1, 'R', true);

    $safeFileName = preg_replace('/[^a-zA-Z0-9_]/', '_', $stockist_name) . '_Outstanding.pdf';
    $pdf->Output('D', $safeFileName);
    exit;
}


}
?>