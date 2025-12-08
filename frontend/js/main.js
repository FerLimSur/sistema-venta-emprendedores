document.addEventListener('DOMContentLoaded', function() {
    const API_PRODUCTOS = '../backend/producto.php';
    const API_AUTH = '../backend/auth.php';

    // Estado de la aplicación
    let productosCache = [];
    let session = { loggedIn: false, user: null };

    // Elementos del DOM
    const productosGrid = document.getElementById('productos-grid');
    const searchInput = document.getElementById('search-input');

    // --- Autenticación ---
    const authModal = document.getElementById('auth-modal');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const navAuth = document.getElementById('nav-auth');
    const userSessionDiv = document.getElementById('user-session');

    // --- Producto ---
    const productoModal = document.getElementById('producto-modal');
    const productoForm = document.getElementById('producto-form');
    const btnNuevoProducto = document.getElementById('btn-nuevo-producto');
    const imagenPreview = document.getElementById('imagen-preview');

    // --- Funciones de renderizado y UI ---

    function toggleModal(modal, show) {
        modal.classList.toggle('hidden', !show);
    }

    function updateUIForSession() {
        navAuth.classList.toggle('hidden', session.loggedIn);
        userSessionDiv.classList.toggle('hidden', !session.loggedIn);
        btnNuevoProducto.classList.toggle('hidden', !session.loggedIn);

        if (session.loggedIn) {
            document.getElementById('user-greeting').textContent = `Hola, ${session.user.nombre_usuario}`;
        }
        mostrarProductos(productosCache); // Re-renderizar productos para mostrar/ocultar botones
    }

    function mostrarProductos(productos) {
        productosGrid.innerHTML = '';
        if (!productos || productos.length === 0) {
            productosGrid.innerHTML = '<p>No hay productos para mostrar.</p>';
            return;
        }

        productos.forEach(p => {
            const card = document.createElement('div');
            card.className = 'producto-card';
            card.innerHTML = `
                <img src="${p.imagen_url}" alt="${p.nombre}">
                <div class="producto-card-content">
                    <h3>${p.nombre}</h3>
                    <p>${p.descripcion || 'Sin descripción.'}</p>
                    <div class="emprendedor-info">
                        <strong>Vendido por:</strong>
                        <span>${p.emprendedor_nombre} ${p.emprendedor_apellido}</span>
                        <span>Contacto: ${p.telefono} ${p.email ? `| ${p.email}`: ''}</span>
                    </div>
                    <p class="precio">Bs. ${parseFloat(p.precio).toFixed(2)}</p>
                    <p>Stock: ${p.stock}</p>
                </div>
                ${session.loggedIn && session.user.emprendedor_id == p.emprendedor_id ? `
                <div class="producto-card-actions">
                    <button class="btn-editar" data-id="${p.id}">Editar</button>
                    <button class="btn-eliminar" data-id="${p.id}">Eliminar</button>
                </div>` : ''}
            `;
            productosGrid.appendChild(card);
        });
    }

    // --- Lógica de API ---

    async function checkSession() {
        try {
            const response = await fetch(`${API_AUTH}?action=status`);
            const data = await response.json();
            if (data.loggedIn) {
                session = { loggedIn: true, user: data.user };
            } else {
                session = { loggedIn: false, user: null };
            }
        } catch (error) {
            console.error('Error al verificar sesión:', error);
            session = { loggedIn: false, user: null };
        }
        updateUIForSession();
    }

    async function cargarProductos() {
        try {
            const response = await fetch(`${API_PRODUCTOS}?action=get_productos`);
            const data = await response.json();
            if (data.status === 'success') {
                productosCache = data.productos;
                mostrarProductos(productosCache);
            }
        } catch (error) {
            console.error('Error al cargar productos:', error);
        }
    }

    // --- Manejo de Eventos ---

    // Eventos de Autenticación
    document.getElementById('link-login').addEventListener('click', () => toggleModal(authModal, true));
    document.getElementById('link-register').addEventListener('click', () => {
        loginForm.classList.add('hidden');
        registerForm.classList.remove('hidden');
        toggleModal(authModal, true);
    });

    document.getElementById('show-register').addEventListener('click', () => {
        loginForm.classList.add('hidden');
        registerForm.classList.remove('hidden');
    });
    document.getElementById('show-login').addEventListener('click', () => {
        registerForm.classList.add('hidden');
        loginForm.classList.remove('hidden');
    });

    authModal.querySelector('.close-button').addEventListener('click', () => toggleModal(authModal, false));

    loginForm.addEventListener('submit', async e => {
        e.preventDefault();
        const data = {
            nombre_usuario: document.getElementById('login-username').value,
            contrasena: document.getElementById('login-password').value
        };
        const response = await fetch(`${API_AUTH}?action=login`, {
            method: 'POST', body: JSON.stringify(data)
        });
        const result = await response.json();
        if (result.status === 'success') {
            toggleModal(authModal, false);
            await checkSession();
        } else {
            alert(result.message);
        }
    });

    registerForm.addEventListener('submit', async e => {
        e.preventDefault();
        const data = {
            nombre_usuario: document.getElementById('reg-username').value,
            contrasena: document.getElementById('reg-password').value,
            nombre: document.getElementById('reg-nombre').value,
            apellido: document.getElementById('reg-apellido').value,
            rubro: document.getElementById('reg-rubro').value,
            telefono: document.getElementById('reg-telefono').value,
            email: document.getElementById('reg-email').value
        };
        const response = await fetch(`${API_AUTH}?action=register`, {
            method: 'POST', body: JSON.stringify(data)
        });
        const result = await response.json();
        alert(result.message);
        if (result.status === 'success') {
            registerForm.reset();
            registerForm.classList.add('hidden');
            loginForm.classList.remove('hidden');
        }
    });

    document.getElementById('btn-logout').addEventListener('click', async () => {
        await fetch(`${API_AUTH}?action=logout`);
        session = { loggedIn: false, user: null };
        updateUIForSession();
    });

    // Eventos de Producto
    btnNuevoProducto.addEventListener('click', () => {
        productoForm.reset();
        document.getElementById('producto-id').value = '';
        document.getElementById('producto-form-title').textContent = 'Agregar Nuevo Producto';
        imagenPreview.classList.add('hidden');
        toggleModal(productoModal, true);
    });

    productoModal.querySelector('.close-button').addEventListener('click', () => toggleModal(productoModal, false));

    document.getElementById('imagen').addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = e => {
                imagenPreview.src = e.target.result;
                imagenPreview.classList.remove('hidden');
            };
            reader.readAsDataURL(this.files[0]);
        }
    });

    productoForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const productoId = formData.get('id');
        const url = productoId ? `${API_PRODUCTOS}?action=update_producto` : `${API_PRODUCTOS}?action=create_producto`;

        try {
            const response = await fetch(url, { method: 'POST', body: formData });
            const result = await response.json();
            alert(result.message);

            if (result.status === 'success') {
                toggleModal(productoModal, false);
                cargarProductos();
            }
        } catch (error) {
            console.error('Error al guardar producto:', error);
        }
    });

    productosGrid.addEventListener('click', async (e) => {
        const target = e.target;
        if (target.classList.contains('btn-editar')) {
            const id = target.dataset.id;
            const producto = productosCache.find(p => p.id == id);

            document.getElementById('producto-id').value = producto.id;
            document.getElementById('nombre').value = producto.nombre;
            document.getElementById('descripcion').value = producto.descripcion;
            document.getElementById('precio').value = producto.precio;
            document.getElementById('stock').value = producto.stock;
            document.getElementById('producto-form-title').textContent = 'Editar Producto';
            imagenPreview.src = producto.imagen_url;
            imagenPreview.classList.remove('hidden');

            toggleModal(productoModal, true);
        }
        if (target.classList.contains('btn-eliminar')) {
            const id = target.dataset.id;
            if (confirm('¿Estás seguro de eliminar este producto?')) {
                const formData = new FormData();
                formData.append('id', id);
                const response = await fetch(`${API_PRODUCTOS}?action=delete_producto`, { method: 'POST', body: formData });
                const result = await response.json();
                alert(result.message);
                if (result.status === 'success') {
                    cargarProductos();
                }
            }
        }
    });

    searchInput.addEventListener('input', e => {
        const searchTerm = e.target.value.toLowerCase();
        const productosFiltrados = productosCache.filter(p => p.nombre.toLowerCase().includes(searchTerm));
        mostrarProductos(productosFiltrados);
    });

    // --- Inicialización ---
    async function init() {
        await checkSession();
        await cargarProductos();
    }

    init();
});
