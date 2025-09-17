<?php
// Start the session to persist data.
session_start();

// Initialize the product list in the session if it doesn't exist.
if (!isset($_SESSION['products'])) {
    // This product has a URL
    $_SESSION['products'][] = [
        'id' => 1,
        'name' => 'Gaming Mouse',
        'description' => 'High-precision gaming mouse with customizable RGB.',
        'price' => 75.50,
        'category' => 'Electronics',
        'image_url' => 'https://via.placeholder.com/100'
    ];
    // This product does NOT have a URL to demonstrate the "No Image" feature
    $_SESSION['products'][] = [
        'id' => 2,
        'name' => 'Mechanical Keyboard',
        'description' => 'A durable keyboard with mechanical switches.',
        'price' => 120.00,
        'category' => 'Electronics',
        'image_url' => '' // Empty URL
    ];
}

// Load products from the session.
$products = &$_SESSION['products'];

// Initialize variables
$errors = [];
$submittedData = [];
$successMessage = '';
$edit_id = null;
$productToEdit = null;

// Handle success messages from session
if (isset($_SESSION['success_message'])) {
    $successMessage = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Handle Delete Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $idToDelete = $_POST['delete_id'];
    $productIndex = array_search($idToDelete, array_column($products, 'id'));
    
    if ($productIndex !== false) {
        array_splice($products, $productIndex, 1);
        $_SESSION['success_message'] = "Product deleted successfully!";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle Edit Request (Pre-populate form)
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $productIndex = array_search($edit_id, array_column($products, 'id'));
    if ($productIndex !== false) {
        $productToEdit = $products[$productIndex];
        $submittedData = $productToEdit;
    }
}

// Handle Add/Update Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_product'])) {
    $submittedData = $_POST;
    $edit_id = $_POST['edit_id'] ?? null;

    // Sanitize Inputs
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_STRING);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $image_url = filter_input(INPUT_POST, 'image_url', FILTER_SANITIZE_URL);

    // Validate Inputs
    if (empty($name)) $errors['name'] = "Product name is required.";
    if (empty($description)) $errors['description'] = "Description is required.";
    if ($price === false || $price <= 0) $errors['price'] = "Please enter a valid positive price.";
    if (empty($category)) $errors['category'] = "Please select a category.";

    // **MODIFICATION**: Validate Image URL only if the field is not empty
    if (!empty($image_url) && !filter_var($image_url, FILTER_VALIDATE_URL)) {
        $errors['image_url'] = "The URL format is not valid.";
    }

    // If there are no errors, process the data
    if (empty($errors)) {
        $productData = [
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'category' => $category,
            'image_url' => $image_url // Can be empty now
        ];

        if ($edit_id) { // Update operation
            $productIndex = array_search($edit_id, array_column($products, 'id'));
            if ($productIndex !== false) {
                $products[$productIndex] = array_merge($products[$productIndex], $productData);
                $_SESSION['success_message'] = "Product updated successfully!";
            }
        } else { // Add operation
            $newId = count($products) > 0 ? max(array_column($products, 'id')) + 1 : 1;
            $productData['id'] = $newId;
            $products[] = $productData;
            $_SESSION['success_message'] = "Product added successfully!";
        }
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Product Inventory Management</h1>
        
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors) && isset($_POST['submit_product'])): ?>
            <div class="alert alert-danger">Please fix the errors below.</div>
        <?php endif; ?>

        <div class="card mb-5">
            <div class="card-header"><h2>Product List</h2></div>
            <div class="card-body">
                <table class="table table-striped table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 10%;">Image</th>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Category</th>
                            <th style="width: 15%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                        <tr>
                            <td class="text-center">
                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" width="50" height="50" style="object-fit: cover;">
                                <?php else: ?>
                                    <span class="text-muted">No Image</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($product['id']) ?></td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td>$<?= number_format($product['price'], 2) ?></td>
                            <td><?= htmlspecialchars($product['category']) ?></td>
                            <td>
                                <a href="index.php?edit_id=<?= $product['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal" data-bs-id="<?= $product['id'] ?>">
                                    Delete
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><?= $edit_id ? 'Update Product' : 'Add a New Product' ?></h2>
            </div>
            <div class="card-body">
                <form action="index.php" method="POST" novalidate>
                    <input type="hidden" name="edit_id" value="<?= htmlspecialchars($edit_id ?? '') ?>">
                    
                    <div class="mb-3">
                        <label for="image_url" class="form-label">Image URL <span class="text-muted">(Optional)</span></label>
                        <input type="url" class="form-control <?= isset($errors['image_url']) ? 'is-invalid' : '' ?>" id="image_url" name="image_url" value="<?= htmlspecialchars($submittedData['image_url'] ?? '') ?>">
                        <?php if (isset($errors['image_url'])): ?><div class="invalid-feedback"><?= $errors['image_url'] ?></div><?php endif; ?>
                    </div>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Product Name</label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= htmlspecialchars($submittedData['name'] ?? '') ?>">
                        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= $errors['name'] ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" id="description" name="description" rows="3"><?= htmlspecialchars($submittedData['description'] ?? '') ?></textarea>
                        <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= $errors['description'] ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="price" class="form-label">Price</label>
                        <input type="number" step="0.01" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" id="price" name="price" value="<?= htmlspecialchars($submittedData['price'] ?? '') ?>">
                        <?php if (isset($errors['price'])): ?><div class="invalid-feedback"><?= $errors['price'] ?></div><?php endif; ?>
                    </div>
                     <div class="mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" id="category" name="category">
                            <option value="">-- Select a Category --</option>
                            <?php 
                                $categories = ['Electronics', 'Books', 'Clothing', 'Home Goods'];
                                foreach ($categories as $cat): 
                                    $selected = (isset($submittedData['category']) && $submittedData['category'] === $cat) ? 'selected' : '';
                            ?>
                            <option value="<?= $cat ?>" <?= $selected ?>><?= $cat ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?= $errors['category'] ?></div><?php endif; ?>
                    </div>
                    <button type="submit" name="submit_product" class="btn btn-primary"><?= $edit_id ? 'Update Product' : 'Add Product' ?></button>
                    <?php if ($edit_id): ?>
                        <a href="index.php" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete this product? This action cannot be undone.
                </div>
                <div class="modal-footer">
                    <form action="index.php" method="POST">
                        <input type="hidden" name="delete_id" id="deleteIdInput">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete Product</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const deleteModal = document.getElementById('deleteModal');
        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const productId = button.getAttribute('data-bs-id');
            const modalInput = deleteModal.querySelector('#deleteIdInput');
            modalInput.value = productId;
        });
    </script>
</body>
</html>