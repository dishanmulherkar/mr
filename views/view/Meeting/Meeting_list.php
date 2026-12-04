<?php 
$pageTitle = "My Meetings";
include 'view/layout/header.php';
?>
<style>
    .status-badge { color:#fff !important; font-size:12px; padding:4px 10px; border-radius:12px; font-weight:600; display:inline-block; min-width:60px; text-align:center; }
    .badge-draft     { background:#ffc107; color:#212529 !important; }
    .badge-completed { background:#28a745; }
    .badge-cancelled { background:#dc3545; }

    .meeting-card { background:#fff; border:1px solid #e0e0e0; border-radius:8px; padding:15px; margin-bottom:15px; box-shadow:0 2px 4px rgba(0,0,0,.05); transition:transform .2s, box-shadow .2s; }
    .meeting-card:hover { transform:translateY(-2px); box-shadow:0 4px 8px rgba(0,0,0,.1); }
    .meeting-card.is-cancelled { opacity:.7; }
    .card-header-flex { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; border-bottom:1px solid #f0f0f0; padding-bottom:10px; }
    .card-date { color:#6c757d; font-size:14px; font-weight:500; }
    .card-stockist { font-weight:600; font-size:15px; margin-bottom:2px; }
    .card-sub { font-size:12px; color:#6c757d; }
    .card-body-flex { display:flex; justify-content:space-between; align-items:flex-end; margin-top:10px; }
    .card-amount-label { font-size:12px; color:#6c757d; margin-bottom:2px; }
    .card-amount { color:#28a745; font-weight:bold; font-size:1.25rem; margin:0; }
    .list-wrapper { min-height:250px; margin-top:20px; }
    .empty-state { text-align:center; padding:40px 20px; background:#f8f9fa; border-radius:8px; color:#6c757d; }
    .summary-strip { display:flex; gap:10px; margin-top:15px; }
    .summary-box { flex:1; background:#fff; border:1px solid #e0e0e0; border-radius:8px; padding:10px; text-align:center; }
    .summary-box small { display:block; color:#6c757d; font-size:11px; }
    .summary-box strong { font-size:1.05rem; }
</style>
<link rel="stylesheet" href="<?= BASE_URL ?>config/config/salesentry.css">

<div class="page-content">
    <!-- <div class="page-header d-flex justify-content-between align-items-center mb-3">
        <h3>My Meetings</h3>
    </div> -->

    <div class="filter-bar">
        <select id="status" class="filter-pill">
            <option value="">All Status</option>
            <option value="Draft">In Process</option>
            <option value="Completed">Settled</option>
            <option value="Cancelled">Cancelled</option>
        </select>

        <button class="btn-ok" id="btnSearch">Search</button>
        <button class="btn-ok" id="btnReset" style="background:#dc3545;">Reset</button>
    </div>

    <div class="summary-strip" id="summaryStrip" style="display:none;">
        <div class="summary-box"><small>Meetings</small><strong id="sumCount">0</strong></div>
        <div class="summary-box"><small>Settled Amount</small><strong class="text-success" id="sumAmount">₹0.00</strong></div>
    </div>

    <div class="list-wrapper">
        <div class="row" id="meetingList"></div>
    </div>
</div>

<script>const BASE_URL = "<?= BASE_URL ?>";</script>
<?php include 'view/layout/footer.php'; ?>

<script>
$(document).ready(function () {
    const STATUS_MAP = {
        'Draft':     { cls: 'badge-draft',     label: 'In Process' },
        'Completed': { cls: 'badge-completed', label: 'Finalized' },
        'Cancelled': { cls: 'badge-cancelled', label: 'Cancelled' }
    };

    const fmt = n => parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const stateBox = (icon, msg, cls = '') => `
        <div class="col-12"><div class="empty-state ${cls}">
            <i class="fa ${icon} fa-2x mb-2"></i><p class="mb-0">${msg}</p>
        </div></div>`;

    function loadMeetings() {
        $('#meetingList').html(stateBox('fa-spinner fa-spin', 'Loading meetings...'));

        $.ajax({
            type: 'GET',
            url: BASE_URL + 'meeting/get_mr_meeting_datas',
            dataType: 'json',
            data: {
                    status: $('#status').val()
                },
            success: function (res) {
                if (!res.success || !res.data.length) {
                    $('#summaryStrip').hide();
                    $('#meetingList').html(stateBox('fa-folder-open text-muted', res.msg || 'No meetings found.'));
                    return;
                }

                let cards = '', settledTotal = 0;

                res.data.forEach(item => {
                    const st = STATUS_MAP[item.status] || { cls: 'badge-draft', label: item.status };
                    if (item.status === 'Completed') settledTotal += parseFloat(item.final_amount || 0);

                    cards += `
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="meeting-card ${item.status === 'Cancelled' ? 'is-cancelled' : ''}">
                            <div class="card-header-flex">
                                <span class="card-date"><i class="fa fa-calendar-alt me-1"></i> ${item.meeting_date}</span>
                                <span class="status-badge ${st.cls}">${st.label}</span>
                            </div>
                            <div class="card-stockist"><i class="fa fa-store me-1 text-info"></i> ${item.stockist_name}</div>
                            <div class="card-sub">Meeting #${item.meeting_id} &bull; ${item.bill_count} bill(s)</div>
                            <div class="card-body-flex">
                                <div>
                                    <div class="card-amount-label">Settlement Amount</div>
                                    <div class="card-amount">₹${fmt(item.final_amount)}</div>
                                </div>
                                <a href="${BASE_URL}meeting/mr_view/${item.meeting_id}" class="btn btn-sm btn-info text-white">
                                    <i class="fa fa-eye"></i> View
                                </a>
                            </div>
                        </div>
                    </div>`;
                });

                $('#sumCount').text(res.data.length);
                $('#sumAmount').text('₹' + fmt(settledTotal));
                $('#summaryStrip').show();
                $('#meetingList').html(cards);
            },
            error: function () {
                $('#summaryStrip').hide();
                $('#meetingList').html(stateBox('fa-exclamation-triangle', 'Server error fetching data.', 'text-danger'));
            }
        });
    }

    $('#btnSearch').click(loadMeetings);
    $('#btnReset').click(function () {
    $('#status').val('');
            loadMeetings();
        });

    loadMeetings();
});
</script>