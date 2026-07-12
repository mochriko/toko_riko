async function fetchJSON(url, opts) {
  const response = await fetch(url, opts);
  return response.json();
}

function formatRupiah(value) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
}

async function currentUser() {
  const result = await fetchJSON('api/auth.php?action=me');
  return result.user;
}

async function logoutUser() {
  await fetch('api/auth.php', {
    method: 'POST',
    body: new URLSearchParams({ action: 'logout' })
  });
  window.location.href = '/tokoriko/';
}

async function initNav() {
  const top = document.getElementById('top');
  if (!top) return;
  const user = await currentUser();
  if (user) {
    top.innerHTML = `<span>Halo <b>${user.username}</b> (${user.role})</span> | <a href="index.html">Home</a> | <a href="upload.html">Upload Bukti</a> ${user.role === 'admin' ? '| <a href="admin.html">Admin</a>' : '| <a href="dashboard.html">Dashboard</a>'} | <a href="#" id="logoutLink">Logout</a>`;
    document.getElementById('logoutLink').addEventListener('click', async function (e) {
      e.preventDefault();
      await logoutUser();
    });
  } else {
    top.innerHTML = `<a href="index.html">Home</a> | <a href="login.html">Login</a> | <a href="register.html">Register</a> | <a href="upload.html">Upload Bukti</a> | <a href="admin.html">Admin</a>`;
  }
}

function productInitials(name){
  return name.split(' ').slice(0,2).map(word => word[0]?.toUpperCase()||'').join('');
}
async function loadProductsIndex() {
  const r = await fetchJSON('api/products.php?action=list');
  const el = document.getElementById('products');
  el.innerHTML = '';
  r.products.forEach(p => {
    const card = document.createElement('div');
    card.className = 'product-card';
    const imageSrc = p.image && !p.image.startsWith('http') ? `uploads/${p.image}` : p.image;
    const imageHtml = imageSrc ? `<img class="product-image" src="${imageSrc}" alt="${p.name}" onerror="this.style.display='none'">` : `<div class="product-media">${productInitials(p.name)}</div>`;
    card.innerHTML = `<div class="product-thumb">${imageHtml}</div><div><div class="product-name">${p.name}</div><div class="product-meta"><span>${formatRupiah(p.price)}</span><span>Stok ${p.stock}</span></div><p>${p.description || 'Deskripsi belum tersedia'}</p></div><button data-id="${p.id}" class="add">Tambah ke keranjang</button>`;
    el.appendChild(card);
  });
  el.querySelectorAll('.add').forEach(b => b.addEventListener('click', async e => {
    const id = e.target.dataset.id;
    const fd = new URLSearchParams({ action: 'add', product_id: id, quantity: 1 });
    const res = await fetch('api/cart.php', { method: 'POST', body: fd });
    const j = await res.json();
    if (j.error) alert(j.error);
    else {
      await loadCart();
      alert('Produk berhasil ditambahkan ke keranjang');
    }
  }));
}

async function loadCart() {
  const r = await fetchJSON('api/cart.php?action=list');
  const el = document.getElementById('cart');
  el.innerHTML = '';
  if (!r.cart || r.cart.length === 0) {
    el.innerText = 'Keranjang kosong';
    return;
  }
  r.cart.forEach(i => {
    const d = document.createElement('div');
    d.innerHTML = `${i.name} x ${i.quantity} = ${formatRupiah(i.subtotal)} <button data-id="${i.id}" class="rem">Hapus</button>`;
    el.appendChild(d);
  });
  const c = document.createElement('div');
  c.innerHTML = `<b>Total: ${formatRupiah(r.total)}</b> <button id="checkout">Checkout</button>`;
  el.appendChild(c);
  el.querySelectorAll('.rem').forEach(b => b.addEventListener('click', async e => {
    const id = e.target.dataset.id;
    await fetch('api/cart.php', { method: 'POST', body: new URLSearchParams({ action: 'remove', product_id: id }) });
    loadCart();
  }));
  document.getElementById('checkout').addEventListener('click', async () => {
    const res = await fetch('api/cart.php', { method: 'POST', body: new URLSearchParams({ action: 'checkout' }) });
    const j = await res.json();
    if (j.error) {
      if (j.error === 'login required') {
        if (confirm('Login untuk melanjutkan?')) window.location.href = '/tokoriko/login.html';
      } else {
        alert(j.error);
      }
    } else {
      alert('Transaksi dibuat. ID: ' + j.transaction_id + '. Silakan upload bukti pembayaran di halaman Upload.');
      loadCart();
    }
  });
}

async function loadCheckoutPage(){
  await loadCart();
  const cartSection = document.getElementById('checkoutItems');
  const totalSection = document.getElementById('checkoutTotal');
  if (!cartSection || !totalSection) return;
  const r = await fetchJSON('api/cart.php?action=list');
  cartSection.innerHTML = '';
  if (!r.cart || r.cart.length === 0) {
    cartSection.innerHTML = '<div class="message">Keranjang kosong.</div>';
    totalSection.innerText = '';
    return;
  }
  r.cart.forEach(item => {
    const div = document.createElement('div');
    div.className = 'cart-item';
    div.innerHTML = `<div>${item.name} <input type="number" min="1" class="qty" data-id="${item.id}" value="${item.quantity}" style="width:70px;margin-left:8px;"></div><div class="subtotal">${formatRupiah(item.subtotal)}</div>`;
    cartSection.appendChild(div);
  });
  // quantity change handlers
  cartSection.querySelectorAll('.qty').forEach(inp => inp.addEventListener('change', async (e) => {
    const id = e.target.dataset.id;
    let q = parseInt(e.target.value) || 0;
    if (q < 0) q = 0;
    const res = await fetch('api/cart.php', { method: 'POST', body: new URLSearchParams({ action: 'update', product_id: id, quantity: q }) });
    const j = await res.json();
    if (j.error) { alert(j.error); await loadCheckoutPage(); return; }
    await loadCheckoutPage();
  }));
  totalSection.innerHTML = `<strong>Total:</strong> ${formatRupiah(r.total)}`;
}
async function pageLoad() {
  await initNav();
  if (document.getElementById('products')) {
    await loadProductsIndex();
    await loadCart();
  }
  if (document.getElementById('checkoutItems')) {
    await loadCheckoutPage();
    const btn = document.getElementById('checkoutButton');
    if (btn) {
      btn.addEventListener('click', async () => {
        const res = await fetch('api/cart.php', { method: 'POST', body: new URLSearchParams({ action: 'checkout' }) });
        const j = await res.json();
        if (j.error) {
          if (j.error === 'login required') {
            if (confirm('Login untuk melanjutkan?')) window.location.href = '/tokoriko/login.html';
          } else {
            alert(j.error);
          }
        } else {
          alert('Transaksi dibuat. ID: ' + j.transaction_id + '. Silakan upload bukti pembayaran di halaman Upload.');
          loadCheckoutPage();
        }
      });
    }
  }
}

pageLoad();
