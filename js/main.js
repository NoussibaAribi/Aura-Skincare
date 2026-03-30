const app = {
    user: null,
    guest_id: null,
    
    async init() {
        this.user = authUtils.getUser();
        
        if (!localStorage.getItem('guest_id')) {
            localStorage.setItem('guest_id', 'guest_' + Math.random().toString(36).substr(2, 9));
        }
        this.guest_id = localStorage.getItem('guest_id');
        
        if (this.user) {
            // Sync cart
            await api.syncCart(this.user.id, this.guest_id);
        }
        
        this.setupHeader();
        await this.updateBadges();
        
        // Mobile menu toggle
        const menuBtn = document.getElementById('mobile-menu-btn');
        const navLinks = document.getElementById('nav-links');
        if(menuBtn && navLinks) {
            menuBtn.addEventListener('click', () => {
                navLinks.classList.toggle('active');
            });
        }
    },
    
    setupHeader() {
        const userMenu = document.getElementById('user-menu');
        if (!userMenu) return;
        
        if (this.user) {
            userMenu.innerHTML = `
                <a href="profile.html" class="icon-btn" title="حسابي الشخصي"><i data-lucide="user"></i></a>
                <a href="dashboard.html" class="icon-btn" title="لوحة التحكم"><i data-lucide="layout-dashboard"></i></a>
                <button onclick="authUtils.logout()" class="icon-btn text-error" title="تسجيل الخروج" style="margin-right: 15px;"><i data-lucide="log-out"></i></button>
            `;
        } else {
            userMenu.innerHTML = `
                <a href="login.html" class="btn btn-primary" style="padding: 6px 16px; font-size: 14px;">تسجيل الدخول</a>
            `;
        }
    },
    
    async updateBadges() {
        // Update Cart (supports guests)
        const cartRes = await api.getCart(this.user ? this.user.id : null, this.guest_id);
        if (cartRes.success) {
            const count = cartRes.cart.reduce((sum, item) => sum + parseInt(item.quantity), 0);
            const badge = document.getElementById('cart-badge');
            if(badge) {
                badge.textContent = count;
                if(count > 0) badge.classList.remove('hidden');
                else badge.classList.add('hidden');
            }
        }
        
        // Update Favs (Members only)
        if (this.user) {
            const favRes = await api.getFavorites(this.user.id);
            if (favRes.success) {
                const count = favRes.favorites.length;
                const badge = document.getElementById('fav-badge');
                if(badge) {
                    badge.textContent = count;
                    if(count > 0) badge.classList.remove('hidden');
                    else badge.classList.add('hidden');
                }
            }
        }
    },
    
    renderProductCard(product, isFav = false) {
        const fallbackImg = 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=60';
        const img = product.image ? product.image : fallbackImg;
        const imgSrc = img.includes('assets') ? fallbackImg : img; 
        
        return `
            <div class="product-card glass-card">
                <div class="product-img-wrapper">
                    <img src="${imgSrc}" alt="${product.name}" class="product-img">
                </div>
                <div class="product-brand">${product.brand} - ${product.category}</div>
                <h3 class="product-title">${product.name}</h3>
                <div class="product-price">${product.price} DZD</div>
                <div class="card-actions">
                    <button class="btn-cart" onclick="app.addToCart(${product.id})">
                        <i data-lucide="shopping-cart" style="width: 18px"></i> أضف للسلة
                    </button>
                    <button class="btn-fav ${isFav ? 'active' : ''}" onclick="app.toggleFav(${product.id}, this)">
                        <i data-lucide="heart" style="width: 20px"></i>
                    </button>
                </div>
            </div>
        `;
    },
    
    async addToCart(productId) {
        const userId = this.user ? this.user.id : null;
        const res = await api.addToCart(userId, this.guest_id, productId);
        if (res.success) {
            await this.updateBadges();
            alert('تمت إضافة المنتج إلى السلة');
        } else {
            alert('حدث خطأ');
        }
    },
    
    async toggleFav(productId, btnElement) {
        if (!this.user) {
            window.location.href = 'login.html';
            return;
        }
        const res = await api.toggleFavorite(this.user.id, productId);
        if (res.success) {
            await this.updateBadges();
            if (res.status === 'added') {
                btnElement.classList.add('active');
            } else {
                btnElement.classList.remove('active');
                if (window.location.pathname.includes('favorites.html')) {
                    btnElement.closest('.product-card').remove();
                }
            }
            lucide.createIcons();
        }
    },
    
    async initHome() {
        await this.init();
        
        const grid = document.getElementById('for-you-grid');
        if(!grid) return;
        
        const res = await api.getProducts();
        if (res.success) {
            const products = res.products.slice(0, 4);
            
            let favIds = [];
            if (this.user) {
                const favRes = await api.getFavorites(this.user.id);
                if (favRes.success) favIds = favRes.favorites.map(f => f.id);
            }
            
            grid.innerHTML = products.map(p => this.renderProductCard(p, favIds.includes(p.id))).join('');
            lucide.createIcons();
        } else {
            grid.innerHTML = `<div class="alert alert-error">فشل في تحميل المنتجات</div>`;
        }
    }
};
