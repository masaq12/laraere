<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

// Function to handle image upload
function handleImageUpload($file, $old_image = null) {
    $upload_dir = '../uploads/products/';
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $old_image; // Keep old image if no new file uploaded
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        setError('File upload error. Please try again.');
        return false;
    }
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        setError('Invalid file type. Only JPEG, PNG, GIF, and WebP images are allowed.');
        return false;
    }
    
    // Validate file size
    if ($file['size'] > $max_size) {
        setError('File size exceeds 5MB limit.');
        return false;
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('product_') . '_' . time() . '.' . $extension;
    $filepath = $upload_dir . $filename;
    
    // Create directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Delete old image if it exists and is not the default
        if ($old_image && file_exists('../' . $old_image) && strpos($old_image, 'uploads/products/') !== false) {
            unlink('../' . $old_image);
        }
        
        return 'uploads/products/' . $filename;
    }
    
    setError('Failed to save uploaded file.');
    return false;
}

// Handle Add Product BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description']);
    $price = floatval($_POST['price']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $shipping_time = intval($_POST['shipping_time']);
    $category_id = intval($_POST['category']);
    $subcategory_id = !empty($_POST['subcategory']) ? intval($_POST['subcategory']) : null;
    
    // Handle image upload
    $image_path = handleImageUpload($_FILES['product_image']);
    
    if ($image_path === false) {
        // Error already set in handleImageUpload
        header('Location: products.php');
        exit;
    }
    
    if (empty($image_path)) {
        setError('Product image is required.');
        header('Location: products.php');
        exit;
    }
    
    $stmt = $db->prepare("
        INSERT INTO products (name, description, price, stock_quantity, category_id, subcategory_id, image_url, primary_image, shipping_time)
        VALUES (:name, :description, :price, :stock, :category_id, :subcategory_id, :image, :primary_image, :shipping_time)
    ");
    $stmt->execute([
        'name' => $name,
        'description' => $description,
        'price' => $price,
        'stock' => $stock_quantity,
        'shipping_time' => $shipping_time,
        'category_id' => $category_id,
        'subcategory_id' => $subcategory_id,
        'image' => $image_path,
        'primary_image' => $image_path
    ]);
    
    setSuccess('Product added successfully');
    header('Location: products.php');
    exit;
}

// Handle Edit Product BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_product') {
    $product_id = intval($_POST['product_id']);
    $name = sanitizeInput($_POST['name']);
    $description = sanitizeInput($_POST['description']);
    $price = floatval($_POST['price']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $shipping_time = intval($_POST['shipping_time']);
    $category_id = intval($_POST['category']);
    $subcategory_id = !empty($_POST['subcategory']) ? intval($_POST['subcategory']) : null;
    
    // Get current product image
    $stmt = $db->prepare("SELECT image_url FROM products WHERE id = :id");
    $stmt->execute(['id' => $product_id]);
    $current_product = $stmt->fetch();
    $old_image = $current_product['image_url'];
    
    // Handle image upload (will return old image if no new file)
    $image_path = handleImageUpload($_FILES['product_image'], $old_image);
    
    if ($image_path === false) {
        // Error already set in handleImageUpload
        header('Location: products.php');
        exit;
    }
    
    $stmt = $db->prepare("
        UPDATE products 
        SET name = :name, description = :description, price = :price, 
            stock_quantity = :stock, category_id = :category_id, subcategory_id = :subcategory_id, 
            image_url = :image, primary_image = :primary_image, shipping_time = :shipping_time
        WHERE id = :id
    ");
    $stmt->execute([
        'name' => $name,
        'description' => $description,
        'price' => $price,
        'stock' => $stock_quantity,
        'shipping_time' => $shipping_time,
        'category_id' => $category_id,
        'subcategory_id' => $subcategory_id,
        'image' => $image_path,
        'primary_image' => $image_path,
        'id' => $product_id
    ]);
    
    setSuccess('Product updated successfully');
    header('Location: products.php');
    exit;
}

// Handle Update Status
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    $new_status = $_GET['status'];
    
    $stmt = $db->prepare("UPDATE products SET status = :status WHERE id = :id");
    $stmt->execute(['status' => $new_status, 'id' => $product_id]);
    
    setSuccess('Product status updated');
    header('Location: products.php');
    exit;
}

// Handle Delete Product
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $product_id = intval($_GET['id']);
    
    // Check if product has orders
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_name IN (SELECT name FROM products WHERE id = :id)");
    $stmt->execute(['id' => $product_id]);
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        setError('Cannot delete product. It has associated orders. Set status to inactive instead.');
    } else {
        // Get product image to delete
        $stmt = $db->prepare("SELECT image_url FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $product = $stmt->fetch();
        
        // Delete the product
        $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        
        // Delete image file if it exists
        if ($product && !empty($product['image_url']) && file_exists('../' . $product['image_url']) && strpos($product['image_url'], 'uploads/products/') !== false) {
            unlink('../' . $product['image_url']);
        }
        
        setSuccess('Product deleted successfully');
    }
    
    header('Location: products.php');
    exit;
}

// Fetch products
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT * FROM products WHERE 1=1";
$params = [];

if (!empty($category_filter)) {
    $query .= " AND (category_id = :category OR category = :category_name)";
    $params['category'] = $category_filter;
    $params['category_name'] = $category_filter;
}

if (!empty($status_filter)) {
    $query .= " AND status = :status";
    $params['status'] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get parent categories and their subcategories
$stmt = $db->query("SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY display_order, name");
$parent_categories = $stmt->fetchAll();

// Get all categories with parent info for the filter dropdown
$stmt = $db->query("SELECT id, name, parent_id FROM categories ORDER BY parent_id IS NULL DESC, display_order, name");
$all_categories = $stmt->fetchAll();

// Build hierarchical category structure
$categories_hierarchy = [];
foreach ($parent_categories as $parent) {
    $stmt = $db->prepare("SELECT id, name FROM categories WHERE parent_id = :parent_id ORDER BY display_order, name");
    $stmt->execute(['parent_id' => $parent['id']]);
    $subcategories = $stmt->fetchAll();
    $categories_hierarchy[$parent['id']] = [
        'parent' => $parent,
        'subcategories' => $subcategories
    ];
}

// NOW include header and sidebar
$pageTitle = 'Products Management';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">Products</h2>
        <p style="color: #6b7280; font-size: 14px;">Manage store inventory and pricing</p>
    </div>
    <button onclick="document.getElementById('addProductModal').style.display='flex'" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Product
    </button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 16px; align-items: end;">
            <div class="form-group" style="width: 200px; margin: 0;">
                <label class="form-label">Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($all_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                            <?= !empty($cat['parent_id']) ? '&nbsp;&nbsp;&nbsp;↳ ' : '' ?><?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="width: 200px; margin: 0;">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    <option value="out_of_stock" <?= $status_filter === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
            <?php if (!empty($category_filter) || !empty($status_filter)): ?>
                <a href="products.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box"></i>
                <h3>No products found</h3>
                <p>Add your first product to get started</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Shipping Time</th>
                            <th>Status</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="../<?= htmlspecialchars($product['image_url']) ?>" 
                                             style="width: 60px; height: 60px; border-radius: 8px; object-fit: cover;"
                                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23ddd%22 width=%22100%22 height=%22100%22/%3E%3Ctext fill=%22%23999%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3ENo Image%3C/text%3E%3C/svg%3E'">
                                        <div>
                                            <div style="font-weight: 600; margin-bottom: 4px;">
                                                <?= htmlspecialchars($product['name']) ?>
                                            </div>
                                            <div style="font-size: 13px; color: #6b7280;">
                                                <?= htmlspecialchars(substr($product['description'], 0, 50)) ?>...
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    // Get category name
                                    $cat_stmt = $db->prepare("SELECT name FROM categories WHERE id = :id");
                                    $cat_stmt->execute(['id' => $product['category_id']]);
                                    $cat_name = $cat_stmt->fetch();
                                    ?>
                                    <span class="badge badge-info">
                                        <?= htmlspecialchars($cat_name['name'] ?? 'Uncategorized') ?>
                                    </span>
                                </td>
                                <td style="font-weight: 600; font-size: 16px; color: #4f46e5;">
                                    <?= formatCurrency($product['price']) ?>
                                </td>
                                <td>
                                    <?php
                                    $stockColor = '#059669';
                                    if ($product['stock_quantity'] < 10) $stockColor = '#f59e0b';
                                    if ($product['stock_quantity'] == 0) $stockColor = '#ef4444';
                                    ?>
                                    <div style="font-weight: 600; color: <?= $stockColor ?>;">
                                        <?= $product['stock_quantity'] ?> units
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; ">
                                        <?= $product['shipping_time'] ?> days
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $statusBadge = 'badge-success';
                                    if ($product['status'] === 'inactive') $statusBadge = 'badge-warning';
                                    if ($product['status'] === 'out_of_stock') $statusBadge = 'badge-danger';
                                    ?>
                                    <span class="badge <?= $statusBadge ?>">
                                        <?= htmlspecialchars($product['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px; justify-content: center;">
                                        <button onclick='openEditModal(<?= json_encode($product) ?>)' class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <?php if ($product['status'] === 'active'): ?>
                                            <a href="?action=update_status&id=<?= $product['id'] ?>&status=inactive" class="btn btn-sm btn-secondary" title="Deactivate" onclick="return confirm('Deactivate this product?')">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=update_status&id=<?= $product['id'] ?>&status=active" class="btn btn-sm btn-success" title="Activate" onclick="return confirm('Activate this product?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?action=delete&id=<?= $product['id'] ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure you want to delete this product? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Product Modal -->
<div id="addProductModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; overflow-y: auto;">
    <div style="max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Add New Product</h3>
            <button onclick="closeAddModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" enctype="multipart/form-data" style="padding: 24px;" id="addProductForm">
            <input type="hidden" name="action" value="add_product">
            
            <div class="form-group">
                <label class="form-label">Product Name *</label>
                <input type="text" name="name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description *</label>
                <textarea name="description" class="form-control" rows="3" required></textarea>
            </div>

             <div class="form-group">
                <label class="form-label">Shipping Time (No.of.Days) *</label>
                <input type="number" name="shipping_time" class="form-control" min="0" value="0" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Price *</label>
                    <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Stock Quantity *</label>
                    <input type="number" name="stock_quantity" class="form-control" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Category *</label>
                <select name="category" class="form-control" id="add_category_select" required onchange="updateSubcategoryDropdown('add')">
                    <option value="">Select Category</option>
                    <?php foreach ($parent_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="add_subcategory_group" style="display: none;">
                <label class="form-label">Subcategory (Optional)</label>
                <select name="subcategory" class="form-control" id="add_subcategory_select">
                    <option value="">No Subcategory</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Product Image *</label>
                <input type="file" name="product_image" id="add_product_image" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" required onchange="previewAddImage(event)">
                <small style="color: #6b7280; font-size: 12px; margin-top: 4px; display: block;">
                    <i class="fas fa-info-circle"></i> Accepted formats: JPEG, PNG, GIF, WebP (Max 5MB)
                </small>
            </div>

            <!-- Image Preview -->
            <div id="add_image_preview_container" style="display: none; margin-top: 12px;">
                <img id="add_image_preview" src="" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #e5e7eb;">
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="closeAddModal()" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Product Modal -->
<div id="editProductModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; overflow-y: auto;">
    <div style="max-width: 600px; margin: 40px auto; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Edit Product</h3>
            <button onclick="closeEditModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" enctype="multipart/form-data" style="padding: 24px;" id="editProductForm">
            <input type="hidden" name="action" value="edit_product">
            <input type="hidden" name="product_id" id="edit_product_id">
            
            <div class="form-group">
                <label class="form-label">Product Name *</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description *</label>
                <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Shipping Time (No.of.Days) *</label>
                <input type="number" name="shipping_time" id="edit_shipping_time" class="form-control" min="0" value="0" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Price *</label>
                    <input type="number" name="price" id="edit_price" class="form-control" step="0.01" min="0" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Stock Quantity *</label>
                    <input type="number" name="stock_quantity" id="edit_stock_quantity" class="form-control" min="0" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Category *</label>
                <select name="category" id="edit_category" class="form-control" required onchange="updateSubcategoryDropdown('edit')">
                    <option value="">Select Category</option>
                    <?php foreach ($parent_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="edit_subcategory_group" style="display: none;">
                <label class="form-label">Subcategory (Optional)</label>
                <select name="subcategory" id="edit_subcategory" class="form-control">
                    <option value="">No Subcategory</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Product Image</label>
                <input type="file" name="product_image" id="edit_product_image" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" onchange="previewEditImage(event)">
                <small style="color: #6b7280; font-size: 12px; margin-top: 4px; display: block;">
                    <i class="fas fa-info-circle"></i> Leave empty to keep current image. Accepted formats: JPEG, PNG, GIF, WebP (Max 5MB)
                </small>
            </div>

            <!-- Current Image Preview -->
            <div id="edit_current_image_container" style="margin-top: 12px;">
                <label style="font-size: 13px; color: #6b7280; margin-bottom: 8px; display: block;">Current Image:</label>
                <img id="edit_current_image" src="" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #e5e7eb;">
            </div>

            <!-- New Image Preview -->
            <div id="edit_image_preview_container" style="display: none; margin-top: 12px;">
                <label style="font-size: 13px; color: #6b7280; margin-bottom: 8px; display: block;">New Image:</label>
                <img id="edit_image_preview" src="" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 2px solid #4f46e5;">
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Product
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Subcategory data from PHP
const categoriesHierarchy = <?= json_encode($categories_hierarchy) ?>;

function updateSubcategoryDropdown(formType) {
    const categorySelect = document.getElementById(formType + '_category_select') || document.getElementById(formType + '_category');
    const subcategoryGroup = document.getElementById(formType + '_subcategory_group');
    const subcategorySelect = document.getElementById(formType + '_subcategory_select') || document.getElementById(formType + '_subcategory');
    
    const categoryId = categorySelect.value;
    
    // Clear existing options
    subcategorySelect.innerHTML = '<option value="">No Subcategory</option>';
    
    if (categoryId && categoriesHierarchy[categoryId] && categoriesHierarchy[categoryId].subcategories.length > 0) {
        // Show subcategory dropdown
        subcategoryGroup.style.display = 'block';
        
        // Add subcategory options
        categoriesHierarchy[categoryId].subcategories.forEach(subcat => {
            const option = document.createElement('option');
            option.value = subcat.id;
            option.textContent = subcat.name;
            subcategorySelect.appendChild(option);
        });
    } else {
        // Hide subcategory dropdown
        subcategoryGroup.style.display = 'none';
    }
}

function previewAddImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('add_image_preview').src = e.target.result;
            document.getElementById('add_image_preview_container').style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
}

function previewEditImage(event) {
    const file = event.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('edit_image_preview').src = e.target.result;
            document.getElementById('edit_image_preview_container').style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        document.getElementById('edit_image_preview_container').style.display = 'none';
    }
}

function openEditModal(product) {
    document.getElementById('edit_product_id').value = product.id;
    document.getElementById('edit_name').value = product.name;
    document.getElementById('edit_description').value = product.description;
    document.getElementById('edit_price').value = product.price;
    document.getElementById('edit_stock_quantity').value = product.stock_quantity;
    document.getElementById('edit_shipping_time').value = product.shipping_time;
    document.getElementById('edit_category').value = product.category_id || product.category;
    
    // Trigger subcategory dropdown update
    updateSubcategoryDropdown('edit');
    
    // Set subcategory if exists
    if (product.subcategory_id) {
        setTimeout(() => {
            const subcategorySelect = document.getElementById('edit_subcategory');
            if (subcategorySelect) {
                subcategorySelect.value = product.subcategory_id;
            }
        }, 100);
    }
    
    // Show current image
    const currentImage = document.getElementById('edit_current_image');
    currentImage.src = '../' + product.image_url;
    document.getElementById('edit_current_image_container').style.display = 'block';
    
    // Hide new image preview
    document.getElementById('edit_image_preview_container').style.display = 'none';
    document.getElementById('edit_product_image').value = '';
    
    document.getElementById('editProductModal').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('addProductModal').style.display = 'none';
    document.getElementById('addProductForm').reset();
    document.getElementById('add_image_preview_container').style.display = 'none';
}

function closeEditModal() {
    document.getElementById('editProductModal').style.display = 'none';
    document.getElementById('editProductForm').reset();
    document.getElementById('edit_image_preview_container').style.display = 'none';
}

// Close modals when clicking outside
document.getElementById('addProductModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddModal();
    }
});

document.getElementById('editProductModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeEditModal();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
