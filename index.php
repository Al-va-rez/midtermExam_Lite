<?php
session_start();
// *access control
if (!isset($_SESSION['username']) || $_SESSION['is_suspended']) {
  header("Location: login.php");
} else if (!$_SESSION['is_cashier']) {
  header("Location: superAdmin/all_Cashiers.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/core-js-bundle@3.33.3/minified.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
</head>
<body>
  <!-- *NAVBAR -->
  <nav class="navbar navbar-light bg-light border-bottom shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
      <span class="navbar-brand fw-bold">Cashier Dashboard</span>
      <button id="logoutBtn" class="btn btn-outline-danger">Logout</button>
    </div>
  </nav>
  <!-- /NAVBAR -->


  <!-- *MAIN LAYOUT -->
  <div class="container my-4">
    <div class="row g-0 flex-nowrap vh-100">
      <!-- *MENU CONTAINER -->
      <div class="col-md-9 pe-4 overflow-auto">
        <div class="bg-danger text-white p-3 mb-3 fw-bold fs-5">Menu</div>

        <!-- header -->
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h6 class="mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h6>
          <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addToMenuModal">+ Add Product</button>
        </div>

        <!-- search -->
        <input type="text" id="searchProduct" class="form-control mb-3" placeholder="Search products...">

        <!-- items -->
        <div id="menuContainer" class="row g-4">
          <!-- Cards will be generated dynamically by JS -->
        </div>
      </div>
    </div>
  </div>
  <!-- /MAIN LAYOUT -->


  <!-- *ADD MENU ITEM MODAL -->
  <div class="modal fade" id="addToMenuModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Add New Product</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form id="registerForm">
            <div class="row g-3">
              <!-- *added by -->
              <input type="hidden" id="addedBy" value="<?= $_SESSION['username'] ?>">
              <!-- *name -->
              <div class="col-md-6">
                <label class="form-label fw-medium">Name</label>
                <input type="text" id="itemName" class="form-control" placeholder="name">
              </div>
              <!-- *price -->
              <div class="col-md-6">
                <label class="form-label fw-medium">Price</label>
                <input type="number" id="itemPrice" class="form-control" placeholder="price">
              </div>
              <!-- *image -->
              <div class="col-md-12">
                <label class="form-label fw-medium">Image</label>
                <input type="file" id="itemImage" class="form-control" required>
              </div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <!-- *add modal buttons -->
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button type="button" id="addMenuItem" class="btn btn-primary">Save</button>
        </div>
      </div>
    </div>
  </div>
  <!-- /ADD MENU ITEM MODAL -->


  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const addToMenuModal = new bootstrap.Modal(document.getElementById('addToMenuModal'));
      const logoutBtn = document.getElementById('logoutBtn');
      const addMenuItem = document.getElementById('addMenuItem');
      let selectedItemId = null;
      

      // MENU
      // *fetch menu items
      async function showMenu(query = '') {
        try {
          const response = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'getMenu', search: query })
          });

          const result = await response.json();

          if (result.status === 'success') {
            const container = document.getElementById('menuContainer');
            container.innerHTML = "";

            if (result.menu.length > 0) {
              let cardsHtml = '';
              result.menu.forEach((row) => {
                cardsHtml += `
                  <div class="col-sm-6 col-md-4 col-lg-3">
                    <div class="card h-100 text-center">
                      <img src="images/${row.img_src}" class="card-img-top img-fluid" alt="${row.item_name}">
                      <div class="card-body d-flex flex-column">
                        <div class="card-title mb-1 d-flex align-items-center position-relative">
                          <h6 class="flex-grow-1 text-center m-0 w-100">${row.item_name}</h6>
                          <button class="btn btn-sm btn-outline-info px-2 infoBtn position-absolute end-0 me-1"
                            data-id="${row.id}"
                            data-user="${row.added_by}"
                            data-date="${row.date_added}"
                            title="View Info">
                            <i class="bi bi-info-circle"></i>
                          </button>
                        </div>
                        
                        <p class="text-muted small mb-2">₱${row.item_price}</p>

                        <div class="d-flex justify-content-center align-items-center gap-2 mb-2">
                          <input type="number" class="form-control form-control-sm text-center qtyInput w-50" min="1" value="1" data-itemId="${row.id}">
                          <button type="button" class="btn btn-sm btn-danger addToCartBtn flex-shrink-0"data-itemId="${row.id}" data-itemName="${row.item_name}" data-itemPrice="${row.item_price}">
                            Add to order
                          </button>
                        </div>

                        <div class="mt-auto d-flex justify-content-center gap-2">
                          <button type="button" class="btn btn-sm btn-primary updateBtn" data-bs-toggle="modal"
                            data-bs-target="#updateMenuItemModal" data-itemId="${row.id}" data-itemName="${row.item_name}"
                            data-itemPrice="${row.item_price}">Update</button>
                          <button type="button" class="btn btn-sm btn-secondary deleteBtn" data-bs-toggle="modal"
                            data-bs-target="#deleteMenuItemModal" data-itemId="${row.id}">Delete</button>
                        </div>
                        
                      </div>
                    </div>
                  </div>
                `;
              });

              container.innerHTML = cardsHtml;
            } else {
              container.innerHTML = `<div class="col-12 text-center text-muted">No records found</div>`;
            }
          } else {
            Swal.fire({
              icon: 'Error',
              title: 'Something went wrong',
              text: result.message,
              confirmButtonText: 'OK'
            });
          }

        } catch (error) {
          Swal.fire({
            icon: 'Error',
            title: 'FETCH ERROR',
            text: error.message,
            confirmButtonText: 'OK'
          });
        }
      }
      
      // *show records
      showMenu('');

      // *search records
      document.getElementById('searchProduct').addEventListener('input', e => showMenu(e.target.value.trim()));

      // *display record details
      document.addEventListener('click', (e) => {
        const infoBtn = e.target.closest('.infoBtn');
        if (!infoBtn) return;

        const addedBy = infoBtn.dataset.user || 'Unknown';
        const dateAdded = infoBtn.dataset.date || 'Not available';

        Swal.fire({
          icon: 'info',
          title: 'Item Information',
          html: `
            <p><strong>Added by:</strong> ${addedBy}</p>
            <p><strong>Date added:</strong> ${new Date(dateAdded).toLocaleString()}</p>
          `,
          confirmButtonText: 'OK'
        });
      });


      // *add menu item modal
      addMenuItem.addEventListener('click', async (e) => {
        e.preventDefault();

        const data = new FormData();
        data.append('action', 'createMenuItem');
        data.append('added_by', document.getElementById('addedBy').value);
        data.append('item_name', document.getElementById('itemName').value);
        data.append('item_price', document.getElementById('itemPrice').value);
        data.append('image', document.getElementById('itemImage').files[0]);

        try {
          const response = await fetch('api.php', {
            method: 'POST',
            body: data
          });

          const result = await response.json();
          
          if (result.status === 'success') {
            Swal.fire({
              icon: 'success',
              title: result.status.toUpperCase(),
              text: result.message,
              timer: 3000,
              timerProgressBar: true,
              confirmButtonText: 'OK'
            }).then(() => { // data.bs.dismiss attribute is removed on save button to keep modal on screen during input validations, so this is the workaround
              addToMenuModal.hide();
              document.getElementById('registerForm').reset()
            });
            showMenu('');

          } else {
            Swal.fire({
              icon: 'Error',
              title: 'Response made, but something went wrong',
              text: result.message,
              confirmButtonText: 'OK'
            });
          }
        } catch (error) {
          Swal.fire({
            icon: 'Error',
            title: 'FETCH ERROR',
            text: error.message,
            confirmButtonText: 'OK'
          });
        }
      });
      
      // *reset form inputs when cancelling adding of item midway
      document.getElementById('addToMenuModal').addEventListener('hidden.bs.modal', () => {
        document.getElementById('registerForm').reset();
      });
      
      // *logout
      logoutBtn.addEventListener('click', async () => {
        try {
          const response = await fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'logout' })
          });

          const result = await response.json();

          if (result.status === 'success') {
            Swal.fire({
              icon: 'success',
              title: result.status.toUpperCase(),
              text: result.message,
              timer: 1500,
              timerProgressBar: true,
              showConfirmButton: false
            });
            setTimeout(() => window.location.href = 'login.php', 1500);

          } else {
            Swal.fire({
              icon: 'Error',
              title: 'Something went wrong',
              text: result.message,
              confirmButtonText: 'OK'
            });
          }
        } catch (error) {
          Swal.fire({
            icon: 'Error',
            title: 'FETCH ERROR',
            text: error.message,
            confirmButtonText: 'OK'
          });
        }
      });
    });
  </script>
</body>
</html>
