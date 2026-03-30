const API_URL = 'http://localhost/skincare-arabic-platform/backend/api';

const api = {
    async request(endpoint, method = 'GET', data = null) {
        const options = {
            method,
            headers: { 'Content-Type': 'application/json' }
        };
        if (data) options.body = JSON.stringify(data);
        
        try {
            const response = await fetch(`${API_URL}/${endpoint}`, options);
            return await response.json();
        } catch (e) {
            console.error('API Error:', e);
            return { success: false, message: 'خطأ في الاتصال بالخادم. تأكد من تشغيل خادم PHP المحلي.' };
        }
    },
    
    // Auth
    login(email, password) { return this.request('auth.php', 'POST', { action: 'login', email, password }); },
    register(name, email, password) { return this.request('auth.php', 'POST', { action: 'register', name, email, password }); },
    
    // Profile
    getProfile(userId) { return this.request(`profile.php?user_id=${userId}`); },
    updateProfile(userId, data) { return this.request('profile.php', 'POST', { action: 'update', user_id: userId, ...data }); },
    
    // Products
    getProducts(category = 'all', brand = 'all') { 
        let url = `products.php?`;
        if(category !== 'all') url += `category=${encodeURIComponent(category)}&`;
        if(brand !== 'all') url += `brand=${encodeURIComponent(brand)}`;
        return this.request(url);
    },
    async addProduct(formData) {
        try {
            const response = await fetch(`${API_URL}/products.php`, {
                method: 'POST',
                body: formData
            });
            return await response.json();
        } catch (e) {
            console.error('API Error:', e);
            return { success: false, message: 'خطأ في الاتصال' };
        }
    },
    deleteProduct(userId, productId) { return this.request('products.php', 'POST', { action: 'delete', user_id: userId, id: productId }); },
    
    // Cart
    getCart(userId, guestId) {
        let url = `cart.php?`;
        if(userId) url += `user_id=${userId}`; else url += `guest_id=${guestId}`;
        return this.request(url);
    },
    addToCart(userId, guestId, productId) { return this.request('cart.php', 'POST', { action: 'add', user_id: userId, guest_id: guestId, product_id: productId }); },
    removeFromCart(cartId) { return this.request('cart.php', 'POST', { action: 'remove', cart_id: cartId }); },
    updateCartQty(cartId, quantity) { return this.request('cart.php', 'POST', { action: 'update_qty', cart_id: cartId, quantity }); },
    syncCart(userId, guestId) { return this.request('cart.php', 'POST', { action: 'sync', user_id: userId, guest_id: guestId }); },
    
    // Favorites
    getFavorites(userId) { return this.request(`favorites.php?user_id=${userId}`); },
    toggleFavorite(userId, productId) { return this.request('favorites.php', 'POST', { action: 'toggle', user_id: userId, product_id: productId }); },
    
    // Subs
    getSubscription(userId) { return this.request(`subscriptions.php?user_id=${userId}`); },
    subscribe(userId, type, pkg) { return this.request('subscriptions.php', 'POST', { action: 'subscribe', user_id: userId, type: type, package: pkg }); },
    getAllSubscriptions(adminId) { return this.request(`subscriptions.php?action=all&admin_id=${adminId}`); },
    
    // Dashboard Stats & Receipts & Orders
    getStats(role) { return this.request(`receipts.php?role=${role}`); },
    getReceipts(userId) { return this.request(`receipts.php?user_id=${userId}`); },
    checkout(userId, guestId, guestData) { return this.request('orders.php', 'POST', { action: 'checkout', user_id: userId, guest_id: guestId, ...guestData }); },
    getOrderHistory(userId) { return this.request(`orders.php?action=history&user_id=${userId}`); },
    
    // Companies
    getCompanies() { return this.request('companies.php'); },
    addCompany(userId, name, description) { return this.request('companies.php', 'POST', { action: 'add', user_id: userId, name: name, description: description }); }
};

const authUtils = {
    getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    },
    setUser(user) {
        localStorage.setItem('user', JSON.stringify(user));
    },
    logout() {
        localStorage.removeItem('user');
        window.location.href = 'login.html';
    }
};
