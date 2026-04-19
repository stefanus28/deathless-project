<?php
session_start();
require_once '../config/db.php';

// Validasi hanya admin yang bisa akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Content-Type: application/json');
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Unauthorized access']));
}

$db = new Database();
$conn = $db->connect();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    try {
        $action = $_POST['action'] ?? '';
        $productId = $_POST['product_id'] ?? null;

        // Data dasar produk
        $productData = [
            'name' => $_POST['name'],
            'category_id' => $_POST['category_id'] ?: null,
            'product_type' => $_POST['product_type'],
            'quality' => $_POST['quality'],
            'base_price' => $_POST['base_price'],
            'description' => $_POST['description'] ?: null,
            'is_active' => $_POST['is_active']
        ];

        if ($action === 'add_product') {
            // Tambah produk baru
            $stmt = $conn->prepare("
                INSERT INTO products (name, category_id, product_type, quality, base_price, description, is_active) 
                VALUES (:name, :category_id, :product_type, :quality, :base_price, :description, :is_active)
            ");
            $stmt->execute($productData);
            $productId = $conn->lastInsertId();

            // Handle upload gambar
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/products/';
                $fileName = 'product_' . $productId . '_' . time() . '.' . pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadDir . $fileName);
                
                // Update database dengan nama file gambar
                $conn->prepare("UPDATE products SET image_url = ? WHERE product_id = ?")
                     ->execute([$fileName, $productId]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Produk berhasil ditambahkan',
                'product_id' => $productId
            ]);
        } 
        elseif ($action === 'edit_product' && $productId) {
            // Update produk yang ada
            $productData['product_id'] = $productId;
            
            $stmt = $conn->prepare("
                UPDATE products SET 
                    name = :name,
                    category_id = :category_id,
                    product_type = :product_type,
                    quality = :quality,
                    base_price = :base_price,
                    description = :description,
                    is_active = :is_active
                WHERE product_id = :product_id
            ");
            $stmt->execute($productData);

            // Handle update gambar
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../uploads/products/';
                
                // Hapus gambar lama jika ada
                $oldImage = $conn->query("SELECT image_url FROM products WHERE product_id = $productId")->fetchColumn();
                if ($oldImage && file_exists($uploadDir . $oldImage)) {
                    unlink($uploadDir . $oldImage);
                }
                
                // Upload gambar baru
                $fileName = 'product_' . $productId . '_' . time() . '.' . pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
                move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadDir . $fileName);
                
                // Update database
                $conn->prepare("UPDATE products SET image_url = ? WHERE product_id = ?")
                     ->execute([$fileName, $productId]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Produk berhasil diperbarui',
                'product_id' => $productId
            ]);
        } else {
            throw new Exception("Invalid action");
        }

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}