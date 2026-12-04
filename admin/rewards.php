<?php

require_once "../includes/auth.php";
require_role("admin");

require_once "../config/database.php";

// Fetch all rewards, including inactive ones.
$stmt = $pdo->query(
    "SELECT *
     FROM rewards
     ORDER BY id DESC"
);

$rewards = $stmt->fetchAll();

$totalCount = count($rewards);
$activeCount = 0;
$inactiveCount = 0;
$topDiscount = 0.0;
foreach ($rewards as $rw) {
    if ($rw["status"] === "active") {
        $activeCount++;
    } else {
        $inactiveCount++;
    }
    $d = (float)$rw["discount_amount"];
    if ($d > $topDiscount) {
        $topDiscount = $d;
    }
}

?>

<?php ui_head("Manage Rewards"); ?>
<?php ui_nav("admin", "rewards"); ?>

<div class="page-head">
    <div>
        <div class="page-kicker">Incentives</div>
        <h2>Rewards</h2>
        <p class="page-sub">Create and configure fixed INR discount vouchers and point thresholds.</p>
    </div>
    <div class="page-actions">
        <a href="add-reward.php" class="btn btn-primary">+ Add Reward</a>
    </div>
</div>

<div class="grid-3" style="margin-bottom: 1.25rem;">
    <div class="stat-card">
        <span class="stat-label">Total Rewards</span>
        <span class="stat-value"><?php echo $totalCount; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Active Rewards</span>
        <span class="stat-value accent"><?php echo $activeCount; ?></span>
    </div>
    <div class="stat-card">
        <span class="stat-label">Highest Discount</span>
        <span class="stat-value">INR <?php echo number_format($topDiscount, 2); ?></span>
    </div>
</div>

<div class="card" data-filter-scope>
    <div class="table-toolbar">
        <div class="search-box">
            <svg class="search-box-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="search" placeholder="Search rewards..." data-filter-input data-shortcut-search>
            <span class="search-kbd">/</span>
        </div>
        <div class="actions">
            <button type="button" class="chip active" data-filter-chip="all">All (<?php echo $totalCount; ?>)</button>
            <button type="button" class="chip" data-filter-chip="active">Active (<?php echo $activeCount; ?>)</button>
            <button type="button" class="chip" data-filter-chip="inactive">Inactive (<?php echo $inactiveCount; ?>)</button>
        </div>
    </div>

    <?php if ($totalCount > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Points</th>
                        <th>Discount</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rewards as $reward): ?>
                        <?php
                        $isActive = $reward["status"] === "active";
                        $rowText = strtolower($reward["id"] . " " . $reward["name"] . " " . ($reward["description"] ?? "") . " " . $reward["discount_amount"]);
                        ?>
                        <tr
                            data-filter-item
                            data-filter-status="<?php echo $isActive ? "active" : "inactive"; ?>"
                            data-filter-text="<?php echo htmlspecialchars($rowText, ENT_QUOTES, "UTF-8"); ?>"
                        >
                            <td><code>#<?php echo (int)$reward["id"]; ?></code></td>
                            <td><strong><?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td class="muted"><?php echo htmlspecialchars($reward["description"] ?? "—", ENT_QUOTES, "UTF-8"); ?></td>
                            <td><span class="badge badge-amber mono"><?php echo number_format((int)$reward["points_required"]); ?> pts</span></td>
                            <td class="tabular">
                                <strong><?php echo htmlspecialchars($reward["currency_code"], ENT_QUOTES, "UTF-8"); ?> <?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?></strong>
                            </td>
                            <td>
                                <span class="badge <?php echo $isActive ? "badge-green" : "badge-muted"; ?>">
                                    <span class="badge-dot" aria-hidden="true"></span>
                                    <?php echo htmlspecialchars($reward["status"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit-reward.php?id=<?php echo (int)$reward["id"]; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="toggle-reward.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$reward["id"]; ?>">
                                        <?php if ($isActive): ?>
                                            <input type="hidden" name="status" value="inactive">
                                            <button type="submit" class="btn btn-amber btn-sm">Deactivate</button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn btn-primary btn-sm">Activate</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="empty-state" data-filter-empty style="display: none;">
            <p>No rewards match your filter.</p>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>No rewards have been added yet.</p>
            <a href="add-reward.php" class="btn btn-primary btn-sm mt-2">Add First Reward</a>
        </div>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>
