<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi-Vendor Checkout Demo</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-800 font-sans p-8" x-data="checkoutApp()">

    <div class="max-w-5xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-900">Multi-Vendor Marketplace</h1>
            <div class="flex items-center gap-4">
                <span class="text-sm text-gray-500" x-text="currentUser ? 'Logged in as ' + currentUser.email + ' ('+ currentUser.role +')' : 'Not Logged In'"></span>
                <button x-show="!currentUser" @click="login('customer@altrone.com')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow text-sm">Login Test Customer</button>
                <button x-show="!currentUser" @click="login('admin@altrone.com')" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded shadow text-sm">Login Admin</button>
                <button x-show="currentUser" @click="logout()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded shadow text-sm">Logout</button>
            </div>
        </div>

        <!-- Registration Form (Only shows when logged out) -->
        <div x-show="!currentUser" class="mb-8 p-4 bg-white border border-gray-200 rounded-lg shadow-sm flex items-end gap-3">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Or create a new Customer:</label>
                <input x-model="regName" type="text" placeholder="Full Name" class="border px-3 py-2 rounded text-sm w-40">
                <input x-model="regEmail" type="email" placeholder="Email Address" class="border px-3 py-2 rounded text-sm w-48 ml-2">
            </div>
            <button @click="registerUser()" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded shadow text-sm font-semibold">Register & Login</button>
            <p class="text-xs text-gray-400 ml-4 mb-2">(Password defaults to "password")</p>
        </div>

        <div class="grid grid-cols-3 gap-6">
            <!-- Products Panel (Simulation) -->
            <div class="col-span-1 bg-white p-6 rounded-lg shadow border border-gray-100 h-fit">
                <h2 class="text-xl font-semibold mb-4 border-b pb-2">Simulate Products</h2>
                <div class="space-y-3">
                    <div class="p-3 border rounded flex justify-between items-center bg-gray-50">
                        <div>
                            <p class="font-bold">Laptop</p>
                            <p class="text-xs text-gray-500">ElectroShop - $1200</p>
                        </div>
                        <button @click="addToCart(1)" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 text-sm rounded transition">+</button>
                    </div>
                    <div class="p-3 border rounded flex justify-between items-center bg-gray-50">
                        <div>
                            <p class="font-bold">Headphones</p>
                            <p class="text-xs text-gray-500">ElectroShop - $150</p>
                        </div>
                        <button @click="addToCart(2)" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 text-sm rounded transition">+</button>
                    </div>
                    <div class="p-3 border rounded flex justify-between items-center bg-gray-50">
                        <div>
                            <p class="font-bold">T-Shirt</p>
                            <p class="text-xs text-gray-500">FashionHub - $25</p>
                        </div>
                        <button @click="addToCart(3)" class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 text-sm rounded transition">+</button>
                    </div>
                </div>
            </div>

            <!-- Main Activity Area -->
            <div class="col-span-2 space-y-6">
                
                <!-- Customer Cart UI -->
                <div x-show="currentUser && currentUser.role === 'customer'" class="bg-white p-6 rounded-lg shadow border border-gray-100">
                    <div class="flex justify-between items-center mb-4 border-b pb-2">
                        <h2 class="text-xl font-semibold">Your Cart</h2>
                        <button @click="checkout()" class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-2 rounded shadow font-bold transition">Checkout -> Split Orders</button>
                    </div>

                    <template x-if="!cart || Object.keys(cart.items_by_vendor).length === 0">
                        <p class="text-gray-500 italic py-4">Your cart is empty.</p>
                    </template>

                    <template x-for="(items, vendor) in (cart ? cart.items_by_vendor : {})" :key="vendor">
                        <div class="mb-6 bg-blue-50 p-4 rounded border border-blue-100">
                            <h3 class="font-bold text-blue-800 mb-2" x-text="'Vendor: ' + vendor"></h3>
                            <table class="w-full text-sm">
                                <thead class="bg-white text-gray-600">
                                    <tr>
                                        <th class="p-2 text-left">Product</th>
                                        <th class="p-2 text-center">Qty</th>
                                        <th class="p-2 text-right">Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="item in items" :key="item.id">
                                        <tr class="border-b bg-white">
                                            <td class="p-2" x-text="item.product.name"></td>
                                            <td class="p-2 text-center" x-text="item.quantity"></td>
                                            <td class="p-2 text-right" x-text="'$' + item.product.price"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>

                <!-- Customer Orders UI -->
                <div x-show="currentUser && currentUser.role === 'customer'" class="bg-white p-6 rounded-lg shadow border border-gray-100">
                    <h2 class="text-xl font-semibold mb-4 border-b pb-2">Your Orders (Auto-Split by Vendor)</h2>
                    <button @click="fetchCustomerOrders()" class="mb-4 text-sm text-blue-600 underline">Refresh Orders</button>
                    
                    <div class="space-y-4">
                        <template x-for="order in customerOrders" :key="order.id">
                            <div class="border rounded p-4 border-l-4 border-blue-500">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="font-bold text-lg" x-text="'Order #' + order.id"></span>
                                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded text-xs font-bold" x-text="order.status.toUpperCase()"></span>
                                </div>
                                <div class="text-sm text-gray-600 mb-2">
                                    <p><span class="font-semibold">Vendor:</span> <span x-text="order.vendor.name"></span></p>
                                    <p><span class="font-semibold">Total:</span> <span x-text="'$' + order.total"></span></p>
                                    <p><span class="font-semibold">Payment:</span> <span x-text="order.payment ? order.payment.status.toUpperCase() : 'N/A'"></span></p>
                                </div>
                                <div class="text-xs bg-gray-50 p-2 rounded">
                                    <p class="font-semibold mb-1">Items:</p>
                                    <ul class="list-disc pl-4 space-y-1">
                                        <template x-for="item in order.items" :key="item.id">
                                            <li x-text="item.quantity + 'x ' + item.product.name + ' ($'+ item.price +')'"></li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Admin Orders UI -->
                <div x-show="currentUser && currentUser.role === 'admin'" class="bg-white p-6 rounded-lg shadow border border-red-200">
                    <h2 class="text-xl font-semibold mb-4 border-b pb-2 text-red-800">Admin Dashboard: All Orders</h2>
                    <button @click="fetchAdminOrders()" class="mb-4 text-sm text-red-600 underline">Refresh System Orders</button>
                    
                    <table class="w-full text-sm text-left border rounded">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-3 font-semibold">ID</th>
                                <th class="p-3 font-semibold">Customer</th>
                                <th class="p-3 font-semibold">Vendor</th>
                                <th class="p-3 font-semibold">Total</th>
                                <th class="p-3 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="order in adminOrders" :key="order.id">
                                <tr class="border-t hover:bg-gray-50">
                                    <td class="p-3" x-text="'#' + order.id"></td>
                                    <td class="p-3" x-text="order.user.name"></td>
                                    <td class="p-3 font-bold text-blue-600" x-text="order.vendor.name"></td>
                                    <td class="p-3" x-text="'$' + order.total"></td>
                                    <td class="p-3">
                                        <span class="px-2 py-1 rounded text-xs bg-green-100 text-green-800" x-text="order.status"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <!-- Notification Toast -->
        <div x-show="toastMessage" x-transition.opacity class="fixed bottom-4 right-4 bg-gray-900 text-white px-6 py-3 rounded shadow-lg" style="display: none;">
            <p x-text="toastMessage"></p>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('checkoutApp', () => ({
                token: null,
                currentUser: null,
                cart: null,
                customerOrders: [],
                adminOrders: [],
                toastMessage: '',
                regName: '',
                regEmail: '',

                showToast(msg) {
                    this.toastMessage = msg;
                    setTimeout(() => this.toastMessage = '', 3000);
                },

                async api(endpoint, method = 'GET', body = null) {
                    let headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
                    if (this.token) headers['Authorization'] = 'Bearer ' + this.token;
                    
                    let options = { method, headers };
                    if (body && method !== 'GET') options.body = JSON.stringify(body);

                    try {
                        let res = await fetch('/api/' + endpoint, options);
                        let data = await res.json();
                        if (!res.ok) throw new Error(data.message || data.error || 'API Error');
                        return data;
                    } catch (e) {
                        this.showToast("Error: " + e.message);
                        console.error(e);
                        return null;
                    }
                },

                async login(email) {
                    let data = await this.api('auth/login', 'POST', { email, password: 'password' });
                    if (data && data.access_token) {
                        this.token = data.access_token;
                        this.currentUser = data.user;
                        this.showToast("Logged in as " + this.currentUser.role);
                        
                        if (this.currentUser.role === 'customer') {
                            this.fetchCart();
                            this.fetchCustomerOrders();
                        } else {
                            this.fetchAdminOrders();
                        }
                    }
                },

                async registerUser() {
                    if (!this.regName || !this.regEmail) return this.showToast("Please enter a name and email.");
                    let data = await this.api('auth/register', 'POST', { 
                        name: this.regName, 
                        email: this.regEmail, 
                        password: 'password',
                        role: 'customer' 
                    });
                    
                    if (data && data.access_token) {
                        this.token = data.access_token;
                        this.currentUser = data.user;
                        this.regName = '';
                        this.regEmail = '';
                        this.showToast("Successfully Registered & Logged in!");
                        this.fetchCart();
                        this.fetchCustomerOrders();
                    }
                },

                logout() {
                    this.token = null;
                    this.currentUser = null;
                    this.cart = null;
                    this.customerOrders = [];
                    this.adminOrders = [];
                    this.showToast("Logged out successfully");
                },

                async addToCart(productId) {
                    if (!this.currentUser || this.currentUser.role !== 'customer') return this.showToast("Please login as Customer first!");
                    
                    let data = await this.api('cart', 'POST', { product_id: productId, quantity: 1 });
                    if (data) {
                        this.cart = data.cart;
                        this.showToast("Product added to cart!");
                    }
                },

                async fetchCart() {
                    let data = await this.api('cart');
                    if (data && data.data) this.cart = data.data;
                },

                async checkout() {
                    let data = await this.api('checkout', 'POST');
                    if (data) {
                        this.showToast("Checkout Successful! Orders created.");
                        this.fetchCart();
                        this.fetchCustomerOrders();
                    }
                },

                async fetchCustomerOrders() {
                    let data = await this.api('orders');
                    if (data) this.customerOrders = data.data;
                },

                async fetchAdminOrders() {
                    let data = await this.api('admin/orders');
                    if (data) this.adminOrders = data.data;
                }
            }))
        })
    </script>
</body>
</html>
