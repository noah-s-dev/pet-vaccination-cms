<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Get user's pets and their upcoming vaccination reminders
$userId = $_SESSION['user_id'];
$db = new Database();

// Get upcoming reminders for user's pets
$query = "
    SELECT r.*, p.name as pet_name, p.species, vt.name as vaccine_name, vt.frequency_months
    FROM reminders r
    JOIN pets p ON r.pet_id = p.id
    JOIN vaccine_types vt ON r.vaccine_type_id = vt.id
    WHERE p.user_id = ? AND r.status = 'pending'
    ORDER BY r.reminder_date ASC
";
$reminders = $db->fetchAll($query, [$userId]);

// Get overdue reminders
$query = "
    SELECT r.*, p.name as pet_name, p.species, vt.name as vaccine_name, vt.frequency_months
    FROM reminders r
    JOIN pets p ON r.pet_id = p.id
    JOIN vaccine_types vt ON r.vaccine_type_id = vt.id
    WHERE p.user_id = ? AND r.status = 'pending' AND r.reminder_date < CURDATE()
    ORDER BY r.reminder_date ASC
";
$overdueReminders = $db->fetchAll($query, [$userId]);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h2><i class="fas fa-bell"></i> Vaccination Reminders</h2>
            <p class="text-muted">Stay on top of your pets' vaccination schedules</p>
        </div>
    </div>

    <!-- Overdue Reminders -->
    <?php if (!empty($overdueReminders)): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-warning">
                <h5><i class="fas fa-exclamation-triangle"></i> Overdue Vaccinations</h5>
                <p class="mb-0">The following vaccinations are overdue and should be scheduled immediately.</p>
            </div>
            
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0">Overdue Reminders</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Pet Name</th>
                                    <th>Species</th>
                                    <th>Vaccine</th>
                                    <th>Due Date</th>
                                    <th>Days Overdue</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($overdueReminders as $reminder): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($reminder['pet_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($reminder['species']) ?></td>
                                    <td><?= htmlspecialchars($reminder['vaccine_name']) ?></td>
                                    <td>
                                        <span class="text-danger">
                                            <?= date('M j, Y', strtotime($reminder['reminder_date'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-danger">
                                            <?= max(0, (strtotime('today') - strtotime($reminder['reminder_date'])) / 86400) ?> days
                                        </span>
                                    </td>
                                    <td>
                                        <a href="index.php?page=vaccinations&action=add&pet_id=<?= $reminder['pet_id'] ?>" 
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-plus"></i> Record Vaccination
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Upcoming Reminders -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Upcoming Reminders</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($reminders)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">All Caught Up!</h5>
                            <p class="text-muted">No upcoming vaccination reminders at this time.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Pet Name</th>
                                        <th>Species</th>
                                        <th>Vaccine</th>
                                        <th>Due Date</th>
                                        <th>Days Until Due</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reminders as $reminder): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($reminder['pet_name']) ?></strong></td>
                                        <td><?= htmlspecialchars($reminder['species']) ?></td>
                                        <td><?= htmlspecialchars($reminder['vaccine_name']) ?></td>
                                        <td>
                                            <?php
                                            $dueDate = strtotime($reminder['reminder_date']);
                                            $today = strtotime('today');
                                            $daysUntilDue = ($dueDate - $today) / 86400;
                                            
                                            if ($daysUntilDue <= 7) {
                                                echo '<span class="text-warning">' . date('M j, Y', $dueDate) . '</span>';
                                            } else {
                                                echo date('M j, Y', $dueDate);
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($daysUntilDue <= 0): ?>
                                                <span class="badge badge-danger">Overdue</span>
                                            <?php elseif ($daysUntilDue <= 7): ?>
                                                <span class="badge badge-warning"><?= $daysUntilDue ?> days</span>
                                            <?php else: ?>
                                                <span class="badge badge-info"><?= $daysUntilDue ?> days</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="index.php?page=vaccinations&action=add&pet_id=<?= $reminder['pet_id'] ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-plus"></i> Record Vaccination
                                            </a>
                                            <button class="btn btn-sm btn-outline-secondary" 
                                                    onclick="markReminderComplete(<?= $reminder['id'] ?>)">
                                                <i class="fas fa-check"></i> Mark Complete
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add New Reminder -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Add New Reminder</h6>
                </div>
                <div class="card-body">
                    <form action="index.php?page=reminders&action=add" method="POST">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="pet_id">Pet</label>
                                    <select class="form-control" id="pet_id" name="pet_id" required>
                                        <option value="">Select a pet</option>
                                        <?php
                                        $pets = $db->fetchAll("SELECT id, name, species FROM pets WHERE user_id = ?", [$userId]);
                                        foreach ($pets as $pet):
                                        ?>
                                        <option value="<?= $pet['id'] ?>">
                                            <?= htmlspecialchars($pet['name']) ?> (<?= htmlspecialchars($pet['species']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="vaccine_type_id">Vaccine Type</label>
                                    <select class="form-control" id="vaccine_type_id" name="vaccine_type_id" required>
                                        <option value="">Select vaccine type</option>
                                        <?php
                                        $vaccineTypes = $db->fetchAll("SELECT id, name, species FROM vaccine_types ORDER BY name");
                                        foreach ($vaccineTypes as $vaccine):
                                        ?>
                                        <option value="<?= $vaccine['id'] ?>">
                                            <?= htmlspecialchars($vaccine['name']) ?> (<?= htmlspecialchars($vaccine['species']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="reminder_date">Reminder Date</label>
                                    <input type="date" class="form-control" id="reminder_date" name="reminder_date" required>
                                </div>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Add Reminder
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function markReminderComplete(reminderId) {
    if (confirm('Mark this reminder as complete?')) {
        fetch('index.php?page=reminders&action=complete', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'reminder_id=' + reminderId
        })
        .then(response => response.text())
        .then(data => {
            location.reload();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating reminder status');
        });
    }
}

// Set default reminder date to today
document.getElementById('reminder_date').value = new Date().toISOString().split('T')[0];
</script>
