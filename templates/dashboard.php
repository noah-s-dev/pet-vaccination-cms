<?php
$pageTitle = 'Dashboard';

// Ensure user is logged in
if (!$isLoggedIn) {
    header('Location: index.php?page=login');
    exit;
}

// Include required classes
require_once 'includes/Pet.php';
require_once 'includes/Vaccination.php';
require_once 'includes/Reminder.php';

$pet = new Pet();
$vaccination = new Vaccination();
$reminder = new Reminder();

$userId = $_SESSION['user_id'];

// Get dashboard data
$petStats = $pet->getPetStats($userId);
$vaccinationStats = $vaccination->getVaccinationStats($userId);
$reminderStats = $reminder->getReminderStats($userId);

$recentVaccinations = $vaccination->getUserVaccinations($userId, 5);
$upcomingVaccinations = $reminder->getUpcomingVaccinations($userId, 7);
$overdueVaccinations = $reminder->getOverdueVaccinations($userId);
$userPets = $pet->getUserPets($userId);
?>

<div class="page-header mb-4">
    <h1 class="page-title">Dashboard</h1>
    <p class="page-subtitle">Welcome back, <?php echo htmlspecialchars($currentUser['first_name']); ?>! Here's an overview of your pets' health status.</p>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-number"><?php echo $petStats['total_pets']; ?></div>
        <div class="stat-label">Total Pets</div>
    </div>
    
    <div class="stat-card stat-success">
        <div class="stat-number"><?php echo $vaccinationStats['this_year']; ?></div>
        <div class="stat-label">Vaccinations This Year</div>
    </div>
    
    <div class="stat-card stat-warning">
        <div class="stat-number"><?php echo $reminderStats['due_this_week']; ?></div>
        <div class="stat-label">Due This Week</div>
    </div>
    
    <div class="stat-card stat-danger">
        <div class="stat-number"><?php echo $reminderStats['overdue']; ?></div>
        <div class="stat-label">Overdue</div>
    </div>
</div>

<div class="row">
    <!-- Alerts Section -->
    <div class="col-md-6">
        <?php if (!empty($overdueVaccinations)): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title text-danger">⚠️ Overdue Vaccinations</h3>
            </div>
            <div class="card-body">
                <?php foreach ($overdueVaccinations as $overdue): ?>
                <div class="alert alert-danger">
                    <strong><?php echo htmlspecialchars($overdue['pet_name']); ?></strong> - 
                    <?php echo htmlspecialchars($overdue['vaccine_type_name'] ?: $overdue['vaccine_name']); ?>
                    <br>
                    <small>Due: <?php echo date(DISPLAY_DATE_FORMAT, strtotime($overdue['next_due_date'])); ?> 
                    (<?php echo $overdue['days_overdue']; ?> days overdue)</small>
                </div>
                <?php endforeach; ?>
                <a href="index.php?page=reminders" class="btn btn-danger btn-sm">View All Reminders</a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($upcomingVaccinations)): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title text-warning">📅 Due This Week</h3>
            </div>
            <div class="card-body">
                <?php foreach ($upcomingVaccinations as $upcoming): ?>
                <div class="alert alert-warning">
                    <strong><?php echo htmlspecialchars($upcoming['pet_name']); ?></strong> - 
                    <?php echo htmlspecialchars($upcoming['vaccine_type_name'] ?: $upcoming['vaccine_name']); ?>
                    <br>
                    <small>Due: <?php echo date(DISPLAY_DATE_FORMAT, strtotime($upcoming['next_due_date'])); ?>
                    <?php if ($upcoming['days_until_due'] == 0): ?>
                        (Today!)
                    <?php elseif ($upcoming['days_until_due'] == 1): ?>
                        (Tomorrow)
                    <?php else: ?>
                        (in <?php echo $upcoming['days_until_due']; ?> days)
                    <?php endif; ?>
                    </small>
                </div>
                <?php endforeach; ?>
                <a href="index.php?page=vaccinations" class="btn btn-warning btn-sm">Schedule Vaccination</a>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (empty($overdueVaccinations) && empty($upcomingVaccinations)): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title text-success">✅ All Up to Date</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-success">
                    Great job! All your pets' vaccinations are up to date.
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Recent Activity -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Vaccinations</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($recentVaccinations)): ?>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Pet</th>
                                <th>Vaccine</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentVaccinations as $vaccination): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($vaccination['pet_name']); ?></td>
                                <td><?php echo htmlspecialchars($vaccination['vaccine_type_name'] ?: $vaccination['vaccine_name']); ?></td>
                                <td><?php echo date('M d', strtotime($vaccination['date_administered'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a href="index.php?page=vaccinations" class="btn btn-primary btn-sm">View All Vaccinations</a>
                <?php else: ?>
                <p class="text-muted">No vaccination records yet.</p>
                <a href="index.php?page=vaccinations" class="btn btn-primary btn-sm">Add First Vaccination</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card mt-4">
    <div class="card-header">
        <h3 class="card-title">Quick Actions</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-2">
                <a href="index.php?page=pets&action=add" class="btn btn-success w-100">
                    🐕 Add New Pet
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="index.php?page=vaccinations&action=add" class="btn btn-primary w-100">
                    💉 Log Vaccination
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="index.php?page=reminders" class="btn btn-warning w-100">
                    🔔 View Reminders
                </a>
            </div>
            <div class="col-md-3 mb-2">
                <a href="index.php?page=pets" class="btn btn-info w-100">
                    📋 Manage Pets
                </a>
            </div>
        </div>
    </div>
</div>

<!-- My Pets Overview -->
<?php if (!empty($userPets)): ?>
<div class="card mt-4">
    <div class="card-header">
        <h3 class="card-title">My Pets</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <?php foreach (array_slice($userPets, 0, 4) as $petData): ?>
            <div class="col-md-3 mb-3">
                <div class="pet-card">
                    <?php if ($petData['photo_filename']): ?>
                    <img src="assets/uploads/<?php echo htmlspecialchars($petData['photo_filename']); ?>" 
                         alt="<?php echo htmlspecialchars($petData['name']); ?>" class="pet-photo">
                    <?php else: ?>
                    <div class="pet-photo d-flex align-items-center justify-content-center">
                        <span style="font-size: 3rem; color: white;">🐾</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="pet-info">
                        <h4 class="pet-name"><?php echo htmlspecialchars($petData['name']); ?></h4>
                        <div class="pet-details">
                            <div><?php echo htmlspecialchars($petData['species']); ?></div>
                            <?php if ($petData['breed']): ?>
                            <div class="text-muted"><?php echo htmlspecialchars($petData['breed']); ?></div>
                            <?php endif; ?>
                            <?php if ($petData['date_of_birth']): ?>
                            <div class="text-muted"><?php echo $pet->getPetAge($petData['date_of_birth']); ?> years old</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (count($userPets) > 4): ?>
        <div class="text-center">
            <a href="index.php?page=pets" class="btn btn-primary">View All Pets (<?php echo count($userPets); ?>)</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<div class="card mt-4">
    <div class="card-body text-center">
        <h3>Welcome to <?php echo APP_NAME; ?>!</h3>
        <p class="text-muted">Get started by adding your first pet.</p>
        <a href="index.php?page=pets&action=add" class="btn btn-success btn-lg">Add Your First Pet</a>
    </div>
</div>
<?php endif; ?>

