<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Fetch products from database
$products = [
    [
        'id' => 1,
        'name' => 'Classic Espresso',
        'description' => 'Rich and bold, our signature espresso blend made from premium Arabica beans.',
        'price' => 3.99,
        'image' => 'assets/images/product1.jpg',
        'category' => 'Hot Coffee'
    ],
    [
        'id' => 2,
        'name' => 'Vanilla Latte',
        'description' => 'Smooth vanilla flavor with premium espresso and steamed milk.',
        'price' => 4.99,
        'image' => 'assets/images/product2.jpg',
        'category' => 'Hot Coffee'
    ],
    [
        'id' => 3,
        'name' => 'Caramel Macchiato',
        'description' => 'Perfect balance of caramel and espresso topped with foam.',
        'price' => 4.99,
        'image' => 'assets/images/product3.jpg',
        'category' => 'Hot Coffee'
    ],
    [
        'id' => 4,
        'name' => 'Cold Brew',
        'description' => 'Smooth, refreshing cold-brewed coffee served over ice.',
        'price' => 4.49,
        'image' => 'assets/images/product4.jpg',
        'category' => 'Cold Coffee'
    ],
    [
        'id' => 5,
        'name' => 'Iced Americano',
        'description' => 'Classic espresso shots topped with cold water and ice.',
        'price' => 3.99,
        'image' => 'assets/images/product5.jpg',
        'category' => 'Cold Coffee'
    ],
    [
        'id' => 6,
        'name' => 'Mocha Frappuccino',
        'description' => 'Blended coffee with rich chocolate and whipped cream.',
        'price' => 5.99,
        'image' => 'assets/images/product6.jpg',
        'category' => 'Cold Coffee'
    ],
    [
        'id' => 7,
        'name' => 'Cappuccino',
        'description' => 'Equal parts espresso, steamed milk, and foam.',
        'price' => 4.49,
        'image' => 'assets/images/product7.jpg',
        'category' => 'Hot Coffee'
    ],
    [
        'id' => 8,
        'name' => 'Green Tea Latte',
        'description' => 'Premium matcha green tea with steamed milk.',
        'price' => 4.99,
        'image' => 'assets/images/product8.jpg',
        'category' => 'Hot Coffee'
    ]
];

// Handle add to cart functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Add to cart logic here
    // For now, we'll just redirect with a success message
    header('Location: products.php?added=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - SK Lab Coffee</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .navbar {
            background-color: rgba(0, 0, 0, 0.8) !important;
        }
        .navbar-brand {
            font-weight: bold;
            color: #fff !important;
        }
        .nav-link {
            color: #fff !important;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: #c0a080 !important;
        }
        .product-card {
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
        .category-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.html">SK Lab Coffee</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.html">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Cart
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Products Section -->
    <section class="py-5 mt-5">
        <div class="container">
            <h1 class="text-center mb-5">Our Products</h1>
            
            <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Product added to cart successfully!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                <div class="col-md-3">
                    <div class="card product-card h-100">
                        <div class="position-relative">
                            <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                 class="card-img-top" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <span class="category-badge"><?php echo htmlspecialchars($product['category']); ?></span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($product['description']); ?></p>
                            <p class="card-text"><strong>$<?php echo number_format($product['price'], 2); ?></strong></p>
                            <form method="POST" action="">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <div class="input-group mb-3">
                                    <input type="number" class="form-control" name="quantity" value="1" min="1" max="10">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5>SK Lab Coffee</h5>
                    <p>Your perfect coffee destination</p>
                </div>
                <div class="col-md-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="products.php" class="text-light">Products</a></li>
                        <li><a href="about.php" class="text-light">About Us</a></li>
                        <li><a href="contact.php" class="text-light">Contact</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Connect With Us</h5>
                    <div class="social-links">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; 2024 SK Lab Coffee. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 