<?php
$pageTitle = 'My Pets';

// Ensure user is logged in
if (!$isLoggedIn) {
    header('Location: index.php?page=login');
    exit;
}

// Include required classes
require_once 'includes/Pet.php';
require_once 'includes/Vaccination.php';

$pet = new Pet();
$vaccination = new Vaccination();
$userId = $_SESSION['user_id'];

// Get action
$action = $_GET['action'] ?? 'list';
$petId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Handle different actions
switch ($action) {
    case 'add':
        $pageTitle = 'Add New Pet';
        break;
    case 'edit':
        $pageTitle = 'Edit Pet';
        $petData = $pet->getPetById($petId, $userId);
        if (!$petData) {
            $_SESSION['error_message'] = 'Pet not found.';
            header('Location: index.php?page=pets');
            exit;
        }
        break;
    case 'view':
        $petData = $pet->getPetById($petId, $userId);
        if (!$petData) {
            $_SESSION['error_message'] = 'Pet not found.';
            header('Location: index.php?page=pets');
            exit;
        }
        $petVaccinations = $vaccination->getPetVaccinations($petId, $userId);
        $pageTitle = $petData['name'] . ' - Pet Details';
        break;
    default:
        $userPets = $pet->getUserPets($userId);
        break;
}
?>

<?php if ($action === 'list'): ?>
<!-- Pet List View -->
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">My Pets</h1>
            <p class="page-subtitle">Manage your pet profiles and health information</p>
        </div>
        <a href="index.php?page=pets&action=add" class="btn btn-success">
            🐕 Add New Pet
        </a>
    </div>
</div>

<?php if (!empty($userPets)): ?>
<div class="row">
    <?php foreach ($userPets as $petData): ?>
    <div class="col-md-4 mb-4">
        <div class="pet-card">
            <?php if ($petData['photo_filename']): ?>
            <img src="assets/uploads/<?php echo htmlspecialchars($petData['photo_filename']); ?>" 
                 alt="<?php echo htmlspecialchars($petData['name']); ?>" class="pet-photo">
            <?php else: ?>
            <div class="pet-photo d-flex align-items-center justify-content-center">
                <span style="font-size: 4rem; color: white;">🐾</span>
            </div>
            <?php endif; ?>
            
            <div class="pet-info">
                <h3 class="pet-name"><?php echo htmlspecialchars($petData['name']); ?></h3>
                <div class="pet-details">
                    <div><strong><?php echo htmlspecialchars($petData['species']); ?></strong></div>
                    <?php if ($petData['breed']): ?>
                    <div class="text-muted"><?php echo htmlspecialchars($petData['breed']); ?></div>
                    <?php endif; ?>
                    <?php if ($petData['date_of_birth']): ?>
                    <div class="text-muted"><?php echo $pet->getPetAge($petData['date_of_birth']); ?> years old</div>
                    <?php endif; ?>
                    <?php if ($petData['gender'] !== 'unknown'): ?>
                    <div class="text-muted"><?php echo ucfirst($petData['gender']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="pet-actions mt-3">
                    <a href="index.php?page=pets&action=view&id=<?php echo $petData['id']; ?>" class="btn btn-primary btn-sm">View</a>
                    <a href="index.php?page=pets&action=edit&id=<?php echo $petData['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                    <a href="index.php?page=vaccinations&action=add&pet_id=<?php echo $petData['id']; ?>" class="btn btn-success btn-sm">Add Vaccination</a>
                    <form method="POST" action="includes/pet_handler.php" style="display: inline;" 
                          onsubmit="return confirm('Are you sure you want to delete this pet? This will also delete all vaccination records.');">
                        <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="pet_id" value="<?php echo $petData['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="card">
    <div class="card-body text-center">
        <h3>No Pets Yet</h3>
        <p class="text-muted">Start by adding your first pet to track their vaccination schedule.</p>
        <a href="index.php?page=pets&action=add" class="btn btn-success btn-lg">Add Your First Pet</a>
    </div>
</div>
<?php endif; ?>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Pet Form -->
<div class="page-header mb-4">
    <h1 class="page-title"><?php echo $action === 'add' ? 'Add New Pet' : 'Edit Pet'; ?></h1>
    <p class="page-subtitle"><?php echo $action === 'add' ? 'Add a new pet to your account' : 'Update pet information'; ?></p>
</div>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <form action="includes/pet_handler.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $auth->generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    <?php if ($action === 'edit'): ?>
                    <input type="hidden" name="pet_id" value="<?php echo $petData['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="name" class="form-label">Pet Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo $action === 'edit' ? htmlspecialchars($petData['name']) : ''; ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="species" class="form-label">Species *</label>
                                <select class="form-control form-select" id="species" name="species" required>
                                    <option value="">Select Species</option>
                                    <option value="Dog" <?php echo ($action === 'edit' && $petData['species'] === 'Dog') ? 'selected' : ''; ?>>Dog</option>
                                    <option value="Cat" <?php echo ($action === 'edit' && $petData['species'] === 'Cat') ? 'selected' : ''; ?>>Cat</option>
                                    <option value="Rabbit" <?php echo ($action === 'edit' && $petData['species'] === 'Rabbit') ? 'selected' : ''; ?>>Rabbit</option>
                                    <option value="Bird" <?php echo ($action === 'edit' && $petData['species'] === 'Bird') ? 'selected' : ''; ?>>Bird</option>
                                    <option value="Other" <?php echo ($action === 'edit' && !in_array($petData['species'], ['Dog', 'Cat', 'Rabbit', 'Bird'])) ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="breed" class="form-label">Breed</label>
                                <input type="text" class="form-control" id="breed" name="breed" 
                                       value="<?php echo $action === 'edit' ? htmlspecialchars($petData['breed']) : ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gender" class="form-label">Gender</label>
                                <select class="form-control form-select" id="gender" name="gender">
                                    <option value="unknown" <?php echo ($action === 'edit' && $petData['gender'] === 'unknown') ? 'selected' : ''; ?>>Unknown</option>
                                    <option value="male" <?php echo ($action === 'edit' && $petData['gender'] === 'male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo ($action === 'edit' && $petData['gender'] === 'female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="date_of_birth" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" 
                                       value="<?php echo $action === 'edit' ? $petData['date_of_birth'] : ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="weight" class="form-label">Weight (kg)</label>
                                <input type="number" step="0.1" class="form-control" id="weight" name="weight" 
                                       value="<?php echo $action === 'edit' ? $petData['weight'] : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="color" class="form-label">Color</label>
                                <input type="text" class="form-control" id="color" name="color" 
                                       value="<?php echo $action === 'edit' ? htmlspecialchars($petData['color']) : ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="microchip_number" class="form-label">Microchip Number</label>
                                <input type="text" class="form-control" id="microchip_number" name="microchip_number" 
                                       value="<?php echo $action === 'edit' ? htmlspecialchars($petData['microchip_number']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="photo" class="form-label">Pet Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/*">
                        <div class="form-text">Accepted formats: JPG, PNG, GIF. Max size: 5MB</div>
                        <?php if ($action === 'edit' && $petData['photo_filename']): ?>
                        <div class="mt-2">
                            <img src="assets/uploads/<?php echo htmlspecialchars($petData['photo_filename']); ?>" 
                                 alt="Current photo" style="max-width: 150px; height: auto; border-radius: 5px;">
                            <div class="form-check mt-2">
                                <input type="checkbox" class="form-check-input" id="remove_photo" name="remove_photo" value="1">
                                <label class="form-check-label" for="remove_photo">Remove current photo</label>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"><?php echo $action === 'edit' ? htmlspecialchars($petData['notes']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group text-center">
                        <button type="submit" class="btn btn-success btn-lg">
                            <?php echo $action === 'add' ? 'Add Pet' : 'Update Pet'; ?>
                        </button>
                        <a href="index.php?page=pets" class="btn btn-secondary btn-lg">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'view'): ?>
<!-- Pet Details View -->
<div class="page-header mb-4">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title"><?php echo htmlspecialchars($petData['name']); ?></h1>
            <p class="page-subtitle">Pet profile and vaccination history</p>
        </div>
        <div>
            <a href="index.php?page=pets&action=edit&id=<?php echo $petData['id']; ?>" class="btn btn-warning">Edit Pet</a>
            <a href="index.php?page=vaccinations&action=add&pet_id=<?php echo $petData['id']; ?>" class="btn btn-success">Add Vaccination</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Pet Information</h3>
            </div>
            <div class="card-body">
                <?php if ($petData['photo_filename']): ?>
                <div class="text-center mb-3">
                    <img src="assets/uploads/<?php echo htmlspecialchars($petData['photo_filename']); ?>" 
                         alt="<?php echo htmlspecialchars($petData['name']); ?>" 
                         style="max-width: 100%; height: 200px; object-fit: cover; border-radius: 10px;">
                </div>
                <?php endif; ?>
                
                <table class="table table-sm">
                    <tr>
                        <td><strong>Name:</strong></td>
                        <td><?php echo htmlspecialchars($petData['name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Species:</strong></td>
                        <td><?php echo htmlspecialchars($petData['species']); ?></td>
                    </tr>
                    <?php if ($petData['breed']): ?>
                    <tr>
                        <td><strong>Breed:</strong></td>
                        <td><?php echo htmlspecialchars($petData['breed']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td><strong>Gender:</strong></td>
                        <td><?php echo ucfirst($petData['gender']); ?></td>
                    </tr>
                    <?php if ($petData['date_of_birth']): ?>
                    <tr>
                        <td><strong>Age:</strong></td>
                        <td><?php echo $pet->getPetAge($petData['date_of_birth']); ?> years old</td>
                    </tr>
                    <tr>
                        <td><strong>Birth Date:</strong></td>
                        <td><?php echo date(DISPLAY_DATE_FORMAT, strtotime($petData['date_of_birth'])); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($petData['weight']): ?>
                    <tr>
                        <td><strong>Weight:</strong></td>
                        <td><?php echo $petData['weight']; ?> kg</td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($petData['color']): ?>
                    <tr>
                        <td><strong>Color:</strong></td>
                        <td><?php echo htmlspecialchars($petData['color']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <?php if ($petData['microchip_number']): ?>
                    <tr>
                        <td><strong>Microchip:</strong></td>
                        <td><?php echo htmlspecialchars($petData['microchip_number']); ?></td>
                    </tr>
                    <?php endif; ?>
                </table>
                
                <?php if ($petData['notes']): ?>
                <div class="mt-3">
                    <strong>Notes:</strong>
                    <p class="text-muted"><?php echo nl2br(htmlspecialchars($petData['notes'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Vaccination History</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($petVaccinations)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Vaccine</th>
                                <th>Date Given</th>
                                <th>Next Due</th>
                                <th>Veterinarian</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($petVaccinations as $vacc): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($vacc['vaccine_type_name'] ?: $vacc['vaccine_name']); ?></strong>
                                    <?php if ($vacc['batch_number']): ?>
                                    <br><small class="text-muted">Batch: <?php echo htmlspecialchars($vacc['batch_number']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date(DISPLAY_DATE_FORMAT, strtotime($vacc['date_administered'])); ?></td>
                                <td>
                                    <?php if ($vacc['next_due_date']): ?>
                                        <?php
                                        $dueDate = strtotime($vacc['next_due_date']);
                                        $today = strtotime('today');
                                        $class = '';
                                        if ($dueDate < $today) {
                                            $class = 'text-danger';
                                        } elseif ($dueDate <= strtotime('+7 days')) {
                                            $class = 'text-warning';
                                        }
                                        ?>
                                        <span class="<?php echo $class; ?>">
                                            <?php echo date(DISPLAY_DATE_FORMAT, $dueDate); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($vacc['veterinarian_name']): ?>
                                        <?php echo htmlspecialchars($vacc['veterinarian_name']); ?>
                                        <?php if ($vacc['veterinarian_clinic']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($vacc['veterinarian_clinic']); ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not specified</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?page=vaccinations&action=edit&id=<?php echo $vacc['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center">
                    <p class="text-muted">No vaccination records yet.</p>
                    <a href="index.php?page=vaccinations&action=add&pet_id=<?php echo $petData['id']; ?>" class="btn btn-success">Add First Vaccination</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-3">
    <a href="index.php?page=pets" class="btn btn-secondary">← Back to My Pets</a>
</div>

<?php endif; ?>

