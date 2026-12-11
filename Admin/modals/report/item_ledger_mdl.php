<?php
/**
 * ItemLedger_mdl.php  (Model)
 * Item-wise sale ledger: which stockist an item was sold to, with bill no.
 *
 * ASSUMED SCHEMA (adjust the names marked [CHECK] if yours differ):
 *   stock_inward          : inward_id [CHECK], inward_no (bill no) [CHECK], inward_date,
 *                           stockist_id, grand_total
 *   stock_inward_details  : inward_id, product_id, batch_no [CHECK], qty, rate,
 *                           discount, taxable_amount, gst_amount, net_total
 *   stockists             : stockist_id [CHECK], stockist_name [CHECK]
 *   products              : product_id [CHECK], product_name [CHECK]
 */
class ItemLedger_mdl
{
    private $db; // mysqli

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    public function getProducts(): array
    {
        $rows = [];
        $res = $this->db->query("SELECT p_id, product_name FROM products ORDER BY product_name");
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function getStockists(): array
    {
        $rows = [];
        $res = $this->db->query("SELECT stockist_id, stockist_name FROM stockists ORDER BY stockist_name");
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }

    public function getProductName(int $productId): string
    {
        $stmt = $this->db->prepare("SELECT product_name FROM products WHERE p_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['product_name'] ?? '';
    }

    /**
     * Sales of one item to stockists, newest last, with bill no.
     */
     public function getItemSales(int $productId, string $from, string $to, int $stockistId = 0): array
    {
        $sql = "SELECT si.inward_date,
                       si.inward_no      AS bill_no,
                       st.stockist_name,
                       pb.batch_no as batchno,
                       sid.qty,
                       sid.rate,
                       sid.	discount_percent AS discount,
                       sid.amt AS taxable_amount,
                       sid.gst_amount,
                       sid.net_total
                FROM stock_inward_details sid
                JOIN stock_inward si ON si.inward_id = sid.inward_id
                JOIN stockists st    ON st.stockist_id = si.stockist_id
                LEFT JOIN product_batches pb ON pb.batch_id = sid.batch_no
                WHERE sid.p_id = ?
                  AND si.inward_date BETWEEN ? AND ?";
        $types  = "iss";
        $params = [$productId, $from, $to];

        if ($stockistId > 0) {
            $sql .= " AND si.stockist_id = ?";
            $types .= "i";
            $params[] = $stockistId;
        }
        $sql .= " ORDER BY si.inward_date ASC, si.inward_id ASC";
        echo $sql; // Debugging: print the SQL query
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        $rows = [];
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        return $rows;
    }
}