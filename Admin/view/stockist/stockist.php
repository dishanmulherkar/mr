<?php 
$pageTitle = "Stockist";
include 'view/layout/header.php'; 
?>

<style>
        .detail        { display:flex; justify-content:flex-end; padding:6px; }
        .badge-active  { background:#28a745; color:#fff; padding:3px 10px; border-radius:4px; font-size:12px; }
        .badge-inactive{ background:#dc3545; color:#fff; padding:3px 10px; border-radius:4px; font-size:12px; }
        .thumb         { width:45px; height:45px; object-fit:cover; border-radius:5px; border:1px solid #ddd; }
        .preview-box   { margin-top:8px; }
        .preview-box img { width:80px; height:80px; object-fit:cover; border-radius:6px; border:1px solid #ccc; }

        .btn-downoload{
                float: right;
                margin-top: -30px;
            }
  .image-modal{
    display:none;
    position:fixed;
    z-index:9999;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.9);
}

.modal-content1{
    display:block;
    margin:auto;
    width:40% !important;
    height:auto !important;
    margin-top:30px;
}

.close-modal{
    position:absolute;
    top:15px;
    right:25px;
    color:#fff;
    font-size:40px;
    cursor:pointer;
}

#imgPreview{
    max-width:150px;
    cursor:pointer;
    border-radius:8px;
}


.detail {
    display: flex;
    justify-content: flex-end;
    padding: 6px;
}
.dt-search{
    float:right;
}
.btn-primary{
    margin-top: 1.5rem !important;
}
.dt-paging{
    float: right;
    margin-top: -20px;
}
    </style>

<div id="container">

                    <!-- Logout -->
                    <div class="detail">
                        <a href="<?= BASE_URL ?>login/logout">
                            <button type="button" class="btn btn-secondary btn-sm">Logout</button>
                        </a>
                    </div>
                    <hr style="margin-top:10px; margin-bottom:10px; border-top:1px solid #333;">

                    <!-- Flash Messages -->
                    <?php if(isset($_GET['success'])): ?>
                        <div class="alert alert-success">Stockist saved successfully!</div>
                    <?php endif; ?>
                    <?php if(isset($_GET['deleted'])): ?>
                        <div class="alert alert-info">Stockist deleted successfully!</div>
                    <?php endif; ?>
                    <?php if(isset($_GET['error'])): ?>
                        <div class="alert alert-danger">Something went wrong. Please try again.</div>
                    <?php endif; ?>
                    <?php if(isset($_GET['duplicate'])): ?>
                        <div class="alert alert-warning">Stockist name already exists!</div>
                    <?php endif; ?>

                    <h3><?php echo isset($ROW) ? 'Edit' : 'Add'; ?> Stockist</h3>

                    <!-- ==================  FORM  ================== -->
                    <form method="post" enctype="multipart/form-data"
                                    action="<?= isset($ROW)
                        ? BASE_URL.'stockist/update/'.$ROW['stockist_id']
                        : BASE_URL.'stockist/store'; ?>">


                        <!-- Preserve existing image on edit -->
                        <input type="hidden" name="existing_image"
                               value="<?php echo isset($ROW['stockist_image']) ? htmlspecialchars($ROW['stockist_image']) : ''; ?>">

                        <div class="container border px-3 py-3">
                            <div class="row">

                                <!-- Stockist Name -->
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Stockist Name</label>
                                        <input type="text" name="stockist_name" class="form-control"
                                            placeholder="Enter Stockist Name"
                                            value="<?php echo isset($ROW['stockist_name']) ? htmlspecialchars($ROW['stockist_name']) : ''; ?>"
                                            required>
                                    </div>
                                </div>

                                <!-- Mobile Number -->
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Mobile Number</label>
                                        <input type="text" name="number" class="form-control"
                                            placeholder="Enter Mobile Number"
                                            maxlength="10" pattern="[0-9]{10}"
                                            value="<?php echo isset($ROW['number']) ? htmlspecialchars($ROW['number']) : ''; ?>"
                                            >
                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" class="form-control" required>
                                            <option value="">Select Status</option>
                                            <option value="1" <?php if(isset($ROW['status']) && $ROW['status'] == 1) echo 'selected'; ?>>Active</option>
                                            <option value="0" <?php if(isset($ROW['status']) && $ROW['status'] == 0) echo 'selected'; ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                 <!-- Image Upload -->
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Stockist Image</label>
                                        <input type="file" name="stockist_image" class="form-control"
                                               accept="image/*" onchange="previewImage(this)">
                                        <div class="preview-box">
                                            <?php if(isset($ROW['stockist_image']) && !empty($ROW['stockist_image'])): ?>
                                                <img id="imgPreview"
                                                     src="<?= BASE_URL ?>uploads/stockist/<?php echo htmlspecialchars($ROW['stockist_image']); ?>"
                                                     onclick="openImage(this.src)"
                                                     alt="Current Image">
                                                <br><small class="text-muted">Upload new image to replace</small>
                                            <?php else: ?>
                                                <img id="imgPreview" src="#" alt="" style="display:none;">
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- State -->
                                
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Select State</label>
                                        <select name="state" id ="state_id" class="form-control" required>
                                            <option value="">Select State</option>
                                            <?php while($srow = mysqli_fetch_assoc($states)): ?>
                                                <option value="<?php echo htmlspecialchars($srow['state_id']); ?>"
                                                    <?php if(isset($ROW['state']) && $ROW['state'] == $srow['state_id']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($srow['state_name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>

                                <!-- District -->
                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label>District</label>
                                                <select name="district" id="district" class="form-control" required>
                                                    <option value="">Select District</option>
                                                    
                                                    <?php if(isset($districts) && $districts): ?>
                                                        <?php while($drow = mysqli_fetch_assoc($districts)): ?>
                                                            
                                                            <option value="<?= htmlspecialchars($drow['district_name']) ?>" 
                                                                <?= (isset($ROW['district']) && $ROW['district'] == $drow['district_name']) ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($drow['district_name']) ?>
                                                            </option>
                                                            
                                                        <?php endwhile; ?>
                                                    <?php endif; ?>
                                                    
                                                </select>
                                            </div>
                                        </div>

                                         <!-- Pincode -->
                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label>Pincode</label>
                                                <input type="text" name="pincode" class="form-control"
                                                    placeholder="Enter Pincode" maxlength="6"
                                                    value="<?php echo isset($ROW['pincode']) ? htmlspecialchars($ROW['pincode']) : ''; ?>">
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label class="fw-bold">Target (₹)</label>
                                                <input type="number" name="target" id="target" class="form-control" step="0.01" min="0" 
                                                    value="<?= htmlspecialchars($ROW['target'] ?? '0.00') ?>" placeholder="Enter target amount">
                                            </div>
                                        </div>

                                        <!-- GST No -->
                                    <div class="col-lg-3">
                                        <div class="form-group">
                                            <label>GST No</label>
                                            <input type="text" name="gst_no" class="form-control"
                                                placeholder="Enter GST Number" maxlength="15"
                                                value="<?php echo isset($ROW['gst_no']) ? htmlspecialchars($ROW['gst_no']) : ''; ?>">
                                        </div>
                                    </div>

                                    <!-- PAN No -->
                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label>PAN No</label>
                                                <input type="text"
                                                    name="pan_no"
                                                    class="form-control"
                                                    placeholder="Enter PAN Number"
                                                    maxlength="10"
                                                    style="text-transform:uppercase"
                                                    value="<?php echo isset($ROW['pan_no']) ? htmlspecialchars($ROW['pan_no']) : ''; ?>">
                                            </div>
                                        </div>

                                        <!-- Drug Licence No -->
                                        <div class="col-lg-3">
                                            <div class="form-group">
                                                <label>Drug Licence No</label>
                                                <input type="text"
                                                    name="dl_no"
                                                    class="form-control"
                                                    placeholder="Enter Drug Licence Number"
                                                    maxlength="50"
                                                    value="<?php echo isset($ROW['dl_no']) ? htmlspecialchars($ROW['dl_no']) : ''; ?>">
                                            </div>
                                        </div>

                                        <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Asm commission</label>
                                        <input type="number"
                                            name="Asm_com_rate"
                                            class="form-control"
                                            placeholder="Enter Asm commission"
                                            step="0.01"
                                            min="0"
                                            value="<?php echo isset($ROW['commission_rate']) ? $ROW['commission_rate'] : ''; ?>">
                                    </div>
                                </div>

                                    <!-- Dispatch To -->
                                    <div class="col-lg-3">
                                        <div class="form-group">
                                            <label>Dispatch To</label>
                                            <input type="text" name="dispatch_to" class="form-control"
                                                placeholder="Enter Dispatch Location"
                                                value="<?php echo isset($ROW['dispatch_to']) ? htmlspecialchars($ROW['dispatch_to']) : ''; ?>">
                                        </div>
                                    </div>

                                    <!-- Transport -->
                                    <div class="col-lg-3">
                                        <div class="form-group">
                                            <label>Transport</label>
                                            <input type="text" name="transport" class="form-control"
                                                placeholder="Enter Transport Name"
                                                value="<?php echo isset($ROW['transport']) ? htmlspecialchars($ROW['transport']) : ''; ?>">
                                        </div>
                                    </div>

                                    

                               

                                <!-- HQ Dropdown -->
                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Head Quarter</label>
                                        <select name="hq_id" id="hq_id" class="form-control select2" required>
                                            <option value="">Select Head Quarter</option>
                                            </select>
                                    </div>
                                </div>

                                <div class="col-lg-3">
                                    <div class="form-group">
                                        <label>Credit Days</label>
                                        <input type="number" name="credit_days" class="form-control"
                                            placeholder="Enter Credit Days"
                                            value="<?php echo isset($ROW['credit_days']) ? htmlspecialchars($ROW['credit_days']) : '30'; ?>"
                                            min="0">
                                    </div>
                                </div>

                                

                               

                                <!-- Address -->
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label>Address</label>
                                        <textarea name="address" rows="3" class="form-control"
                                            placeholder="Enter Address"><?php echo isset($ROW['address']) ? htmlspecialchars($ROW['address']) : ''; ?></textarea>
                                    </div>
                                </div>

                              <?php
                                    // Fallbacks in case $stockist is empty (e.g., when reusing the same form for Add)
                                    $opening_balance      = isset($ROW['opening_balance']) ? $ROW['opening_balance'] : '0.00';
                                    $opening_balance_type = isset($ROW['opening_balance_type']) ? $ROW['opening_balance_type'] : 'debt';
                                    $opening_balance_date = !empty($ROW['opening_balance_date']) ? $ROW['opening_balance_date'] : date('Y-m-d');
                                    ?>

                                    <div class="row">
                                        <div class="col-md-3">
                                            <label for="opening_balance">Opening Balance (₹)</label>
                                            <input type="number" 
                                                step="0.01" 
                                                min="0" 
                                                class="form-control" 
                                                name="opening_balance" 
                                                id="opening_balance" 
                                                value="<?= htmlspecialchars($opening_balance) ?>">
                                        </div>
                                        
                                        <div class="col-md-3">
                                            <label for="opening_balance_type">Balance Type</label>
                                            <select class="form-control" name="opening_balance_type" id="opening_balance_type">
                                                <option value="debt" <?= ($opening_balance_type === 'debt') ? 'selected' : '' ?>>
                                                    Debit (Stockist Owes Us / Outstanding)
                                                </option>
                                                <option value="credit" <?= ($opening_balance_type === 'credit') ? 'selected' : '' ?>>
                                                    Credit (Advance / We Owe Stockist)
                                                </option>
                                            </select>
                                        </div>
                                        
                                        <div class="col-md-3">
                                            <label for="opening_balance_date">As Of Date</label>
                                            <input type="date" 
                                                class="form-control" 
                                                name="opening_balance_date" 
                                                id="opening_balance_date" 
                                                value="<?= htmlspecialchars($opening_balance_date) ?>">
                                        </div>

                                       <div class="col-md-3">
                                            <label for="is_hand_delivery" class="form-label">Hand Delivery</label>
                                            <select class="form-select form-control" name="is_hand_delivery" id="is_hand_delivery">
                                                <option value="0" <?= (isset($ROW['is_hand_delivery']) && $ROW['is_hand_delivery'] == 0) ? 'selected' : '' ?>>No (2% CD)</option>
                                                <option value="1" <?= (isset($ROW['is_hand_delivery']) && $ROW['is_hand_delivery'] == 1) ? 'selected' : '' ?>>Yes (4% CD)</option>
                                            </select>
                                        </div>
                                    </div>

                            </div><!-- /row -->
                        </div><!-- /border -->

                        <!-- Buttons -->
                        <div class="row">
                            <div class="py-2 px-3">
                                <button type="submit" name="save" class="btn btn-success btn-sm" style="width:130px;">
                                    <?php echo isset($ROW) ? 'Update' : 'Save'; ?>
                                </button>
                                <?php if(isset($ROW)): ?>
                                    <a href="<?= BASE_URL ?>stockist" class="btn btn-secondary btn-sm ml-2" style="width:130px;">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </div>

                    </form>
                    <!-- ================  /FORM  ================ -->
                    <div class="mb-3">
                        <a href="<?= BASE_URL ?>stockist/downloadImages" class="btn btn-success btn-downoload">
                            <i class="fa fa-download"></i> Download Bulk Images
                        </a>
                    </div>
                    <!-- ================  TABLE  ================ -->
                   <div class="table_container table-responsive pt-4">
                        <table class="table table-striped table-bordered" id="stockistTable" style="width:100%">
                            <thead class="table-secondary">
                                <tr>
                                    <th class="text-center">Sr. No</th>
                                    <th class="text-center">Head Quarter</th>
                                    <th class="text-center">Stockist Name</th>
                                    <th class="text-center">O/B</th>
                                    <th class="text-center">Mobile</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">State</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $key = 1;
                                while($row = mysqli_fetch_assoc($list)):
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $key; ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['hq_name'] ?? '—'); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['stockist_name'] ?? ''); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['opening_balance'] ?? ''); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['number'] ?? ''); ?></td>
                                    <td class="text-center">
                                        <?php if($row['status'] == 1): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo htmlspecialchars($row['state_name'] ?? ''); ?></td>
                                    <td class="text-center">
                                        <a href="<?= BASE_URL ?>stockist/edit/<?php echo $row['stockist_id']; ?>"
                                        class="btn btn-warning btn-sm" title="Edit">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php $key++; endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <!-- ==============  /TABLE  ================ -->

                </div>

                <!-- image popup  -->
<div id="imageModal" class="image-modal">
    <span class="close-modal">&times;</span>
    <img class="modal-content1" id="modalImg">
</div>



                <?php 
// 3. Include the bottom layout and scripts
include 'view/layout/footer.php'; 
?>
                <script>

                         function openImage(src)
{
    console.log("clicked");
    document.getElementById('imageModal').style.display = 'block';
    document.getElementById('modalImg').src = src;
}

document.querySelector('.close-modal').onclick = function()
{
    document.getElementById('imageModal').style.display = 'none';
};

document.getElementById('imageModal').onclick = function(e)
{
    if(e.target === this)
    {
        this.style.display = 'none';
    }
};

$(document).ready(function(){


$('#stockistTable').DataTable({
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']], // Default sort by Sr. No
        columnDefs: [
            { orderable: false, targets: [-1] } // Disable sorting on the last column (Action)
        ],
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search stockists..."
        }
    });
       // 1. Function to Load Districts
    function loadDistrict(state_id, district_id = '') {
        $.ajax({
            url: '<?= BASE_URL ?>district/getDistricts',
            type: 'POST',
            data: { state_id: state_id, selected_district: district_id },
            success: function(response) {
                // STEP 1: Destroy Select2 FIRST (if it exists)
                if ($('#district').hasClass('select2-hidden-accessible')) {
                    $('#district').select2('destroy');
                }
                
                // STEP 2: Update the HTML SECOND
                $('#district').html(response);
                
                // STEP 3: Re-initialize THIRD
                $('#district').select2({ theme: 'bootstrap-5' });
            }
        });
    }

    // 2. Function to Load Head Quarters
    function loadHQ(state_id, hq_id = '') {
        console.log("Loading HQ for State ID: " + state_id);

        if (!state_id) {
            console.error("Error: state_id is empty!");
            return; 
        }

        $.ajax({
            url: '<?= BASE_URL ?>customer/getHQs', 
            type: 'POST',
            data: { state_id: state_id, selected_id: hq_id },
            success: function(response) {
                // STEP 1: Destroy Select2 FIRST
                if ($('#hq_id').hasClass('select2-hidden-accessible')) {
                    $('#hq_id').select2('destroy');
                }
                
                // STEP 2: Update the HTML SECOND
                $('#hq_id').html(response);
                
                // STEP 3: Re-initialize THIRD
                $('#hq_id').select2({ theme: 'bootstrap-5' });
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", error);
            }
        });
    }
    // 3. Trigger both on State change
    $('#state_id').change(function(){
        var state_id = $(this).val();
        loadDistrict(state_id);
        loadHQ(state_id);
    });

    // 4. Edit mode: Trigger only if state is already set
    var state_id = $('#state_id').val();
    
    // PHP variables from the server
    var district = "<?= isset($ROW['district']) ? $ROW['district'] : '' ?>";
    var hq_id    = "<?= isset($ROW['hq_id']) ? $ROW['hq_id'] : '' ?>";
    
    if(state_id != '') {
        loadDistrict(state_id, district);
        loadHQ(state_id, hq_id);
    }
    
    // Initialize Select2 on page load for any already-populated dropdowns
    $('.select2').select2({ theme: 'bootstrap-5' });


   
     // Live image preview
  function previewImage(input) {
    const preview = document.getElementById('imgPreview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(input.files[0]);
    }
}


});
                </script>
