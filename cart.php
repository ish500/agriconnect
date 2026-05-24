<?php session_start(); if (!isset($_SESSION['farmer_id'])) { header("Location: login.php"); exit(); } ?>
<!DOCTYPE html>
<html>
<head>
    <title>My Cart - AgriConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f7f9fc; padding: 2rem; }
        .container { max-width: 1200px; margin: 0 auto; }
        .cart-items { background: white; border-radius: 16px; padding: 1.5rem; margin: 1rem 0; }
        .cart-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; border-bottom: 1px solid #e9ecef; }
        .total { font-size: 1.5rem; font-weight: 700; color: #2d6a2e; text-align: right; padding: 1rem; }
        .btn-checkout { background: #2d6a2e; color: white; border: none; padding: 1rem 2rem; border-radius: 40px; font-size: 1rem; cursor: pointer; }
        .btn-clear { background: #dc3545; color: white; border: none; padding: 0.5rem 1rem; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-shopping-cart"></i> Your Cart</h1>
        <div id="cartItems" class="cart-items"></div>
        <div id="total" class="total"></div>
        <button class="btn-clear" onclick="clearCart()">Clear Cart</button>
        <button class="btn-checkout" onclick="checkout()">Proceed to Checkout</button>
    </div>
    <script>
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');
        function displayCart() {
            const container = document.getElementById('cartItems');
            let total = 0;
            container.innerHTML = '';
            cart.forEach((item, index) => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                container.innerHTML += `<div class="cart-item">
                    <div><strong>${item.name}</strong><br><small>${item.type}</small></div>
                    <div>RWF ${item.price.toLocaleString()} x ${item.quantity}</div>
                    <div>RWF ${itemTotal.toLocaleString()}</div>
                    <button onclick="removeItem(${index})" style="background:#dc3545; color:white; border:none; padding:5px 10px; border-radius:5px;">Remove</button>
                </div>`;
            });
            document.getElementById('total').innerHTML = `Total: RWF ${total.toLocaleString()}`;
        }
        function removeItem(index) { cart.splice(index, 1); localStorage.setItem('cart', JSON.stringify(cart)); displayCart(); }
        function clearCart() { cart = []; localStorage.setItem('cart', JSON.stringify(cart)); displayCart(); alert('Cart cleared!'); }
        function checkout() { if (cart.length === 0) { alert('Cart is empty!'); return; } localStorage.setItem('checkoutCart', JSON.stringify(cart)); window.location.href = 'delivery.php'; }
        displayCart();
    </script>
</body>
</html>