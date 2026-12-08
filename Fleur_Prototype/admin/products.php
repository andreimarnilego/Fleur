<?php
require_once __DIR__ . '/../includes/functions.php'; require_admin_page();
$adminPage='products';
$products=db()->query('SELECT * FROM products ORDER BY FIELD(category,"bouquet","flower","wrapping","ribbon","decoration"),name')->fetchAll();
require __DIR__ . '/_header.php';
?>
<div class="table-card"><div class="mb-3"><h2 class="h5 mb-1">Catalog and inventory</h2><div class="small text-secondary">Update prices, adjust stock, or deactivate a product. Changes are shared by the customer website and kiosk.</div></div><div id="productFeedback" aria-live="polite"></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Product</th><th>Category</th><th>Price (₱)</th><th>Current stock</th><th>Stock change</th><th>Active</th><th>Save</th></tr></thead><tbody><?php foreach($products as $p): ?><tr data-product-row="<?= (int)$p['id'] ?>"><td><div class="fw-bold"><?= e($p['icon']) ?> <?= e($p['name']) ?></div><div class="small text-secondary"><?= e($p['sku']) ?> · <?= e($p['unit_label']) ?></div></td><td><span class="badge text-bg-light"><?= e($p['category']) ?></span></td><td style="width:120px"><input class="form-control form-control-sm product-price" type="number" step="0.01" min="0" value="<?= e($p['price']) ?>" required></td><td class="fw-bold product-stock"><?= (int)$p['stock'] ?></td><td style="width:130px"><input class="form-control form-control-sm stock-delta" type="number" step="1" value="0" title="Positive to add; negative to remove"></td><td><div class="form-check"><input class="form-check-input product-active" type="checkbox" <?= $p['is_active']?'checked':'' ?>></div></td><td><button class="btn btn-outline-fleur btn-sm save-product" type="button" data-product-id="<?= (int)$p['id'] ?>">Save</button></td></tr><?php endforeach; ?></tbody></table></div><div class="small text-secondary mt-2">For stock change, enter a positive number to receive inventory or a negative number for spoilage / manual deductions.</div></div>
<script>
const FLEUR_API_BASE=<?= json_encode(BASE_URL.'/api/v1') ?>;
const FLEUR_CSRF=<?= json_encode(csrf_token()) ?>;
const feedback=document.getElementById('productFeedback');
async function adminApi(url,method,payload){const r=await fetch(url,{method,credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':FLEUR_CSRF},body:JSON.stringify(payload)});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.message||'The update failed.');return j;}
document.querySelectorAll('.save-product').forEach(button=>button.addEventListener('click',async()=>{
 const row=button.closest('tr');const id=Number(button.dataset.productId);const price=Number(row.querySelector('.product-price').value);const delta=Number(row.querySelector('.stock-delta').value||0);const active=row.querySelector('.product-active').checked?1:0;
 if(!Number.isFinite(price)||price<0||!Number.isInteger(delta)||Math.abs(delta)>1000){feedback.innerHTML='<div class="alert alert-danger">Enter a valid price and a whole-number stock adjustment between -1000 and 1000.</div>';return;}
 button.disabled=true;button.textContent='Saving...';
 try{
   const result=await adminApi(FLEUR_API_BASE+'/admin/products.php','PATCH',{product_id:id,price,is_active:active,quantity_change:delta,note:'Manual inventory adjustment from admin portal'});
   row.querySelector('.product-stock').textContent=result.data.stock;
   row.querySelector('.stock-delta').value=0;
   feedback.innerHTML='<div class="alert alert-success">Product details and any stock changes were saved. Both customer channels now use the updated catalog.</div>';
 }catch(err){feedback.innerHTML=`<div class="alert alert-danger">${String(err.message).replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":'&#39;'}[c]))}</div>`;}
 finally{button.disabled=false;button.textContent='Save';}
}));
</script>
<?php require __DIR__ . '/_footer.php'; ?>
