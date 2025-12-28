<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_category') {
    $name = sanitizeInput($_POST['name']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9 -]/', '', $name)));
    $description = sanitizeInput($_POST['description']);
    $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : NULL;
    $display_order = intval($_POST['display_order']);
    
    $stmt = $db->prepare("
        INSERT INTO categories (name, slug, description, parent_id, display_order)
        VALUES (:name, :slug, :description, :parent_id, :display_order)
    ");
    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'description' => $description,
        'parent_id' => $parent_id,
        'display_order' => $display_order
    ]);
    
    setSuccess('Category added successfully');
    header('Location: categories.php');
    exit;
}

// Handle Edit Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_category') {
    $category_id = intval($_POST['category_id']);
    $name = sanitizeInput($_POST['name']);
    $slug = strtolower(str_replace(' ', '-', preg_replace('/[^A-Za-z0-9 -]/', '', $name)));
    $description = sanitizeInput($_POST['description']);
    $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : NULL;
    $display_order = intval($_POST['display_order']);
    
    // Prevent setting self as parent
    if ($parent_id == $category_id) {
        $parent_id = NULL;
    }
    
    $stmt = $db->prepare("
        UPDATE categories 
        SET name = :name, slug = :slug, description = :description, 
            parent_id = :parent_id, display_order = :display_order
        WHERE id = :id
    ");
    $stmt->execute([
        'name' => $name,
        'slug' => $slug,
        'description' => $description,
        'parent_id' => $parent_id,
        'display_order' => $display_order,
        'id' => $category_id
    ]);
    
    setSuccess('Category updated successfully');
    header('Location: categories.php');
    exit;
}

// Handle Delete Category
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $category_id = intval($_GET['id']);
    
    // Check if category has products
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id1 OR subcategory_id = :id2");
    $stmt->execute(['id1' => $category_id, 'id2' => $category_id]);
    $result = $stmt->fetch();
    
    // Check if category has subcategories
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM categories WHERE parent_id = :id");
    $stmt->execute(['id' => $category_id]);
    $subcat_result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        setError('Cannot delete category. It has associated products.');
    } elseif ($subcat_result['count'] > 0) {
        setError('Cannot delete category. It has subcategories. Delete subcategories first.');
    } else {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = :id");
        $stmt->execute(['id' => $category_id]);
        setSuccess('Category deleted successfully');
    }
    
    header('Location: categories.php');
    exit;
}

// Handle Update Status
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id'])) {
    $category_id = intval($_GET['id']);
    $new_status = $_GET['status'];
    
    $stmt = $db->prepare("UPDATE categories SET status = :status WHERE id = :id");
    $stmt->execute(['status' => $new_status, 'id' => $category_id]);
    
    setSuccess('Category status updated');
    header('Location: categories.php');
    exit;
}

// Fetch categories with parent names
$stmt = $db->query("
    SELECT c.*, p.name as parent_name 
    FROM categories c
    LEFT JOIN categories p ON c.parent_id = p.id
    ORDER BY c.parent_id IS NULL DESC, c.display_order ASC, c.name ASC
");
$categories = $stmt->fetchAll();

// Fetch parent categories only (for dropdown)
$stmt = $db->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY display_order ASC");
$parent_categories = $stmt->fetchAll();

$pageTitle = 'Categories Management';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <div>
        <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">Categories</h2>
        <p style="color: #6b7280; font-size: 14px;">Manage product categories and subcategories</p>
    </div>
    <button onclick="document.getElementById('addCategoryModal').style.display='flex'" class="btn btn-primary">
        <i class="fas fa-plus"></i> Add Category
    </button>
</div>

<!-- Statistics Cards -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px;">
    <div class="card">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 8px;">Total Categories</p>
                    <h3 style="font-size: 28px; font-weight: 700; color: #4f46e5;">
                        <?= count($categories) ?>
                    </h3>
                </div>
                <div style="background: #eef2ff; padding: 12px; border-radius: 8px;">
                    <i class="fas fa-folder" style="color: #4f46e5; font-size: 20px;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 8px;">Parent Categories</p>
                    <h3 style="font-size: 28px; font-weight: 700; color: #059669;">
                        <?= count($parent_categories) ?>
                    </h3>
                </div>
                <div style="background: #d1fae5; padding: 12px; border-radius: 8px;">
                    <i class="fas fa-layer-group" style="color: #059669; font-size: 20px;"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <p style="color: #6b7280; font-size: 14px; margin-bottom: 8px;">Subcategories</p>
                    <h3 style="font-size: 28px; font-weight: 700; color: #f59e0b;">
                        <?= count($categories) - count($parent_categories) ?>
                    </h3>
                </div>
                <div style="background: #fef3c7; padding: 12px; border-radius: 8px;">
                    <i class="fas fa-sitemap" style="color: #f59e0b; font-size: 20px;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Categories Table -->
<div class="card">
    <div class="card-body" style="padding: 0;">
        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <i class="fas fa-folder-open"></i>
                <h3>No categories found</h3>
                <p>Add your first category to get started</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Slug</th>
                            <th>Parent</th>
                            <th>Products</th>
                            <th>Order</th>
                            <th>Status</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): 
                            // Count products in this category
                            $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id1 OR subcategory_id = :id2");
                            $stmt->execute(['id1' => $category['id'], 'id2' => $category['id']]);
                            $product_count = $stmt->fetch()['count'];
                        ?>
                            <tr style="<?= !empty($category['parent_id']) ? 'background: #f9fafb;' : '' ?>">
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <?php if (empty($category['parent_id'])): ?>
                                            <i class="fas fa-folder" style="color: #4f46e5;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-folder-open" style="color: #6b7280; margin-left: 20px;"></i>
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-weight: 600;">
                                                <?= htmlspecialchars($category['name']) ?>
                                            </div>
                                            <?php if (!empty($category['description'])): ?>
                                                <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">
                                                    <?= htmlspecialchars($category['description']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code style="background: #f3f4f6; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                        <?= htmlspecialchars($category['slug']) ?>
                                    </code>
                                </td>
                                <td>
                                    <?php if (!empty($category['parent_name'])): ?>
                                        <span class="badge badge-info">
                                            <?= htmlspecialchars($category['parent_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #9ca3af; font-size: 13px;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: #4f46e5;">
                                        <?= $product_count ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-secondary">
                                        <?= $category['display_order'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($category['status'] === 'active'): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px; justify-content: center;">
                                        <button onclick='openEditModal(<?= json_encode($category) ?>)' class="btn btn-sm btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <?php if ($category['status'] === 'active'): ?>
                                            <a href="?action=update_status&id=<?= $category['id'] ?>&status=inactive" class="btn btn-sm btn-secondary" title="Deactivate">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="?action=update_status&id=<?= $category['id'] ?>&status=active" class="btn btn-sm btn-success" title="Activate">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="?action=delete&id=<?= $category['id'] ?>" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Are you sure? This will also affect products using this category.')">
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

<!-- Add Category Modal -->
<div id="addCategoryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="max-width: 600px; width: 90%; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Add New Category</h3>
            <button onclick="closeAddModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;">
            <input type="hidden" name="action" value="add_category">
            
            <div class="form-group">
                <label class="form-label">Category Name *</label>
                <input type="text" name="name" class="form-control" required placeholder="e.g., Women's Leggings">
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Optional description"></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Parent Category</label>
                    <select name="parent_id" class="form-control">
                        <option value="">None (Main Category)</option>
                        <?php foreach ($parent_categories as $parent): ?>
                            <option value="<?= $parent['id'] ?>"><?= htmlspecialchars($parent['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="display_order" class="form-control" value="0" min="0">
                </div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="closeAddModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Category
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editCategoryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div style="max-width: 600px; width: 90%; background: white; border-radius: 12px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="padding: 24px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 20px; font-weight: 600;">Edit Category</h3>
            <button onclick="closeEditModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #6b7280;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" style="padding: 24px;">
            <input type="hidden" name="action" value="edit_category">
            <input type="hidden" name="category_id" id="edit_category_id">
            
            <div class="form-group">
                <label class="form-label">Category Name *</label>
                <input type="text" name="name" id="edit_name" class="form-control" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label class="form-label">Parent Category</label>
                    <select name="parent_id" id="edit_parent_id" class="form-control">
                        <option value="">None (Main Category)</option>
                        <?php foreach ($parent_categories as $parent): ?>
                            <option value="<?= $parent['id'] ?>"><?= htmlspecialchars($parent['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" name="display_order" id="edit_display_order" class="form-control" min="0">
                </div>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px;">
                <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Category
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(category) {
    document.getElementById('edit_category_id').value = category.id;
    document.getElementById('edit_name').value = category.name;
    document.getElementById('edit_description').value = category.description || '';
    document.getElementById('edit_parent_id').value = category.parent_id || '';
    document.getElementById('edit_display_order').value = category.display_order;
    
    // Remove the option to set self as parent
    const parentSelect = document.getElementById('edit_parent_id');
    Array.from(parentSelect.options).forEach(option => {
        if (option.value == category.id) {
            option.disabled = true;
        } else {
            option.disabled = false;
        }
    });
    
    document.getElementById('editCategoryModal').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('addCategoryModal').style.display = 'none';
}

function closeEditModal() {
    document.getElementById('editCategoryModal').style.display = 'none';
}

// Close modals when clicking outside
document.getElementById('addCategoryModal').addEventListener('click', function(e) {
    if (e.target === this) closeAddModal();
});

document.getElementById('editCategoryModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>
