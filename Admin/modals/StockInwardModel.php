<?php

class StockInwardModel
{
    private $con;

    public function __construct($con)
    {
        $this->con = $con;
    }

    public function getProducts()
    {
        return mysqli_query($this->con,"
            SELECT p_id, product_name
            FROM products
            ORDER BY product_name ASC
        ");
    }

    public function getProductBatches()
    {
        $result = mysqli_query($this->con,"
            SELECT
                batch_id,
                product_id,
                batch_no,
                sale_rate as pts
            FROM product_batches
            WHERE status='1'
            ORDER BY batch_no ASC
        ");

        $batches = [];

        while($row = mysqli_fetch_assoc($result))
        {
            $batches[$row['product_id']][] = $row;
        }

        return $batches;
    }
    public function getHQ()
    {
        return mysqli_query($this->con,"
            SELECT m_id,hq_name
            FROM mr_users
            ORDER BY hq_name
        ");
    }
     public function getHqByState($state_id)
    {
        $state_id = intval($state_id);
        return mysqli_query($this->con, "
            SELECT m_id, hq_name 
            FROM mr_users 
            WHERE state = '$state_id' 
            AND status = 'Active' 
            ORDER BY hq_name ASC
        ");
    }

    public function getStates()
    {
        // Super Admin can see all states
        if ($_SESSION['admin_role'] == 'Super Admin') {

            return mysqli_query(
                $this->con,
                "SELECT *
                FROM state
                WHERE state_status = 1
                ORDER BY state_name"
            );
        }

        // Admin can see only assigned states
        $admin_id = (int)$_SESSION['admin_id'];

        return mysqli_query(
            $this->con,
            "SELECT
                s.*
            FROM state s
            INNER JOIN admin_state ast
                ON s.state_id = ast.state_id
            WHERE ast.admin_id = '$admin_id'
            AND s.state_status = 1
            ORDER BY s.state_name"
        );
    }

    public function getStockistsByHq($hq_id)
        {
            $hq_id = intval($hq_id);
            return mysqli_query($this->con, "
                SELECT stockist_id, stockist_name 
                FROM stockists
                WHERE hq_id = '$hq_id' 
                AND status = '1' 
                ORDER BY stockist_name ASC
            ");
        }

        public function getBatchNumbers()
        {
            $result = mysqli_query($this->con,"
                SELECT DISTINCT batch_no
                FROM product_batches
                WHERE status='1'
                ORDER BY batch_no ASC
            ");

            $batchNos = [];

            while($row = mysqli_fetch_assoc($result))
            {
                $batchNos[] = $row['batch_no'];
            }

            return $batchNos;
        }

        public function store($post)
        {
            $stockist_id = mysqli_real_escape_string($this->con,$post['stockist_id']);
            $inward_date = mysqli_real_escape_string($this->con,$post['inward_date']);
            $remarks     = mysqli_real_escape_string($this->con,$post['remarks']);
             $admin_id = isset($_SESSION['admin_id']) ? intval($_SESSION['admin_id']) : "NULL";

            mysqli_begin_transaction($this->con);

            try
            {
                $header = mysqli_query($this->con,"
                    INSERT INTO stock_inward
                    (
                        stockist_id,
                        inward_date,
                        remarks,
                        admin_id
                    )
                    VALUES
                    (
                        '$stockist_id',
                        '$inward_date',
                        '$remarks',
                        '$admin_id'
                    )
                ");

                if(!$header)
                {
                    throw new Exception(mysqli_error($this->con));
                }

                $inward_id = mysqli_insert_id($this->con);

                foreach($post['product'] as $key => $p_id)
                {
                    $p_id     = (int)$p_id;
                    $qty      = (int)$post['qty'][$key];
                    $batch_id = (int)$post['batch_id'][$key];

                    if($qty <= 0)
                    {
                        continue;
                    }

                    $rate_q = mysqli_query($this->con,"
                        SELECT  sale_rate as pts
                        FROM product_batches
                        WHERE batch_id='$batch_id'
                        AND product_id='$p_id'
                        LIMIT 1
                    ");

                    $rate = 0;

                    if(mysqli_num_rows($rate_q))
                    {
                        $rate = (float)mysqli_fetch_assoc($rate_q)['pts'];
                    }

                    mysqli_query($this->con,"
                        INSERT INTO stock_inward_details
                        (
                            inward_id,
                            p_id,
                            batch_id,
                            qty,
                            rate
                        )
                        VALUES
                        (
                            '$inward_id',
                            '$p_id',
                            '$batch_id',
                            '$qty',
                            '$rate'
                        )
                    ");

                    $amount = $qty * $rate;

                    mysqli_query($this->con,"
                        INSERT INTO stock_ledger
                        (
                            trans_date,
                            trans_datetime,
                            stockist_id,
                            p_id,
                            batch_id,
                            trans_type,
                            qty,
                            amount,
                            reference_id,
                            remarks,
                            admin_id
                        )
                        VALUES
                        (
                            '$inward_date',
                            NOW(),
                            '$stockist_id',
                            '$p_id',
                            '$batch_id',
                            'INWARD',
                            '$qty',
                            '$amount',
                            '$inward_id',
                            '$remarks',
                            '$admin_id'
                        )
                    ");

                    $stock = mysqli_query($this->con,"
                        SELECT id
                        FROM stockist_stock
                        WHERE stockist_id='$stockist_id'
                        AND p_id='$p_id'
                        AND batch_id='$batch_id'
                    ");

                    if(mysqli_num_rows($stock))
                    {
                        mysqli_query($this->con,"
                            UPDATE stockist_stock
                            SET current_qty=current_qty+$qty
                            WHERE stockist_id='$stockist_id'
                            AND p_id='$p_id'
                            AND batch_id='$batch_id'
                        ");
                    }
                    else
                    {
                        mysqli_query($this->con,"
                            INSERT INTO stockist_stock
                            (
                                stockist_id,
                                p_id,
                                batch_id,
                                opening_qty,
                                current_qty
                            )
                            VALUES
                            (
                                '$stockist_id',
                                '$p_id',
                                '$batch_id',
                                '$qty',
                                '$qty'
                            )
                        ");
                    }
                }

                mysqli_commit($this->con);

                return true;
            }
            catch(Exception $e)
            {
                mysqli_rollback($this->con);

                echo $e->getMessage();

                return false;
            }
        }
        
         // 1. Get Products only available in this Stockist's inventory
    public function getProductsByStockist($stockist_id)
    {
        $stockist_id = (int)$stockist_id;
        $query = mysqli_query($this->con, "
            SELECT p.p_id, p.product_name 
            FROM stock_ledger sl
            INNER JOIN products p ON sl.p_id = p.p_id
            WHERE sl.stockist_id = '$stockist_id' 
              AND sl.stockist_type = 'STOCKIST'
            GROUP BY sl.p_id
            HAVING (SUM(sl.qty_in) - SUM(sl.qty_out)) > 0
            ORDER BY p.product_name ASC
        ");

        $html = '<option value="">Select Product</option>';
        while ($row = mysqli_fetch_assoc($query)) {
            $html .= '<option value="'.$row['p_id'].'">'.$row['product_name'].'</option>';
        }
        return $html;
    }

    // 2. Get Batches only available for this Product in this Stockist's inventory
    public function getBatchesByStockistProduct($product_id, $stockist_id)
    {
        $product_id = (int)$product_id;
        $stockist_id = (int)$stockist_id;

        $query = mysqli_query($this->con, "
            SELECT pb.batch_id, pb.batch_no, pb.expiry_date, 
                   (SUM(sl.qty_in) - SUM(sl.qty_out)) as available_stock
            FROM stock_ledger sl
            INNER JOIN product_batches pb ON sl.batch_id = pb.batch_id
            WHERE sl.p_id = '$product_id' 
              AND sl.stockist_id = '$stockist_id' 
              AND sl.stockist_type = 'STOCKIST'
            GROUP BY sl.batch_id
            HAVING available_stock > 0
            ORDER BY pb.batch_no ASC
        ");

        $html = '<option value="">Select Batch</option>';
        while ($row = mysqli_fetch_assoc($query)) {
            // Optional: You can show the available stock inside the dropdown label for better UI
            $html .= '<option value="'.$row['batch_id'].'">'.$row['batch_no'].' (Stock: '.$row['available_stock'].')</option>';
        }
        return $html;
    }

    public function getCurrentStock($product_id, $batch_id, $stockist_id)
    {
        $product_id = (int)$product_id;
        $batch_id = (int)$batch_id;
        $stockist_id = (int)$stockist_id;

        $query = mysqli_query($this->con, "
            SELECT (SUM(qty_in) - SUM(qty_out)) as available_stock 
            FROM stock_ledger 
            WHERE p_id = '$product_id' 
            AND batch_id = '$batch_id' 
            AND stockist_id = '$stockist_id'
            AND stockist_type = 'STOCKIST'
        ");
        
        $result = mysqli_fetch_assoc($query);
        return $result['available_stock'] ?? 0;
    }


    public function saveOrUpdateBatch($data)
{
    $product_id  = (int)$data['product_id'];
    $batch       = mysqli_real_escape_string($this->con, $data['batch_no']);
    $rate        = (float)$data['rate'];
    $srate       = (float)$data['srate'];
    $tax         = (float)$data['tax'];
    $stax        = (float)$data['stax'];
    $mrp         = (float)$data['mrp'];
    $disc        = (float)$data['disc'];
    $expiry_date = !empty($data['expiry_date']) ? "'" . mysqli_real_escape_string($this->con, $data['expiry_date']) . "'" : "NULL";

    $actual_batch_id = 0;

    $check_batch = mysqli_query($this->con, "
        SELECT batch_id FROM product_batches 
        WHERE product_id = '$product_id' AND batch_no = '$batch' 
        LIMIT 1
    ");

    if (mysqli_num_rows($check_batch) > 0) {
        $row = mysqli_fetch_assoc($check_batch);
        $actual_batch_id = (int)$row['batch_id'];

        $update_batch = "
            UPDATE product_batches SET 
                purchase_rate = '$rate',
                purchase_tax  = '$tax',
                sale_rate     = '$srate',
                sale_tax      = '$stax',
                expiry_date   = $expiry_date,
                mrp           = '$mrp',
                disc          = '$disc',
                status        = 'Active'
            WHERE batch_id    = '$actual_batch_id'
        ";

        if (!mysqli_query($this->con, $update_batch)) {
            return [
                'status'  => 'error', 
                'message' => 'Failed to update product batches: ' . mysqli_error($this->con)
            ];
        }

        return [
            'status'   => 'success',
            'batch_id' => $actual_batch_id,
            'batch_no' => $batch,
            'action'   => 'updated'
        ];
    } else {
        $insert_batch = "
            INSERT INTO product_batches (
                product_id, batch_no, status, purchase_rate, purchase_tax, 
                sale_rate, sale_tax, expiry_date, mrp, disc
            ) VALUES (
                '$product_id', '$batch', 'Active', '$rate', '$tax', 
                '$srate', '$stax', $expiry_date, '$mrp', '$disc'
            )
        ";

        if (!mysqli_query($this->con, $insert_batch)) {
            return [
                'status'  => 'error', 
                'message' => 'Failed to insert product batches: ' . mysqli_error($this->con)
            ];
        }

        $actual_batch_id = mysqli_insert_id($this->con);

        return [
            'status'   => 'success',
            'batch_id' => $actual_batch_id,
            'batch_no' => $batch,
            'action'   => 'inserted'
        ];
    }
}
       
}