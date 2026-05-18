<?php
session_start();
include 'db.php';
include 'logs.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$current_user = $_SESSION['username'];
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// 1. ADD CATEGORY (CREATE)
if (isset($_POST['add_category'])) {
    $cat_name = trim($_POST['category_name']);
    $desc = trim($_POST['description']);
    if (!empty($cat_name)) {
        $stmt = $conn->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $cat_name, $desc);
        if ($stmt->execute()) {
            logActivity($conn, $current_user, 'CREATE', "Added a new category named '$cat_name'");
        }
        $stmt->close();
    }
    header("Location: index.php");
    exit();
}

// 2. ADD PRODUCT (CREATE)
if (isset($_POST['add_product'])) {
    $cat_id = $_POST['category_id'];
    $prod_name = trim($_POST['product_name']);
    $price = $_POST['price'];
    $stock = $_POST['stock_quantity'];
    if (!empty($prod_name) && !empty($cat_id)) {
        $stmt = $conn->prepare("INSERT INTO products (category_id, product_name, price, stock_quantity) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isdi", $cat_id, $prod_name, $price, $stock);
        if ($stmt->execute()) {
            logActivity($conn, $current_user, 'CREATE', "Inserted a new product record called '$prod_name' under Category ID: $cat_id");
        }
        $stmt->close();
    }
    header("Location: index.php");
    exit();
}

// 3. UPDATE CATEGORY (UPDATE)
if (isset($_POST['update_category'])) {
    $cat_id = $_POST['category_id'];
    $cat_name = trim($_POST['category_name']);
    $desc = trim($_POST['description']);
    if (!empty($cat_name)) {
        $stmt = $conn->prepare("UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?");
        $stmt->bind_param("ssi", $cat_name, $desc, $cat_id);
        if ($stmt->execute()) {
            logActivity($conn, $current_user, 'UPDATE', "Updated category ID $cat_id to '$cat_name'");
        }
        $stmt->close();
    }
    header("Location: index.php");
    exit();
}

// 4. UPDATE PRODUCT (UPDATE)
if (isset($_POST['update_product'])) {
    $prod_id = $_POST['product_id'];
    $cat_id = $_POST['category_id'];
    $prod_name = trim($_POST['product_name']);
    $price = $_POST['price'];
    $stock = $_POST['stock_quantity'];
    if (!empty($prod_name)) {
        $stmt = $conn->prepare("UPDATE products SET category_id = ?, product_name = ?, price = ?, stock_quantity = ? WHERE product_id = ?");
        $stmt->bind_param("isdii", $cat_id, $prod_name, $price, $stock, $prod_id);
        if ($stmt->execute()) {
            logActivity($conn, $current_user, 'UPDATE', "Updated product ID $prod_id details to '$prod_name'");
        }
        $stmt->close();
    }
    header("Location: index.php");
    exit();
}

// 5. DELETE CATEGORY (DELETE)
if (isset($_GET['delete_cat'])) {
    $cat_id = $_GET['delete_cat'];
    $stmt = $conn->prepare("SELECT category_name FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $cat_id);
    $stmt->execute();
    $stmt->bind_result($cat_name);
    $stmt->fetch();
    $stmt->close();
    
    $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ?");
    $stmt->bind_param("i", $cat_id);
    if ($stmt->execute()) {
        logActivity($conn, $current_user, 'DELETE', "Deleted category '$cat_name' and all its products");
    }
    $stmt->close();
    header("Location: index.php");
    exit();
}

// 6. DELETE PRODUCT (DELETE)
if (isset($_GET['delete_prod'])) {
    $prod_id = $_GET['delete_prod'];
    $stmt = $conn->prepare("SELECT product_name FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $prod_id);
    $stmt->execute();
    $stmt->bind_result($prod_name);
    $stmt->fetch();
    $stmt->close();
    
    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $prod_id);
    if ($stmt->execute()) {
        logActivity($conn, $current_user, 'DELETE', "Deleted product record '$prod_name'");
    }
    $stmt->close();
    header("Location: index.php");
    exit();
}

$edit_cat = null;
if (isset($_GET['edit_cat'])) {
    $res = $conn->query("SELECT * FROM categories WHERE category_id = " . intval($_GET['edit_cat']));
    $edit_cat = $res->fetch_assoc();
}

$edit_prod = null;
if (isset($_GET['edit_prod'])) {
    $res = $conn->query("SELECT * FROM products WHERE product_id = " . intval($_GET['edit_prod']));
    $edit_prod = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Online Store - Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f9f9f9; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; background: white; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #007bff; color: white; }
        .container { display: flex; gap: 20px; }
        .form-section { background: #fff; padding: 20px; border: 1px solid #ddd; border-radius: 5px; flex: 1; }
        .logout-btn { background: #dc3545; color: white; padding: 8px 12px; text-decoration: none; border-radius: 4px; float: right; }
    </style>
</head>
<body>

    <a href="logout.php" class="logout-btn">Logout</a>
    <h2>Online Store Dashboard</h2>
    <p>Logged in as: <strong><?php echo htmlspecialchars($current_user); ?></strong></p>
    <hr>

    <form method="GET" action="" style="margin-bottom: 20px;">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search records..." style="padding: 8px; width: 300px;">
        <button type="submit" style="padding: 8px 15px;">Search</button>
        <a href="index.php" style="margin-left:10px;">Clear</a>
    </form>

    <div class="container">
        <div class="form-section">
            <h3><?php echo $edit_cat ? 'Edit Category' : 'Add New Category'; ?></h3>
            <form method="POST" action="">
                <?php if ($edit_cat): ?>
                    <input type="hidden" name="category_id" value="<?php echo $edit_cat['category_id']; ?>">
                <?php endif; ?>
                <p><label>Category Name:</label><br>
                <input type="text" name="category_name" value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['category_name']) : ''; ?>" required style="width:95%; padding:6px;"></p>
                <p><label>Description:</label><br>
                <textarea name="description" style="width:95%; padding:6px;"><?php echo $edit_cat ? htmlspecialchars($edit_cat['description']) : ''; ?></textarea></p>
                
                <?php if ($edit_cat): ?>
                    <button type="submit" name="update_category" style="background:#ffc107; color:black; padding:8px 15px; border:none; cursor:pointer;">Update Category</button>
                    <a href="index.php" style="margin-left: 10px;">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_category" style="background:#28a745; color:white; padding:8px 15px; border:none; cursor:pointer;">Add Category</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="form-section">
            <h3><?php echo $edit_prod ? 'Edit Product' : 'Add New Product'; ?></h3>
            <form method="POST" action="">
                <?php if ($edit_prod): ?>
                    <input type="hidden" name="product_id" value="<?php echo $edit_prod['product_id']; ?>">
                <?php endif; ?>
                <p>
                    <label>Select Category:</label><br>
                    <select name="category_id" required style="width:98%; padding:6px;">
                        <option value="">-- Choose Category --</option>
                        <?php
                        $cats = $conn->query("SELECT * FROM categories");
                        while($c = $cats->fetch_assoc()) {
                            $sel = ($edit_prod && $edit_prod['category_id'] == $c['category_id']) ? 'selected' : '';
                            echo "<option value='".$c['category_id']."' $sel>".$c['category_name']."</option>";
                        }
                        ?>
                    </select>
                </p>
                <p><label>Product Name:</label><br>
                <input type="text" name="product_name" value="<?php echo $edit_prod ? htmlspecialchars($edit_prod['product_name']) : ''; ?>" required style="width:95%; padding:6px;"></p>
                <p><label>Price ($):</label><br>
                <input type="number" step="0.01" name="price" value="<?php echo $edit_prod ? $edit_prod['price'] : ''; ?>" required style="width:95%; padding:6px;"></p>
                <p><label>Stock Quantity:</label><br>
                <input type="number" name="stock_quantity" value="<?php echo $edit_prod ? $edit_prod['stock_quantity'] : ''; ?>" required style="width:95%; padding:6px;"></p>
                
                <?php if ($edit_prod): ?>
                    <button type="submit" name="update_product" style="background:#ffc107; color:black; padding:8px 15px; border:none; cursor:pointer;">Update Product</button>
                    <a href="index.php" style="margin-left: 10px;">Cancel</a>
                <?php else: ?>
                    <button type="submit" name="add_product" style="background:#28a745; color:white; padding:8px 15px; border:none; cursor:pointer;">Add Product</button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <br><hr><br>

    <h3>Categories Table (Parent Entity)</h3>
    <table>
        <tr><th>ID</th><th>Category Name</th><th>Description</th><th>Action</th></tr>
        <?php
        $cat_sql = "SELECT * FROM categories";
        if (!empty($search)) { $cat_sql .= " WHERE category_name LIKE '%$search%' OR description LIKE '%$search%'"; }
        $cat_res = $conn->query($cat_sql);
        if ($cat_res->num_rows > 0) {
            while($row = $cat_res->fetch_assoc()) {
                echo "<tr>
                        <td>{$row['category_id']}</td>
                        <td>{$row['category_name']}</td>
                        <td>{$row['description']}</td>
                        <td>
                            <a href='index.php?edit_cat={$row['category_id']}' style='color:orange; margin-right:10px; text-decoration:none;'>Edit</a>
                            <a href='index.php?delete_cat={$row['category_id']}' onclick='return confirm(\"Are you sure?\")' style='color:red; text-decoration:none;'>Delete</a>
                        </td>
                      </tr>";
            }
        } else { echo "<tr><td colspan='4'>No categories found.</td></tr>"; }
        ?>
    </table>

    <h3>Products Table (Child Entity)</h3>
    <table>
        <tr><th>ID</th><th>Category</th><th>Product Name</th><th>Price</th><th>Stock</th><th>Action</th></tr>
        <?php
        $prod_sql = "SELECT p.*, c.category_name FROM products p JOIN categories c ON p.category_id = c.category_id";
        if (!empty($search)) { $prod_sql .= " WHERE p.product_name LIKE '%$search%' OR c.category_name LIKE '%$search%'"; }
        $prod_res = $conn->query($prod_sql);
        if ($prod_res->num_rows > 0) {
            while($row = $prod_res->fetch_assoc()) {
                echo "<tr>
                        <td>{$row['product_id']}</td>
                        <td>{$row['category_name']}</td>
                        <td>{$row['product_name']}</td>
                        <td>\${$row['price']}</td>
                        <td>{$row['stock_quantity']}</td>
                        <td>
                            <a href='index.php?edit_prod={$row['product_id']}' style='color:orange; margin-right:10px; text-decoration:none;'>Edit</a>
                            <a href='index.php?delete_prod={$row['product_id']}' onclick='return confirm(\"Are you sure?\")' style='color:red; text-decoration:none;'>Delete</a>
                        </td>
                      </tr>";
            }
        } else { echo "<tr><td colspan='6'>No products found.</td></tr>"; }
        ?>
    </table>

    <br><hr><br>

    <h3>VIII. ACTIVITY LOGS SYSTEM (Audit Trail)</h3>
    <table style="border: 2px solid #333;">
        <tr style="background-color:#333; color:white;"><th>Log ID</th><th>Username</th><th>Action Done</th><th>Details</th><th>Timestamp</th></tr>
        <?php
        $logs = $conn->query("SELECT * FROM activity_logs ORDER BY log_id DESC");
        while($l = $logs->fetch_assoc()) {
            echo "<tr style='background-color: #fff9e6;'>
                    <td><strong>{$l['log_id']}</strong></td>
                    <td><span style='color:blue;'>@{$l['username']}</span></td>
                    <td><strong>{$l['action_done']}</strong></td>
                    <td>{$l['details']}</td>
                    <td>{$l['log_time']}</td>
                  </tr>";
        }
        ?>
    </table>

</body>
</html>