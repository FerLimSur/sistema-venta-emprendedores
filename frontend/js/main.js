document.addEventListener('DOMContentLoaded', function() {
    const API_PRODUCTOS = '../backend/producto.php';
    const API_EMPRENDEDORES = '../backend/emprendedor.php';

    const productosGrid = document.getElementById('productos-grid');
    const productoForm = document.getElementById('producto-form');
    const formContainer = document.getElementById('form-container');
    const btnNuevoProducto = document.getElementById('btn-nuevo-producto');
    const btnCancelar = document.getElementById('btn-cancelar');
    const emprendedorSelect = document.getElementById('emprendedor');
    const searchInput = document.getElementById('search-input');

    let productosCache = [];

    // --- Funciones principales ---

    async function cargarProductos() {
        try {
            const response = await fetch(`${API_PRODUCTOS}?action=get_productos`);
            productosCache = await response.json();
            mostrarProductos(productosCache);
        } catch (error) {
            console.error('Error al cargar productos:', error);
        }
    }

    async function cargarEmprendedores() {
        try {
            const response = await fetch(`${API_EMPRENDEDORES}?action=get_emprendedores`);
            const emprendedores = await response.json();

            emprendedorSelect.innerHTML = '<option value="">Seleccione un emprendedor</option>';
            emprendedores.forEach(emp => {
                const option = document.createElement('option');
                option.value = emp.id;
                option.textContent = `${emp.nombre} ${emp.apellido} (${emp.rubro})`;
                emprendedorSelect.appendChild(option);
            });
        } catch (error) {
            console.error('Error al cargar emprendedores:', error);
        }
    }

    function mostrarProductos(productos) {
        productosGrid.innerHTML = '';
        if (productos.length === 0) {
            productosGrid.innerHTML = '<p>No hay productos para mostrar. ¡Agrega uno!</p>';
            return;
        }

        productos.forEach(producto => {
            const card = document.createElement('div');
            card.className = 'producto-card';
            card.innerHTML = `
                <div class="producto-card-content">
                    <h3>${producto.nombre}</h3>
                    <p class="emprendedor">Vendido por: <strong>${producto.emprendedor_nombre || 'No asignado'}</strong></p>
                    <p>${producto.descripcion || 'Sin descripción.'}</p>
                    <p class="precio">Bs. ${parseFloat(producto.precio).toFixed(2)}</p>
                    <p>Stock: ${producto.stock}</p>
                </div>
                <div class="producto-card-actions">
                    <button class="btn-editar" data-id="${producto.id}">Editar</button>
                    <button class="btn-eliminar" data-id="${producto.id}">Eliminar</button>
                </div>
            `;
            productosGrid.appendChild(card);
        });
    }

    // --- Manejo de eventos ---

    btnNuevoProducto.addEventListener('click', () => {
        productoForm.reset();
        document.getElementById('producto-id').value = '';
        formContainer.classList.remove('hidden');
        productoForm.querySelector('h2').textContent = 'Agregar Nuevo Producto';
    });

    btnCancelar.addEventListener('click', () => {
        formContainer.classList.add('hidden');
    });

    productoForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        const productoId = data.id;

        // Validación básica
        if (!data.nombre || !data.precio || !data.stock || !data.emprendedor_id) {
            alert('Por favor, complete todos los campos obligatorios.');
            return;
        }

        const url = productoId ? `${API_PRODUCTOS}?action=update_producto` : `${API_PRODUCTOS}?action=create_producto`;

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });
            const result = await response.json();
            alert(result.message);

            if (response.ok) {
                formContainer.classList.add('hidden');
                cargarProductos();
            }
        } catch (error) {
            console.error('Error al guardar el producto:', error);
            alert('Ocurrió un error al guardar el producto.');
        }
    });

    productosGrid.addEventListener('click', async (e) => {
        if (e.target.classList.contains('btn-editar')) {
            const id = e.target.dataset.id;
            const response = await fetch(`${API_PRODUCTOS}?action=get_producto&id=${id}`);
            const producto = await response.json();

            document.getElementById('producto-id').value = producto.id;
            document.getElementById('nombre').value = producto.nombre;
            document.getElementById('descripcion').value = producto.descripcion;
            document.getElementById('precio').value = producto.precio;
            document.getElementById('stock').value = producto.stock;
            document.getElementById('emprendedor').value = producto.emprendedor_id;

            formContainer.classList.remove('hidden');
            productoForm.querySelector('h2').textContent = 'Editar Producto';

        } else if (e.target.classList.contains('btn-eliminar')) {
            const id = e.target.dataset.id;
            if (confirm('¿Estás seguro de que deseas eliminar este producto?')) {
                try {
                    const response = await fetch(`${API_PRODUCTOS}?action=delete_producto&id=${id}`, { method: 'POST' });
                    const result = await response.json();
                    alert(result.message);
                    cargarProductos();
                } catch (error) {
                    console.error('Error al eliminar producto:', error);
                }
            }
        }
    });

    searchInput.addEventListener('input', (e) => {
        const searchTerm = e.target.value.toLowerCase();
        const productosFiltrados = productosCache.filter(producto =>
            producto.nombre.toLowerCase().includes(searchTerm)
        );
        mostrarProductos(productosFiltrados);
    });

    // --- Inicialización ---

    function init() {
        cargarProductos();
        cargarEmprendedores();
    }

    init();
});
