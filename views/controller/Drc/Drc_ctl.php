<?php

require_once 'modals/Drc/Drc_mdl.php';

class drc_settlement_ctl {
    private $con;
    private $model;

    public function __construct($con) {
        $this->con   = $con;
        $this->model = new Drc_settlement_model($this->con);
    }

    private function requireMr() {
        if (!isset($_SESSION['mr_id'])) {
            header('Location: index');
            exit;
        }
        return (int)$_SESSION['mr_id'];
    }

    // Default: DRC settlement page (balance + payment form)
    public function index($id = null) {
        $mr_id = $this->requireMr();

        $stockists      = $this->model->getStockists($mr_id);
        $wallet_balance = $this->model->getDrcWalletBalance($mr_id);
        $settlements    = $this->model->getSettlements($mr_id);

        $current_page = 'drc_settlement';
        include 'view/DRC/Drc_satlement.php';
    }

    // Show the settlement entry form
    public function entry($id = null) {
        $mr_id = $this->requireMr();

        $stockists      = $this->model->getStockists($mr_id);
        $wallet_balance = $this->model->getDrcWalletBalance($mr_id);

        $current_page = 'drc_settlement_entry';
        include 'view/drc_settlement/drc_settlement_entry.php';
    }

    // Handle form submission (settles immediately, no approval)
    public function save($id = null) {
        $mr_id = $this->requireMr();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "drc");
            exit;
        }

        // MR id always comes from session, never from POST
        $result = $this->model->submitSettlement($_POST, $mr_id);

        if ($result['success']) {
            $_SESSION['success_msg'] = $result['msg'];
        } else {
            $_SESSION['error_msg'] = $result['msg'];
        }
        header("Location: " . BASE_URL . "drc");
        exit;
    }

    // Settlement history list (with Reverse button)
    public function history($id = null) {
        $mr_id = $this->requireMr();

        $f_stockist = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
        $f_from     = $_GET['from_date'] ?? '';
        $f_to       = $_GET['to_date'] ?? '';

        $stockists      = $this->model->getStockists($mr_id);
        $wallet_balance = $this->model->getDrcWalletBalance($mr_id);
        $settlements    = $this->model->getSettlements($mr_id, $f_stockist, $f_from, $f_to);

        $current_page = 'drc_settlement_list';
        include 'view/DRC/Drc_list.php';
    }

    // Reverse a settlement
    public function reverse($id = null) {
        $mr_id = $this->requireMr();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . BASE_URL . "drc/history");
            exit;
        }

        $payment_id = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
        $result     = $this->model->reverseSettlement($payment_id, $mr_id);

        if ($result['success']) {
            $_SESSION['success_msg'] = $result['msg'];
        } else {
            $_SESSION['error_msg'] = $result['msg'];
        }
        header("Location: " . BASE_URL . "drc/history");
        exit;
    }

    // AJAX: filtered list
    public function fetch_list() {
        $mr_id = $this->requireMr();
        header('Content-Type: application/json');

        try {
            $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;
            $from_date   = $_GET['from_date'] ?? '';
            $to_date     = $_GET['to_date'] ?? '';

            $rows = $this->model->getSettlements($mr_id, $stockist_id, $from_date, $to_date);
            echo json_encode(['success' => true, 'settlements' => $rows]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'msg' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    // AJAX: DRC balance + stockist outstanding
    public function get_balance() {
        $mr_id = $this->requireMr();
        if (ob_get_length()) { ob_clean(); }
        header('Content-Type: application/json');

        $stockist_id = isset($_GET['stockist_id']) ? (int)$_GET['stockist_id'] : 0;

        echo json_encode([
            'success'        => true,
            'wallet_balance' => $this->model->getDrcWalletBalance($mr_id),
            'stockist_debt'  => $stockist_id > 0 ? $this->model->getStockistDebt($stockist_id) : 0,
        ]);
        exit;
    }

        public function get_customer()
    {
        header('Content-Type: application/json');
         $hq_id = $_SESSION['hq_id'];

        $mr_id = isset($_GET['mr_id']) ? intval($_GET['mr_id']) : 0;
        $type  = isset($_GET['type']) ? trim($_GET['type']) : '';

        echo json_encode(
            $this->model->getCustomer($hq_id, $type)
        );
    }

        public function drc_distr()
    {

        if (!isset($_SESSION['mr_id'])) {
            header('Location: index');
            exit;
        }

        $mr_id = $_SESSION['mr_id'];
        $wallet_balance = $this->model->getDrcDistriBalance($mr_id);
    

         include 'view/DRC/Drc_distribution.php';
    }


    public function drcDistribution()
{
    $mr_id = (int)$_SESSION['mr_id'];   // use whatever you already use

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        echo json_encode($this->model->createDrcDistribution(
            $mr_id,
            $_POST['customer_id'] ?? 0,
            $_POST['amount'] ?? 0
        ));
        return;
    }
$current_page = 'drc_distribution';
    // GET: show page with wallet balance
    $wallet_balance = $this->model->getDrcDistriBalance($mr_id);
    include 'view/DRC/Drc_distribution.php';
}

// Page
public function drcDistributionList()
{
    $mr_id = (int)$_SESSION['mr_id'];   // same as your other methods
    $current_page = 'drc_distribution_list';
    include 'view/DRC/Drc_distribution_list.php';
}

// AJAX data
public function drcDistributionData()
{
    header('Content-Type: application/json');
    $mr_id = (int)$_SESSION['mr_id'];

    echo json_encode($this->model->getDrcDistributionList(
        $mr_id,
        $_GET['from'] ?? '',
        $_GET['to'] ?? ''
    ));
}


}
?>