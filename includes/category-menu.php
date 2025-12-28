<?php
// Category Menu Component
// Include this file in any page that needs the category navigation

if (!isset($db)) {
    require_once __DIR__ . '/../config/database.php';
    $db = Database::getInstance()->getConnection();
}

// Fetch categories for menu
$stmt = $db->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM categories WHERE parent_id = c.id) as subcategory_count
    FROM categories c 
    WHERE c.parent_id IS NULL AND c.status = 'active'
    ORDER BY c.display_order
");
$main_categories = $stmt->fetchAll();

// Fetch subcategories for dropdown
$categories_with_subs = [];
foreach ($main_categories as $cat) {
    $stmt = $db->prepare("
        SELECT * FROM categories 
        WHERE parent_id = :parent_id AND status = 'active'
        ORDER BY display_order
    ");
    $stmt->execute(['parent_id' => $cat['id']]);
    $categories_with_subs[$cat['id']] = $stmt->fetchAll();
}

// Determine active category
$category_filter = $_GET['category'] ?? '';
?>

<style>
.category-menu {
    background: white;
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 71px;
    z-index: 999;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.category-nav {
    display: flex;
    gap: 32px;
    padding: 16px 0;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none; /* IE and Edge */
}

.category-nav::-webkit-scrollbar {
    display: none; /* Chrome, Safari, Opera */
}

.category-item {
    position: relative;
    white-space: nowrap;
    flex-shrink: 0;
}

.category-link {
    color: #1f2937;
    font-weight: 500;
    font-size: 14px;
    text-decoration: none;
    padding: 8px 12px;
    display: block;
    border-radius: 6px;
    transition: all 0.2s;
}

.category-link:hover,
.category-link.active {
    background: #f3f4f6;
    color: #4f46e5;
}

.subcategory-dropdown {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    min-width: 200px;
    padding: 8px;
    margin-top: 4px;
    z-index: 10000;
}

.category-item:hover .subcategory-dropdown {
    display: block;
}

.subcategory-link {
    display: block;
    padding: 8px 12px;
    color: #4b5563;
    text-decoration: none;
    font-size: 14px;
    border-radius: 4px;
    transition: all 0.2s;
}

.subcategory-link:hover {
    background: #f3f4f6;
    color: #4f46e5;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .category-menu {
        top: 70px; /* Adjust for mobile navbar height */
    }
    
    .category-nav {
        gap: 16px;
        padding: 12px 0;
    }
    
    .category-link {
        font-size: 13px;
        padding: 6px 10px;
    }
    
    /* Hide subcategory dropdown on mobile - use tap to navigate */
    .category-item:hover .subcategory-dropdown {
        display: none;
    }
    
    /* Show scroll hint shadow */
    .category-menu::after {
        content: '';
        position: absolute;
        right: 0;
        top: 0;
        bottom: 0;
        width: 40px;
        background: linear-gradient(to right, transparent, white);
        pointer-events: none;
    }
}

@media (max-width: 480px) {
    .category-nav {
        gap: 12px;
        padding: 10px 0;
    }
    
    .category-link {
        font-size: 12px;
        padding: 6px 8px;
    }
}
</style>

<div class="category-menu">
    <div class="container">
        <nav class="category-nav">
            <div class="category-item">
                <a href="index.php" class="category-link <?= empty($category_filter) ? 'active' : '' ?>">
                    All Products
                </a>
            </div>
            
            <?php foreach ($main_categories as $category): ?>
                <div class="category-item">
                    <a href="index.php?category=<?= htmlspecialchars($category['slug']) ?>" 
                       class="category-link <?= $category_filter === $category['slug'] ? 'active' : '' ?>">
                        <?= htmlspecialchars($category['name']) ?>
                    </a>
                    
                    <?php if (!empty($categories_with_subs[$category['id']])): ?>
                        <div class="subcategory-dropdown">
                            <?php foreach ($categories_with_subs[$category['id']] as $subcat): ?>
                                <a href="index.php?category=<?= htmlspecialchars($category['slug']) ?>&subcategory=<?= htmlspecialchars($subcat['slug']) ?>" 
                                   class="subcategory-link">
                                    <?= htmlspecialchars($subcat['name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </div>
</div>
