<?php defined('GREENLEDGER') or exit; ?>
<h2 class="h4 mb-3">Dashboard</h2>

<div class="row">
    <?php
    $cards = [
        'total_plants'             => 'Plants in inventory',
        'plants_needing_attention' => 'Need attention or diseased',
        'pending_maintenance'      => 'Pending maintenance',
        'overdue_maintenance'      => 'Overdue maintenance',
    ];
    foreach ($cards as $key => $title) : ?>
        <div class="col-6 col-lg-3 mb-3">
            <div class="card card-body stat-card">
                <span class="stat-value" data-stat="<?= e($key) ?>">-</span>
                <span class="stat-label"><?= e($title) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<section class="card card-body mb-3" id="liveMonitor">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
        <h3 class="h5 mb-2">Real-Time Growth Monitor</h3>
        <small id="liveStatus" class="text-muted">Loading...</small>
    </div>

    <div class="form-group">
        <label for="livePlant">Plant</label>
        <select id="livePlant" class="form-control">
            <?php
            $plantList = isset($plantList) && is_array($plantList) ? $plantList : [];
            $selectedPlantId = isset($selectedPlantId) ? $selectedPlantId : null;
            foreach ($plantList as $plant) : ?>
                <option value="<?= e($plant['plant_id']) ?>"
                    <?= $plant['plant_id'] == $selectedPlantId ? 'selected' : '' ?>>
                    <?= e($plant['tag_code'] . ' - ' . $plant['common_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <p id="growthSummary" class="mb-2"></p>
    <canvas id="growthChart" height="280" role="img"
            aria-label="Line chart of plant height over time. The same values are in the table below."></canvas>

    <div class="row mt-3">
        <div class="col-lg-5">
            <h4 class="h6">Readings of the selected plant</h4>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Date</th><th>Height (cm)</th><th>Stem (cm)</th></tr></thead>
                    <tbody id="seriesBody"></tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-7">
            <h4 class="h6">Latest entries (all plants)</h4>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead><tr><th>Entered</th><th>Plant</th><th>Measured</th><th>Height (cm)</th><th>By</th></tr></thead>
                    <tbody id="recentBody"></tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($isAdmin)) : ?>
    <?php $staffActivity = isset($staffActivity) && is_array($staffActivity) ? $staffActivity : []; ?>
    <?php $staffEvents = isset($staffEvents) && is_array($staffEvents) ? $staffEvents : []; ?>
    <section class="card card-body mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <h3 class="h5 mb-2">Ground Staff Login &amp; Activity</h3>
            <small id="staffActivityStatus" class="text-muted">Live updates every 5 seconds</small>
        </div>
        <p class="text-muted">
            Activity times include the date and time. Existing scheduled and completed dates are unchanged.
        </p>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr><th>Activity time</th><th>Signed in at</th><th>Ground staff</th><th>Activity</th></tr>
                </thead>
                <tbody id="staffActivityBody">
                    <?php if (!$staffEvents) : ?>
                        <tr><td colspan="4" class="text-center text-muted">No staff activity recorded yet.</td></tr>
                    <?php else : ?>
                        <?php foreach ($staffEvents as $event) : ?>
                            <tr>
                                <td class="text-nowrap"><?= e($event['occurred_at']) ?></td>
                                <td class="text-nowrap"><?= e($event['login_at'] ?? 'Not recorded for this session') ?></td>
                                <td><?= e($event['actor_name']) ?></td>
                                <td><?= e($event['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php $studentLogins = isset($studentLogins) && is_array($studentLogins) ? $studentLogins : []; ?>
    <section class="card card-body mb-3">
        <h3 class="h5 mb-2">Student Login History</h3>
        <p class="text-muted">Recent student sign-ins, with the newest shown first.</p>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr><th>Login time</th><th>Student</th><th>Username</th></tr>
                </thead>
                <tbody>
                    <?php if (!$studentLogins) : ?>
                        <tr><td colspan="3" class="text-center text-muted">No student logins recorded yet.</td></tr>
                    <?php else : ?>
                        <?php foreach ($studentLogins as $login) : ?>
                            <tr>
                                <td class="text-nowrap"><?= e($login['login_at']) ?></td>
                                <td><?= e($login['actor_name']) ?></td>
                                <td><?= e($login['username']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card card-body mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
            <h3 class="h5 mb-2">Ground Staff Work</h3>
            <a class="btn btn-outline-success btn-sm mb-2" href="index.php?page=maintenance">
                Review maintenance
            </a>
        </div>
        <p class="text-muted">
            Review assigned tasks and their reported completion status.
        </p>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead>
                    <tr>
                        <th>Ground staff</th><th>Plant</th><th>Maintenance</th>
                        <th>Scheduled</th><th>Status</th><th>Completed</th><th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$staffActivity) : ?>
                        <tr><td colspan="7" class="text-center text-muted">No ground-staff tasks found.</td></tr>
                    <?php else : ?>
                        <?php foreach ($staffActivity as $row) : ?>
                            <tr>
                                <td><?= e($row['assigned_name']) ?></td>
                                <td><?= e($row['tag_code'] . ' - ' . $row['common_name']) ?></td>
                                <td><?= e($row['type_name']) ?></td>
                                <td class="text-nowrap"><?= e($row['scheduled_date']) ?></td>
                                <td>
                                    <?= e($row['status']) ?>
                                    <?php if ($row['is_overdue']) : ?>
                                        <span class="badge badge-danger">Overdue</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap"><?= e($row['completed_date']) ?></td>
                                <td><?= e($row['notes']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
