<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

$userId = $_SESSION['user_id'];
$db = new Database();
$action = $_GET['action'] ?? 'list';
$petId = $_GET['pet_id'] ?? null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $petId = $_POST['pet_id'];
        $vaccineTypeId = $_POST['vaccine_type_id'];
        $vaccineName = $_POST['vaccine_name'];
        $dateAdministered = $_POST['date_administered'];
        $nextDueDate = $_POST['next_due_date'];
        $veterinarianName = $_POST['veterinarian_name'];
        $veterinarianClinic = $_POST['veterinarian_clinic'];
        $batchNumber = $_POST['batch_number'];
        $notes = $_POST['notes'];

        // Insert vaccination record
        $query = "INSERT INTO vaccination_records (pet_id, vaccine_type_id, vaccine_name, date_administered, next_due_date, veterinarian_name, veterinarian_clinic, batch_number, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $result = $db->execute($query, [$petId, $vaccineTypeId, $vaccineName, $dateAdministered, $nextDueDate, $veterinarianName, $veterinarianClinic, $batchNumber, $notes]);

        if ($result) {
            // Update reminder status if exists
            $db->execute("UPDATE reminders SET status = 'completed' WHERE pet_id = ? AND vaccine_type_id = ? AND status = 'pending'", [$petId, $vaccineTypeId]);
            
            // Create next reminder
            $nextReminderDate = date('Y-m-d', strtotime($nextDueDate . ' - 30 days'));
            $db->execute("INSERT INTO reminders (pet_id, vaccine_type_id, reminder_date, status) VALUES (?, ?, ?, 'pending')", [$petId, $vaccineTypeId, $nextReminderDate]);
            
            header('Location: index.php?page=vaccinations&success=1');
            exit;
        }
    }
}

// Get user's pets
$pets = $db->fetchAll("SELECT id, name, species, breed FROM pets WHERE user_id = ? ORDER BY name", [$userId]);

// Get vaccine types
$vaccineTypes = $db->fetchAll("SELECT id, name, species, frequency_months FROM vaccine_types ORDER BY name");

// Get vaccination records for user's pets
$query = "
    SELECT vr.*, p.name as pet_name, p.species, vt.name as vaccine_type_name
    FROM vaccination_records vr
    JOIN pets p ON vr.pet_id = p.id
    LEFT JOIN vaccine_types vt ON vr.vaccine_type_id = vt.id
    WHERE p.user_id = ?
    ORDER BY vr.date_administered DESC
";
$vaccinations = $db->fetchAll($query, [$userId]);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h2><i class="fas fa-syringe"></i> Vaccination Records</h2>
            <p class="text-muted">Manage your pets' vaccination history and schedule</p>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="row">
        <div class="col-12">
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> Vaccination record added successfully!
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($action === 'add'): ?>
    <!-- Add New Vaccination Record -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Add New Vaccination Record</h6>
                </div>
                <div class="card-body">
                    <form action="index.php?page=vaccinations&action=add" method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="pet_id">Pet *</label>
                                    <select class="form-control" id="pet_id" name="pet_id" required>
                                        <option value="">Select a pet</option>
                                        <?php foreach ($pets as $pet): ?>
                                        <option value="<?= $pet['id'] ?>" <?= ($petId == $pet['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($pet['name']) ?> (<?= htmlspecialchars($pet['species']) ?> - <?= htmlspecialchars($pet['breed']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="vaccine_type_id">Vaccine Type</label>
                                    <select class="form-control" id="vaccine_type_id" name="vaccine_type_id">
                                        <option value="">Select vaccine type (optional)</option>
                                        <?php foreach ($vaccineTypes as $vaccine): ?>
                                        <option value="<?= $vaccine['id'] ?>">
                                            <?= htmlspecialchars($vaccine['name']) ?> (<?= htmlspecialchars($vaccine['species']) ?> - <?= $vaccine['frequency_months'] ?> months)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="vaccine_name">Vaccine Name *</label>
                                    <input type="text" class="form-control" id="vaccine_name" name="vaccine_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="date_administered">Date Administered *</label>
                                    <input type="date" class="form-control" id="date_administered" name="date_administered" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="next_due_date">Next Due Date *</label>
                                    <input type="date" class="form-control" id="next_due_date" name="next_due_date" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="batch_number">Batch Number</label>
                                    <input type="text" class="form-control" id="batch_number" name="batch_number" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="veterinarian_name">Veterinarian Name</label>
                                    <input type="text" class="form-control" id="veterinarian_name" name="veterinarian_name" placeholder="Optional">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="veterinarian_clinic">Clinic/Hospital</label>
                                    <input type="text" class="form-control" id="veterinarian_clinic" name="veterinarian_clinic" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-12">
                                <div class="form-group">
                                    <label for="notes">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Any additional notes about the vaccination"></textarea>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mt-3">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Vaccination Record
                                </button>
                                <a href="index.php?page=vaccinations" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <!-- Vaccination Records List -->
    <div class="row mb-3">
        <div class="col-12">
            <a href="index.php?page=vaccinations&action=add" class="btn btn-primary">
                <i class="fas fa-plus"></i> Add New Vaccination Record
            </a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">Vaccination History</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($vaccinations)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-clipboard-list text-muted" style="font-size: 3rem;"></i>
                            <h5 class="mt-3">No Vaccination Records</h5>
                            <p class="text-muted">Start by adding your first vaccination record.</p>
                            <a href="index.php?page=vaccinations&action=add" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Add First Record
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Pet</th>
                                        <th>Vaccine</th>
                                        <th>Date Administered</th>
                                        <th>Next Due</th>
                                        <th>Veterinarian</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vaccinations as $vaccination): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($vaccination['pet_name']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($vaccination['species']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($vaccination['vaccine_name']) ?>
                                            <?php if ($vaccination['vaccine_type_name']): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($vaccination['vaccine_type_name']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($vaccination['date_administered'])) ?></td>
                                        <td>
                                            <?php
                                            $nextDue = strtotime($vaccination['next_due_date']);
                                            $today = strtotime('today');
                                            $daysUntilDue = ($nextDue - $today) / 86400;
                                            
                                            if ($daysUntilDue <= 0) {
                                                echo '<span class="text-danger">' . date('M j, Y', $nextDue) . '</span>';
                                            } elseif ($daysUntilDue <= 30) {
                                                echo '<span class="text-warning">' . date('M j, Y', $nextDue) . '</span>';
                                            } else {
                                                echo date('M j, Y', $nextDue);
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($vaccination['veterinarian_name']): ?>
                                                <?= htmlspecialchars($vaccination['veterinarian_name']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($vaccination['veterinarian_clinic']) ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($daysUntilDue <= 0): ?>
                                                <span class="badge badge-danger">Overdue</span>
                                            <?php elseif ($daysUntilDue <= 30): ?>
                                                <span class="badge badge-warning">Due Soon</span>
                                            <?php else: ?>
                                                <span class="badge badge-success">Up to Date</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" onclick="viewVaccination(<?= $vaccination['id'] ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="editVaccination(<?= $vaccination['id'] ?>)">
                                                <i class="fas fa-edit"></i>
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
    <?php endif; ?>
</div>

<script>
// Set default dates
document.addEventListener('DOMContentLoaded', function() {
    const dateAdministered = document.getElementById('date_administered');
    const nextDueDate = document.getElementById('next_due_date');
    
    if (dateAdministered && nextDueDate) {
        // Set default date administered to today
        dateAdministered.value = new Date().toISOString().split('T')[0];
        
        // Set default next due date to 1 year from today
        const nextYear = new Date();
        nextYear.setFullYear(nextYear.getFullYear() + 1);
        nextDueDate.value = nextYear.toISOString().split('T')[0];
    }
});

function viewVaccination(id) {
    // TODO: Implement view functionality
    alert('View functionality coming soon!');
}

function editVaccination(id) {
    // TODO: Implement edit functionality
    alert('Edit functionality coming soon!');
}
</script>
