// Shared utilities
function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getLocalTodayDate() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function showMessage(el, message, isSuccess) {
    if (!el) return;
    el.classList.remove('hidden');
    el.className = 'mt-6 text-center text-sm font-semibold rounded-2xl p-4 transition-all duration-300 ' +
        (isSuccess
            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
            : 'bg-rose-50 text-rose-700 border border-rose-200');
    el.textContent = message;
}

// Function to check login status and get user role from the backend session
function checkLoginStatus() {
    return fetch('backend/check_session.php')
        .then(response => response.json());
}

// Global variable declarations
const urlParams = new URLSearchParams(window.location.search);
const currentPath = window.location.pathname;

// Function to handle logout
function logout() {
    const baseURL = window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'));

    fetch(baseURL + '/backend/logout.php', {
        method: 'POST',
        credentials: 'include'
    })
    .then(() => {
        window.location.href = baseURL + '/index.html';
    })
    .catch(error => {
        console.error('Logout error:', error);
        window.location.href = baseURL + '/index.html';
    });
}

let currentUserRole = null;

// Initialize shop details & service selector on book.html
if (currentPath.includes('book.html')) {
    const shopId = urlParams.get('shop_id');
    const serviceId = urlParams.get('service_id');

    document.addEventListener('DOMContentLoaded', () => {
        const serviceSelect = document.getElementById('service-id');
        const shopIdInput = document.getElementById('shop-id');
        const shopTitleElement = document.getElementById('shop-title');
        const shopInfoElement = document.getElementById('shop-info');
        const serviceDescElement = document.getElementById('service-description');

        if (shopId && shopIdInput) {
            shopIdInput.value = shopId;
            shopIdInput.defaultValue = shopId;
        }

        if (shopId) {
            fetch(`backend/get_shop_details.php?shop_id=${encodeURIComponent(shopId)}&service_id=${encodeURIComponent(serviceId || '')}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        const shop = data.shop;
                        const services = Array.isArray(data.services) ? data.services : [];

                        if (serviceSelect && services.length > 0) {
                            serviceSelect.innerHTML = '';
                            services.forEach(svc => {
                                const opt = document.createElement('option');
                                opt.value = svc.id;
                                opt.textContent = `${svc.name} (${svc.duration} mins)`;
                                opt.dataset.name = svc.name;
                                opt.dataset.description = svc.description || '';
                                if (serviceId && String(svc.id) === String(serviceId)) {
                                    opt.selected = true;
                                }
                                serviceSelect.appendChild(opt);
                            });

                            const updateSelectedServiceUI = () => {
                                const selectedOpt = serviceSelect.options[serviceSelect.selectedIndex];
                                const selectedName = selectedOpt ? selectedOpt.dataset.name : (data.service_name || 'Service');
                                const selectedDesc = selectedOpt ? selectedOpt.dataset.description : '';
                                if (shopTitleElement) {
                                    shopTitleElement.textContent = `Booking ${selectedName} at ${shop.shop_name}`;
                                }
                                if (serviceDescElement) {
                                    serviceDescElement.textContent = selectedDesc;
                                }
                            };

                            updateSelectedServiceUI();
                            serviceSelect.addEventListener('change', () => {
                                updateSelectedServiceUI();
                                const dateInput = document.getElementById('date');
                                if (dateInput && dateInput.value && typeof fetchSlots === 'function') {
                                    fetchSlots();
                                }
                            });
                        } else if (shopTitleElement) {
                            shopTitleElement.textContent = `Booking ${data.service_name || 'Service'} at ${shop.shop_name}`;
                        }

                        if (shopInfoElement) {
                            shopInfoElement.innerHTML = `<p>Address: ${escapeHtml(shop.address)}</p>`;
                        }

                        const mapLink = document.getElementById('shop-map-link');
                        if (mapLink) {
                            mapLink.href = `https://maps.google.com/?q=${encodeURIComponent(shop.address)}`;
                        }
                    } else if (shopTitleElement) {
                        shopTitleElement.textContent = 'Error loading shop details.';
                    }
                })
                .catch(error => {
                    console.error('Error fetching shop details:', error);
                    if (shopTitleElement) {
                        shopTitleElement.textContent = 'Error fetching shop details.';
                    }
                });
        } else if (shopTitleElement) {
            shopTitleElement.textContent = 'No shop selected.';
        }
    });
}

// Default fetchSlots fallback (overridden by book.html's pill grid version)
function fetchSlots() {
    const dateInput = document.getElementById('date');
    const timeSelect = document.getElementById('time');
    const serviceIdInput = document.getElementById('service-id');
    const shopIdInput = document.getElementById('shop-id');

    const serviceId = serviceIdInput ? serviceIdInput.value : null;
    const date = dateInput ? dateInput.value : null;
    const shopId = shopIdInput ? shopIdInput.value : null;

    if (!timeSelect) return;

    if (!serviceId || !date || !shopId) {
        timeSelect.innerHTML = '<option value="">-- Select Date/Shop Not Found --</option>';
        timeSelect.disabled = true;
        return;
    }

    timeSelect.innerHTML = '<option value="">Loading slots...</option>';
    timeSelect.disabled = true;

    fetch(`backend/available_slots.php?service_id=${encodeURIComponent(serviceId)}&date=${encodeURIComponent(date)}&shop_id=${encodeURIComponent(shopId)}`)
        .then(response => response.json())
        .then(data => {
            timeSelect.innerHTML = '';
            timeSelect.disabled = false;

            if (data.status === 'success' && data.slots.length > 0) {
                let availableFound = false;
                data.slots.forEach(slot => {
                    const option = document.createElement('option');
                    option.value = slot.time_24h;
                    option.textContent = `${slot.time_display} ${slot.is_available ? '(Available)' : '(Booked - Queue)'}`;
                    option.disabled = !slot.is_available;
                    if (slot.is_available) {
                        availableFound = true;
                    }
                    timeSelect.appendChild(option);
                });

                if (!availableFound) {
                    timeSelect.innerHTML = '<option value="">No slots available for this day.</option>';
                    timeSelect.disabled = true;
                }
            } else {
                timeSelect.innerHTML = '<option value="">No slots available or Error.</option>';
                timeSelect.disabled = true;
            }
        })
        .catch(error => {
            console.error('Error fetching slots:', error);
            timeSelect.innerHTML = '<option value="">Could not fetch slots.</option>';
            timeSelect.disabled = true;
        });
}

// Main DOM initialization & page protection
document.addEventListener('DOMContentLoaded', () => {
    checkLoginStatus().then(data => {
        const isLoggedIn = data.isLoggedIn;
        const userRole = data.userRole;
        currentUserRole = userRole;

        // 1. Customer Protected Pages
        if (
            currentPath.includes('categories.html') ||
            currentPath.includes('shops.html') ||
            currentPath.includes('book.html') ||
            currentPath.includes('my_bookings.html')
        ) {
            if (!isLoggedIn) {
                window.location.href = 'login.html?role=customer';
                return;
            }
            if (userRole !== 'customer') {
                window.location.href = 'shop_dashboard.html';
                return;
            }
        }

        // 2. Shopkeeper Protected Pages
        if (
            currentPath.includes('shop_dashboard.html') ||
            currentPath.includes('upload_shop.html') ||
            currentPath.includes('shop_services.html') ||
            currentPath.includes('shop_bookings.html')
        ) {
            if (!isLoggedIn) {
                window.location.href = 'login.html?role=shopkeeper';
                return;
            }
            if (userRole !== 'shopkeeper') {
                window.location.href = 'categories.html';
                return;
            }
        }

        // 3. Booking Form Submission (book.html)
        const bookingForm = document.getElementById('bookingForm');
        if (bookingForm) {
            bookingForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const messageDiv = document.getElementById('message');

                checkLoginStatus().then(subData => {
                    if (!subData.isLoggedIn) {
                        window.location.href = 'login.html?role=customer';
                        return;
                    }
                    if (subData.userRole !== 'customer') {
                        window.location.href = 'shop_dashboard.html';
                        return;
                    }

                    const formData = new FormData(bookingForm);
                    if (!formData.get('time')) {
                        showMessage(messageDiv, 'Please select an available time slot.', false);
                        return;
                    }

                    fetch('backend/book_service.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(resData => {
                        if (resData.status === 'success') {
                            showMessage(messageDiv, resData.message, true);
                            // Clear customer inputs and selected slot, but keep shop, service, and date intact
                            const nameInput = document.getElementById('name');
                            const emailInput = document.getElementById('email');
                            const timeInput = document.getElementById('time');
                            if (nameInput) nameInput.value = '';
                            if (emailInput) emailInput.value = '';
                            if (timeInput) timeInput.value = '';
                            if (typeof fetchSlots === 'function') {
                                fetchSlots();
                            }
                        } else {
                            showMessage(messageDiv, resData.message, false);
                        }
                    })
                    .catch(error => {
                        console.error('Error submitting form:', error);
                        showMessage(messageDiv, 'An unexpected error occurred. Please try again.', false);
                    });
                });
            });
        }
    });

    // Attach date input min date (local timezone) and change listener
    const dateInput = document.getElementById('date');
    const timeSelect = document.getElementById('time');
    if (dateInput && timeSelect) {
        dateInput.setAttribute('min', getLocalTodayDate());
        dateInput.addEventListener('change', () => {
            if (typeof fetchSlots === 'function') {
                fetchSlots();
            }
        });
    }

    // Legacy services.html dropdown support
    if (document.getElementById('service') && !document.getElementById('shop-id')) {
        fetch('backend/get_services.php')
            .then(response => response.json())
            .then(data => {
                const serviceSelect = document.getElementById('service');
                if (Array.isArray(data) && data.length) {
                    data.forEach(service => {
                        const option = document.createElement('option');
                        option.value = service.id;
                        option.textContent = service.name;
                        serviceSelect.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Error fetching services:', error));
    }
});
