<?php
/**
 * ItemLedger.php  (Controller)
 * URL example: index.php?page=item_ledger&product_id=12&from=2026-04-01&to=2026-12-01
 */

include 'modals/report/item_ledger_mdl.php';

class ItemLedger
{
    private $model;

    public function __construct(mysqli $db)
    {
        $this->model = new ItemLedger_mdl($db);
    }

    public function index(): void
    {
        $products  = $this->model->getProducts();
        $stockists = $this->model->getStockists();

        $productId  = (int)($_GET['product_id'] ?? 0);
        $stockistId = (int)($_GET['stockist_id'] ?? 0);
        $from       = $this->validDate($_GET['from'] ?? '') ?: date('Y-04-01');
        $to         = $this->validDate($_GET['to'] ?? '')   ?: date('Y-m-d');

        $rows = [];
        $productName = '';
        $totalQty = 0;
        $totalAmt = 0.0;

        if ($productId > 0) {
            $productName = $this->model->getProductName($productId);
            $rows = $this->model->getItemSales($productId, $from, $to, $stockistId);
            foreach ($rows as $r) {
                $totalQty += (int)$r['qty'];
                $totalAmt += (float)$r['net_total'];
            }
        }

       
         include 'view/report/item_ledger.php';
    }

    private function validDate(string $d): string
    {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return ($dt && $dt->format('Y-m-d') === $d) ? $d : '';
    }
}