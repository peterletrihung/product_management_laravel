<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <style>
      .custom-table > tbody > tr:nth-of-type(odd) > * {
        background-color: #fffafa;
      }

      .custom-table > tbody > tr:nth-of-type(even) > * {
        background-color: #ffffff;
      }

      .total-row td {
        color: #1e3a8a;
        font-weight: 600;
      }
    </style>
  </head>

  <body>
    <div class="container py-5">
      <h1 class="mb-4">
        Product Management (Laravel Follow-up Skills Test)
      </h1>

      <div class="card mb-4">
        <div class="card-body">
          <form id="productForm">
            <div class="mb-3">
              <label class="form-label">Product name</label>
              <input
                type="text"
                class="form-control"
                id="product_name"
                name="product_name"
                required
              />
            </div>

            <div class="mb-3">
              <label class="form-label">Quantity in stock</label>
              <input
                type="number"
                class="form-control"
                id="quantity"
                name="quantity"
                min="0"
                step="1"
                required
              />
            </div>

            <div class="mb-3">
              <label class="form-label">Price per item</label>
              <input
                type="number"
                class="form-control"
                id="price"
                name="price"
                min="0"
                step="0.01"
                required
              />
            </div>

            <button
              type="submit"
              class="btn btn-primary"
            >
              Add Product
            </button>
          </form>
        </div>
      </div>

      <div id="message"></div>

      <div class="table-responsive">
        <table class="table table-bordered table-striped custom-table">
          <thead class="table-primary">
            <tr>
                <th>Product name</th>
                <th>Quantity in stock</th>
                <th>Price per item</th>
                <th>Datetime submitted</th>
                <th>Total value</th>
                <th>Action</th>
            </tr>
          </thead>
          <tbody id="productTableBody" />
          <tfoot>
            <tr class="total-row">
              <td colspan="4" class="text-end">Sum total:</td>
              <td id="totalAmount" colspan="2">0.00</td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <script>
      const productForm = document.getElementById('productForm');
      const productTableBody = document.getElementById('productTableBody');
      const totalAmount = document.getElementById('totalAmount');
      const message = document.getElementById('message');
      const quantityInput = document.getElementById('quantity');

      quantityInput.addEventListener('keydown', function (event) {
        if (event.key === '.' || event.key === ',') {
          event.preventDefault();
        }
      });

      function formatNumber(number)
      {
        // return Number(number).toFixed(2);
        return Number(number).toLocaleString('en-US', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
      }

      function formatText(value)
      {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
      }

      function renderProducts(products)
      {
        productTableBody.innerHTML = '';
        let total = 0;

        products.forEach(product =>
        {
          const productTotal = Number(product.quantity) * Number(product.price);
          total += productTotal;

          const row = document.createElement('tr');
          row.innerHTML = `
            <td>${formatText(product.product_name)}</td>
            <td>${product.quantity}</td>
            <td>$${formatNumber(product.price)}</td>
            <td>${product.datetime_submitted}</td>
            <td>$${formatNumber(productTotal)}</td>
            <td>
              <button
                type="button"
                class="btn btn-sm btn-warning me-1"
                onclick="getProductById('${product.id}')"
              >
                Edit
              </button>
              <button
                type="button"
                class="btn btn-sm btn-danger"
                onclick="deleteProduct('${product.id}')"
              >
                Delete
              </button>
            </td>
          `;

          productTableBody.appendChild(row);
        });
        totalAmount.textContent = `$${formatNumber(total)}`;
      }

      function showMessage(text, type)
      {
        message.innerHTML = `
            <div class="alert alert-${type}">
                ${text}
            </div>
        `;
        setTimeout(() => {
            message.innerHTML = '';
        }, 3000);
      }

      async function loadProducts()
      {
        try {
          const response = await fetch('/products');
          if (!response.ok) {
              throw new Error('Failed to load products.');
          }
          const products = await response.json();
          renderProducts(products);
        } catch (error) {
          console.error(error);
          showMessage(
            'Failed to load products.',
            'danger'
          );
        }
      }

      //[BEGIN] Handle form submission for adding/updating products
      async function handleProductSubmit(event)
      {
        event.preventDefault();
        const productId = productForm.dataset.productId;
        let url = '/products';
        let method = 'POST';
        if (productId) {
          url = `/products/${productId}`;
          method = 'PUT';
        }

        const formData = new FormData(productForm);
        try {
          const response = await fetch(url, {
              method: method,
              headers: {
                  'Accept': 'application/json',
                  'X-CSRF-TOKEN': '{{ csrf_token() }}'
              },
              body: formData
          });

          const data = await response.json();
          if (!response.ok) {
            if (response.status === 422) {
                const errors = Object.values(data.errors).flat().join('<br>');
                throw new Error(errors);
            }
            throw new Error(data.message || 'Unable to process the request.');
          }

          showMessage(
              productId ? 'Product updated successfully.' : 'Product added successfully.',
              'success'
          );

          productForm.reset();
          delete productForm.dataset.productId;
          document.querySelector('#productForm button[type="submit"]').textContent = 'Add Product';
          await loadProducts();
        } catch (error) {
          console.error(error);
          showMessage(error.message, 'danger');
        }
      }
      productForm.addEventListener('submit', handleProductSubmit);
      //[END] Handle form submission for adding/updating products

      function getProductById(id)
      {
        fetch('/products')
        .then(response => response.json())
        .then(products => {
          const product = products.find(item => item.id === id);
          if (!product) {
            showMessage('Product not found.', 'danger');
            return;
          }

          document.getElementById('product_name').value = product.product_name;
          document.getElementById('quantity').value = product.quantity;
          document.getElementById('price').value = product.price;
          document.querySelector('#productForm button[type="submit"]').textContent = 'Update Product';
          window.scrollTo({top: 0, behavior: 'smooth'});
          productForm.dataset.productId = product.id;
        }).catch(error => {
          console.error(error);
          showMessage('Failed to load product.', 'danger');
        });
      }

      async function deleteProduct(id)
      {
        const confirmed = confirm('Do you want to delete this product?');
        if (!confirmed) return;

        try {
          const response = await fetch(
            `/products/${id}`,
            {
              method: 'DELETE',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
              }
            }
          );

          const data = await response.json();
          if (!response.ok) {
            throw new Error(data.message || 'Failed to delete product.');
          }

          showMessage('Product deleted successfully.', 'success');
          await loadProducts();
        } catch (error) {
          console.error(error);
          showMessage(error.message, 'danger');
        }
      }

      loadProducts();
    </script>
  </body>
</html>