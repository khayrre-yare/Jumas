
<?php
$campusFilter = $campusId ? ' WHERE campus_id=?' : '';
$params = $campusId ? [$campusId] : [];

$total = (int) scalar(
    "SELECT COUNT(*) FROM assets" . $campusFilter,
    $params
);

$available = (int) scalar(
    "SELECT COUNT(*) FROM assets" .
    ($campusId
        ? " WHERE campus_id=? AND asset_status='available'"
        : " WHERE asset_status='available'"),
    $params
);

$assigned = (int) scalar(
    "SELECT COUNT(*) FROM assets" .
    ($campusId
        ? " WHERE campus_id=? AND asset_status='assigned'"
        : " WHERE asset_status='assigned'"),
    $params
);

$maint = (int) scalar(
    "SELECT COUNT(*) FROM assets" .
    ($campusId
        ? " WHERE campus_id=? AND asset_status='under_maintenance'"
        : " WHERE asset_status='under_maintenance'"),
    $params
);

$campusStats = rows("
    SELECT c.campus_name, COUNT(a.asset_id) total
    FROM campuses c
    LEFT JOIN assets a ON a.campus_id = c.campus_id
    GROUP BY c.campus_id
    ORDER BY total DESC
    LIMIT 6
");

$assignmentCount = (int) scalar("
    SELECT COUNT(*)
    FROM asset_assignments aa
    JOIN assets a ON a.asset_id = aa.asset_id
    WHERE aa.assignment_status='active'"
    . ($campusId ? ' AND a.campus_id=?' : ''),
    $params
);

$transferCount = (int) scalar("
    SELECT COUNT(*)
    FROM asset_transfers t
    JOIN assets a ON a.asset_id = t.asset_id
    WHERE t.transfer_status IN ('pending','approved')"
    . ($campusId ? ' AND a.campus_id=?' : ''),
    $params
);

$maintenanceCount = (int) scalar("
    SELECT COUNT(*)
    FROM maintenance_records m
    JOIN assets a ON a.asset_id = m.asset_id
    WHERE m.maintenance_status NOT IN ('completed','cancelled')"
    . ($campusId ? ' AND a.campus_id=?' : ''),
    $params
);

$recent = rows("
    SELECT l.*, CONCAT(u.first_name,' ',u.last_name) user_name
    FROM activity_logs l
    LEFT JOIN users u ON u.user_id=l.user_id
    ORDER BY l.created_at DESC
    LIMIT 7
");

$latest = rows("
    SELECT a.asset_code, a.asset_name, a.asset_status, c.campus_name
    FROM assets a
    JOIN campuses c ON c.campus_id=a.campus_id
    ORDER BY a.created_at DESC
    LIMIT 5
");

$statusOther = max(0, $total - $available - $assigned - $maint);
$campusMax = !empty($campusStats)
    ? max(1, max(array_map(fn($x) => (int)$x['total'], $campusStats)))
    : 1;
?>

<style>
/* =========================================
   JUMAS DASHBOARD DESIGN
========================================= */

.jumas-dashboard {
    --jd-blue: #263B91;
    --jd-blue-light: #EEF1FC;
    --jd-green: #16834A;
    --jd-green-light: #EAF6EF;
    --jd-gold: #B98B22;
    --jd-gold-light: #FBF5E7;
    --jd-navy: #24334D;
    --jd-text: #263247;
    --jd-muted: #8791A3;
    --jd-border: #E8EBF1;
    --jd-bg: #F7F8FC;

    display: flex;
    flex-direction: column;
    gap: 22px;
    color: var(--jd-text);
    width: 100%;
}

.jumas-dashboard * {
    box-sizing: border-box;
}

.jumas-dashboard a {
    text-decoration: none;
}

/* Statistics */

.jumas-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 17px;
}

.jumas-stat {
    position: relative;
    display: flex;
    align-items: center;
    gap: 15px;
    min-height: 126px;
    padding: 22px 20px;
    background: #fff;
    border: 1px solid var(--jd-border);
    border-radius: 15px;
    box-shadow: 0 3px 12px rgba(31, 45, 75, .035);
    transition: transform .2s ease, box-shadow .2s ease;
    overflow: hidden;
}

.jumas-stat:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 24px rgba(31, 45, 75, .075);
}

.jumas-stat::after {
    content: "";
    position: absolute;
    width: 85px;
    height: 85px;
    right: -35px;
    bottom: -43px;
    border-radius: 50%;
    background: var(--stat-soft);
}

.jumas-stat-icon {
    flex: 0 0 49px;
    width: 49px;
    height: 49px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: var(--stat-soft);
    color: var(--stat-color);
    font-size: 23px;
    font-weight: 700;
}

.jumas-stat-content {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.jumas-stat-label {
    font-size: 12px;
    font-weight: 600;
    color: #8490A2;
}

.jumas-stat-number {
    font-size: 30px;
    line-height: 1.15;
    font-weight: 750;
    letter-spacing: -1.2px;
    color: #202D43;
}

.jumas-stat-description {
    font-size: 11px;
    color: #9AA3B1;
    line-height: 1.4;
}

.stat-blue {
    --stat-color: var(--jd-blue);
    --stat-soft: var(--jd-blue-light);
}

.stat-green {
    --stat-color: var(--jd-green);
    --stat-soft: var(--jd-green-light);
}

.stat-gold {
    --stat-color: var(--jd-gold);
    --stat-soft: var(--jd-gold-light);
}

.stat-navy {
    --stat-color: var(--jd-navy);
    --stat-soft: #EDF0F6;
}

/* General panels */

.jumas-panel {
    background: #fff;
    border: 1px solid var(--jd-border);
    border-radius: 16px;
    box-shadow: 0 3px 12px rgba(31, 45, 75, .035);
    min-width: 0;
}

.jumas-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 21px 23px 17px;
}

.jumas-panel-title {
    margin: 0;
    font-size: 15px;
    font-weight: 750;
    color: #26344D;
    letter-spacing: -.2px;
}

.jumas-panel-subtitle {
    margin: 6px 0 0;
    font-size: 11.5px;
    line-height: 1.5;
    color: #98A1AF;
}

.jumas-panel-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--jd-blue);
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
    transition: gap .2s ease;
}

.jumas-panel-link:hover {
    gap: 10px;
}

/* Asset operations */

.jumas-operations {
    padding-bottom: 19px;
}

.jumas-operation-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 13px;
    padding: 0 22px;
}

.jumas-operation-card {
    min-width: 0;
    min-height: 91px;
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px 15px;
    border: 1px solid #E9ECF2;
    border-radius: 12px;
    background: #fff;
    transition: all .2s ease;
}

.jumas-operation-card:hover {
    border-color: #CDD5F2;
    background: #FAFBFF;
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(38, 59, 145, .06);
}

.jumas-operation-icon {
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: var(--operation-soft);
    color: var(--operation-color);
    font-size: 21px;
    font-weight: 700;
}

.jumas-operation-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.jumas-operation-name {
    font-size: 12.5px;
    font-weight: 750;
    color: #2C3951;
}

.jumas-operation-description {
    font-size: 10.5px;
    line-height: 1.5;
    color: #929BAA;
}

.jumas-operation-arrow {
    color: #A3ADBD;
    font-size: 19px;
    transition: transform .2s ease;
}

.jumas-operation-card:hover .jumas-operation-arrow {
    transform: translateX(4px);
    color: var(--jd-blue);
}

/* Middle dashboard grid */

.jumas-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 19px;
}

/* Campus chart */

.jumas-campus-content {
    padding: 0 23px 23px;
}

.jumas-campus-row {
    margin-top: 19px;
}

.jumas-campus-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 9px;
    font-size: 11.5px;
}

.jumas-campus-label span {
    color: #68758A;
    font-weight: 550;
}

.jumas-campus-label strong {
    color: #26344D;
    font-size: 12px;
}

.jumas-progress {
    height: 8px;
    border-radius: 20px;
    overflow: hidden;
    background: #F0F2F7;
}

.jumas-progress-fill {
    height: 100%;
    min-width: 0;
    border-radius: inherit;
    background: linear-gradient(90deg, #263B91, #6479D0);
    transition: width .5s ease;
}

/* Asset status */

.jumas-status-content {
    padding: 0 23px 22px;
}

.jumas-status-summary {
    display: flex;
    align-items: center;
    gap: 22px;
    padding: 7px 0 20px;
    border-bottom: 1px solid #F0F1F5;
}

.jumas-donut {
    position: relative;
    flex: 0 0 116px;
    width: 116px;
    height: 116px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: conic-gradient(
        #16834A 0%,
        #16834A <?= $total ? round($available / $total * 100, 2) : 0 ?>%,
        #263B91 <?= $total ? round($available / $total * 100, 2) : 0 ?>%,
        #263B91 <?= $total ? round(($available + $assigned) / $total * 100, 2) : 0 ?>%,
        #D5AE35 <?= $total ? round(($available + $assigned) / $total * 100, 2) : 0 ?>%,
        #D5AE35 <?= $total ? round(($available + $assigned + $maint) / $total * 100, 2) : 0 ?>%,
        #E9EDF4 <?= $total ? round(($available + $assigned + $maint) / $total * 100, 2) : 100 ?>%,
        #E9EDF4 100%
    );
}

.jumas-donut::before {
    content: "";
    position: absolute;
    inset: 12px;
    background: #fff;
    border-radius: 50%;
}

.jumas-donut-center {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
}

.jumas-donut-center strong {
    font-size: 24px;
    line-height: 1.1;
    color: #26344D;
}

.jumas-donut-center span {
    font-size: 9px;
    color: #929BAA;
}

.jumas-status-legend {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.jumas-legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    color: #788397;
}

.jumas-legend-dot {
    flex: 0 0 8px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
}

.jumas-legend-item strong {
    margin-left: auto;
    color: #2D3A51;
    font-size: 11.5px;
}

/* Activity and recent assets */

.jumas-bottom-grid {
    align-items: stretch;
}

.jumas-activity-list {
    padding: 0 22px 13px;
}

.jumas-activity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 0;
    border-bottom: 1px solid #F0F2F6;
}

.jumas-activity-item:last-child {
    border-bottom: 0;
}

.jumas-activity-icon {
    flex: 0 0 36px;
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: #F0F2FC;
    color: var(--jd-blue);
    font-size: 12px;
    font-weight: 750;
}

.jumas-activity-info {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.jumas-activity-info strong {
    font-size: 11.5px;
    color: #354158;
    font-weight: 700;
}

.jumas-activity-info small {
    font-size: 10.5px;
    line-height: 1.4;
    color: #98A1AF;
    overflow-wrap: anywhere;
}

.jumas-activity-time {
    flex: 0 0 auto;
    color: #9AA3B1;
    font-size: 10px;
    white-space: nowrap;
}

/* Recent assets table */

.jumas-table-wrap {
    width: 100%;
    overflow-x: auto;
    padding: 0 19px 17px;
}

.jumas-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.jumas-table thead th {
    padding: 12px 10px;
    background: #F7F8FB;
    color: #8A94A4;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.jumas-table thead th:first-child {
    border-radius: 8px 0 0 8px;
}

.jumas-table thead th:last-child {
    border-radius: 0 8px 8px 0;
}

.jumas-table tbody td {
    padding: 15px 10px;
    border-bottom: 1px solid #F0F2F6;
    color: #677489;
    font-size: 11px;
    white-space: nowrap;
}

.jumas-table tbody tr:last-child td {
    border-bottom: 0;
}

.jumas-asset-name {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.jumas-asset-name strong {
    color: #354158;
    font-size: 11.5px;
    font-weight: 700;
}

.jumas-asset-name small {
    color: #9AA3B1;
    font-size: 10px;
}

.jumas-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 9px;
    border-radius: 20px;
    background: #EAF6EF;
    color: #16834A;
    font-size: 9.5px;
    font-weight: 750;
    text-transform: capitalize;
}

.jumas-status-badge.assigned {
    background: #EEF1FC;
    color: #263B91;
}

.jumas-status-badge.under_maintenance {
    background: #FBF5E7;
    color: #A47A18;
}

.jumas-status-badge.retired,
.jumas-status-badge.disposed,
.jumas-status-badge.lost {
    background: #FCEEEE;
    color: #B54D4D;
}

/* Empty states */

.jumas-empty {
    margin: 0 22px 22px;
    min-height: 145px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 8px;
    padding: 20px;
    border: 1px dashed #DDE2EC;
    border-radius: 12px;
    background: #FAFBFD;
}

.jumas-empty-icon {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: #EEF1FC;
    color: var(--jd-blue);
    font-size: 19px;
}

.jumas-empty strong {
    font-size: 12px;
    color: #39465D;
}

.jumas-empty span {
    font-size: 10.5px;
    color: #929BAA;
}

.jumas-empty a {
    color: var(--jd-blue);
    font-size: 10.5px;
    font-weight: 700;
}

/* Responsive */

@media (max-width: 1100px) {
    .jumas-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .jumas-operation-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 760px) {
    .jumas-grid {
        grid-template-columns: 1fr;
    }

    .jumas-panel-header {
        padding: 18px 17px 15px;
    }

    .jumas-campus-content,
    .jumas-status-content {
        padding-left: 17px;
        padding-right: 17px;
    }

    .jumas-operation-grid {
        padding: 0 16px;
    }

    .jumas-activity-list {
        padding-left: 16px;
        padding-right: 16px;
    }
}

@media (max-width: 480px) {
    .jumas-dashboard {
        gap: 15px;
    }

    .jumas-stats {
        gap: 10px;
    }

    .jumas-stat {
        min-height: 105px;
        padding: 13px 11px;
        gap: 9px;
        border-radius: 12px;
    }

    .jumas-stat-icon {
        width: 36px;
        height: 36px;
        flex-basis: 36px;
        border-radius: 10px;
        font-size: 17px;
    }

    .jumas-stat-number {
        font-size: 24px;
    }

    .jumas-stat-label {
        font-size: 10.5px;
    }

    .jumas-stat-description {
        font-size: 9px;
    }

    .jumas-status-summary {
        gap: 15px;
    }

    .jumas-donut {
        flex-basis: 96px;
        width: 96px;
        height: 96px;
    }

    .jumas-activity-time {
        font-size: 9px;
    }
}
</style>

<div class="jumas-dashboard">

    <!-- STATISTICS -->
    <section class="jumas-stats">

        <div class="jumas-stat stat-blue">
            <div class="jumas-stat-icon">▣</div>
            <div class="jumas-stat-content">
                <span class="jumas-stat-label">Total Assets</span>
                <strong class="jumas-stat-number"><?= number_format($total) ?></strong>
                <small class="jumas-stat-description">Registered university assets</small>
            </div>
        </div>

        <div class="jumas-stat stat-green">
            <div class="jumas-stat-icon">✓</div>
            <div class="jumas-stat-content">
                <span class="jumas-stat-label">Available Assets</span>
                <strong class="jumas-stat-number"><?= number_format($available) ?></strong>
                <small class="jumas-stat-description">Ready to be assigned</small>
            </div>
        </div>

        <div class="jumas-stat stat-gold">
            <div class="jumas-stat-icon">⇄</div>
            <div class="jumas-stat-content">
                <span class="jumas-stat-label">Assigned Assets</span>
                <strong class="jumas-stat-number"><?= number_format($assigned) ?></strong>
                <small class="jumas-stat-description">Currently with employees</small>
            </div>
        </div>

        <div class="jumas-stat stat-navy">
            <div class="jumas-stat-icon">⚒</div>
            <div class="jumas-stat-content">
                <span class="jumas-stat-label">Under Maintenance</span>
                <strong class="jumas-stat-number"><?= number_format($maint) ?></strong>
                <small class="jumas-stat-description">Assets being serviced</small>
            </div>
        </div>

    </section>


    <!-- ASSET OPERATIONS -->
    <section class="jumas-panel jumas-operations">

        <div class="jumas-panel-header">
            <div>
                <h2 class="jumas-panel-title">Asset Operations</h2>
                <p class="jumas-panel-subtitle">
                    Manage the university's active asset workflows.
                </p>
            </div>
        </div>

        <div class="jumas-operation-grid">

            <a class="jumas-operation-card"
               href="index.php?page=operations&tab=assignments">

                <span class="jumas-operation-icon"
                      style="--operation-soft:#EEF1FC;--operation-color:#263B91">
                    ▤
                </span>

                <span class="jumas-operation-info">
                    <b class="jumas-operation-name">Assignments</b>
                    <small class="jumas-operation-description">
                        <?= number_format($assignmentCount) ?> active records · Issue and return assets
                    </small>
                </span>

                <span class="jumas-operation-arrow">→</span>
            </a>


            <a class="jumas-operation-card"
               href="index.php?page=operations&tab=transfers">

                <span class="jumas-operation-icon"
                      style="--operation-soft:#FBF5E7;--operation-color:#B98B22">
                    ⇄
                </span>

                <span class="jumas-operation-info">
                    <b class="jumas-operation-name">Transfers</b>
                    <small class="jumas-operation-description">
                        <?= number_format($transferCount) ?> open requests · Move assets between locations
                    </small>
                </span>

                <span class="jumas-operation-arrow">→</span>
            </a>


            <a class="jumas-operation-card"
               href="index.php?page=operations&tab=maintenance">

                <span class="jumas-operation-icon"
                      style="--operation-soft:#EEF0F6;--operation-color:#263B91">
                    ⚒
                </span>

                <span class="jumas-operation-info">
                    <b class="jumas-operation-name">Maintenance</b>
                    <small class="jumas-operation-description">
                        <?= number_format($maintenanceCount) ?> open jobs · Track repairs and servicing
                    </small>
                </span>

                <span class="jumas-operation-arrow">→</span>
            </a>

        </div>
    </section>


    <!-- CAMPUS AND STATUS -->
    <div class="jumas-grid">

        <!-- ASSETS BY CAMPUS -->
        <section class="jumas-panel">

            <div class="jumas-panel-header">
                <div>
                    <h2 class="jumas-panel-title">Assets by Campus</h2>
                    <p class="jumas-panel-subtitle">
                        Distribution across registered campuses.
                    </p>
                </div>
                <span style="color:#263B91;font-size:20px">▥</span>
            </div>

            <div class="jumas-campus-content">

                <?php if (!$campusStats): ?>

                    <div class="jumas-empty">
                        <span class="jumas-empty-icon">▥</span>
                        <strong>No campus data yet</strong>
                        <span>Add your university campuses under University Structure.</span>
                        <a href="index.php?page=structure">
                            Open University Structure →
                        </a>
                    </div>

                <?php else: ?>

                    <?php foreach ($campusStats as $x): ?>

                        <?php
                        $campusTotal = (int) $x['total'];
                        $percentage = round(($campusTotal / $campusMax) * 100);
                        ?>

                        <div class="jumas-campus-row">

                            <div class="jumas-campus-label">
                                <span><?= e($x['campus_name']) ?></span>
                                <strong><?= number_format($campusTotal) ?></strong>
                            </div>

                            <div class="jumas-progress">
                                <div class="jumas-progress-fill"
                                     style="width:<?= $percentage ?>%">
                                </div>
                            </div>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        </section>


        <!-- ASSET STATUS -->
        <section class="jumas-panel">

            <div class="jumas-panel-header">
                <div>
                    <h2 class="jumas-panel-title">Asset Status</h2>
                    <p class="jumas-panel-subtitle">
                        Current inventory distribution.
                    </p>
                </div>
                <span style="color:#263B91;font-size:20px">◉</span>
            </div>

            <div class="jumas-status-content">

                <div class="jumas-status-summary">

                    <div class="jumas-donut">
                        <div class="jumas-donut-center">
                            <strong><?= number_format($total) ?></strong>
                            <span>Total assets</span>
                        </div>
                    </div>

                    <div class="jumas-status-legend">

                        <div class="jumas-legend-item">
                            <span class="jumas-legend-dot" style="background:#16834A"></span>
                            <span>Available</span>
                            <strong><?= number_format($available) ?></strong>
                        </div>

                        <div class="jumas-legend-item">
                            <span class="jumas-legend-dot" style="background:#263B91"></span>
                            <span>Assigned</span>
                            <strong><?= number_format($assigned) ?></strong>
                        </div>

                        <div class="jumas-legend-item">
                            <span class="jumas-legend-dot" style="background:#D5AE35"></span>
                            <span>Maintenance</span>
                            <strong><?= number_format($maint) ?></strong>
                        </div>

                        <div class="jumas-legend-item">
                            <span class="jumas-legend-dot" style="background:#DDE2EC"></span>
                            <span>Other</span>
                            <strong><?= number_format($statusOther) ?></strong>
                        </div>

                    </div>

                </div>

                <p style="font-size:10px;color:#9AA3B1;margin:15px 0 0">
                    Distribution is calculated from the current asset records.
                </p>

            </div>
        </section>

    </div>


    <!-- ACTIVITY AND RECENT ASSETS -->
    <div class="jumas-grid jumas-bottom-grid">

        <!-- RECENT ACTIVITY -->
        <section class="jumas-panel">

            <div class="jumas-panel-header">
                <div>
                    <h2 class="jumas-panel-title">Recent Activity</h2>
                    <p class="jumas-panel-subtitle">
                        Latest actions recorded in JUMAS.
                    </p>
                </div>

                <a class="jumas-panel-link" href="index.php?page=reports">
                    View reports →
                </a>
            </div>

            <?php if (!$recent): ?>

                <div class="jumas-empty">
                    <span class="jumas-empty-icon">◷</span>
                    <strong>No activity recorded</strong>
                    <span>Actions will appear here as users work in the system.</span>
                </div>

            <?php else: ?>

                <div class="jumas-activity-list">

                    <?php foreach ($recent as $r): ?>

                        <?php
                        $moduleInitial = strtoupper(
                            substr((string)($r['module_name'] ?? 'A'), 0, 1)
                        );
                        ?>

                        <div class="jumas-activity-item">

                            <span class="jumas-activity-icon">
                                <?= e($moduleInitial) ?>
                            </span>

                            <div class="jumas-activity-info">

                                <strong>
                                    <?= e(ucfirst($r['action']) . ' · ' . $r['module_name']) ?>
                                </strong>

                                <small>
                                    <?= e($r['description'] ?? '') ?>
                                </small>

                            </div>

                            <time class="jumas-activity-time">
                                <?= e(date('M j, H:i', strtotime($r['created_at']))) ?>
                            </time>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>


        <!-- RECENTLY REGISTERED ASSETS -->
        <section class="jumas-panel">

            <div class="jumas-panel-header">
                <div>
                    <h2 class="jumas-panel-title">Recently Registered Assets</h2>
                    <p class="jumas-panel-subtitle">
                        Newest inventory records.
                    </p>
                </div>

                <a class="jumas-panel-link" href="index.php?page=assets">
                    View all →
                </a>
            </div>

            <?php if (!$latest): ?>

                <div class="jumas-empty">
                    <span class="jumas-empty-icon">▣</span>
                    <strong>Your asset register is empty</strong>
                    <span>Start by registering the university's first asset.</span>
                    <a href="index.php?page=assets">
                        Open assets →
                    </a>
                </div>

            <?php else: ?>

                <div class="jumas-table-wrap">

                    <table class="jumas-table">

                        <thead>
                            <tr>
                                <th>Asset</th>
                                <th>Campus</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($latest as $a): ?>

                                <tr>

                                    <td>
                                        <div class="jumas-asset-name">
                                            <strong><?= e($a['asset_name']) ?></strong>
                                            <small><?= e($a['asset_code']) ?></small>
                                        </div>
                                    </td>

                                    <td><?= e($a['campus_name']) ?></td>

                                    <td>
                                        <span class="jumas-status-badge <?= e($a['asset_status']) ?>">
                                            <?= e(str_replace('_', ' ', $a['asset_status'])) ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </div>

</div>
