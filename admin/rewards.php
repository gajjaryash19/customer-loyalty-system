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

?>

<?php ui_head("Manage Rewards"); ?>
<?php ui_nav("admin", "rewards"); ?>

<div class="page-head">
    <div>
        <h2>Manage Rewards</h2>
        <p class="page-sub">Create and configure customer loyalty rewards.</p>
    </div>
    <a href="add-reward.php" class="btn btn-primary">+ Add New Reward</a>
</div>

<div class="card">
    <?php if (count($rewards) > 0): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Points</th>
                        <th>Discount</th>
                        <th>Currency</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rewards as $reward): ?>
                        <tr>
                            <td><code>#<?php echo (int)$reward["id"]; ?></code></td>
                            <td><strong><?php echo htmlspecialchars($reward["name"], ENT_QUOTES, "UTF-8"); ?></strong></td>
                            <td class="muted"><?php echo htmlspecialchars($reward["description"] ?? "", ENT_QUOTES, "UTF-8"); ?></td>
                            <td><?php echo (int)$reward["points_required"]; ?> pts</td>
                            <td><?php echo htmlspecialchars($reward["discount_amount"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td><?php echo htmlspecialchars($reward["currency_code"], ENT_QUOTES, "UTF-8"); ?></td>
                            <td>
                                <span class="badge <?php echo $reward["status"] === "active" ? "badge-green" : "badge-muted"; ?>">
                                    <?php echo htmlspecialchars($reward["status"], ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit-reward.php?id=<?php echo (int)$reward["id"]; ?>" class="btn btn-outline btn-sm">Edit</a>
                                    <form method="POST" action="toggle-reward.php" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="id" value="<?php echo (int)$reward["id"]; ?>">
                                        <?php if ($reward["status"] === "active"): ?>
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
    <?php else: ?>
        <p class="muted" style="margin: 0;">No rewards have been added yet.</p>
    <?php endif; ?>
</div>

<?php ui_footer(); ?>