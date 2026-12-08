(() => {
  const cfg = window.FLEUR_CONFIG || {};
  const api = cfg.apiBase || 'api/v1';
  const source = cfg.source || 'website';
  const kiosk = source === 'kiosk';
  const $ = (selector) => document.querySelector(selector);
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const money = (value) => '₱' + Number(value || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
  const state = { products: [], cart: new Map(), category: 'all', latestQuote: null, resetTimer: null, idleTimer: null, orderRequestKey: null };

  async function request(url, options = {}) {
    const response = await fetch(url, { credentials: 'same-origin', ...options, headers: { ...(options.body ? {'Content-Type':'application/json'} : {}), ...(options.headers || {}) } });
    const data = await response.json().catch(() => ({success:false,message:'The server returned an unreadable response.'}));
    if (!response.ok || data.success === false) throw new Error(data.message || 'The request could not be completed.');
    return data;
  }

  function toast(message, type='info') {
    const host = $('#toastArea'); if (!host) return;
    const el = document.createElement('div');
    el.className = `alert ${type === 'error' ? 'alert-danger' : type === 'success' ? 'alert-success' : 'alert-light'} shadow-sm`;
    el.style.minWidth = '250px'; el.textContent = message; host.appendChild(el);
    setTimeout(() => el.remove(), 3800);
  }

  function productCard(p) {
    const out = p.stock < 1;
    return `<div class="col-6 col-md-4 col-xl-3"><article class="product-card"><div class="product-art"><span>${escapeHtml(p.icon)}</span></div><div class="product-body"><div class="d-flex justify-content-between align-items-start gap-2"><h3 class="product-title">${escapeHtml(p.name)}</h3><span class="badge rounded-pill text-bg-light">${escapeHtml(p.category)}</span></div><p class="product-desc">${escapeHtml(p.description || p.color_label || '')}</p><div class="d-flex justify-content-between align-items-center gap-2"><div><div class="product-price">${money(p.price)}</div><div class="stock-label ${out?'out':''}">${out?'Out of stock':`${p.stock} ${escapeHtml(p.unit_label)} available`}</div></div><button class="mini-add" type="button" data-add="${p.id}" aria-label="Add ${escapeHtml(p.name)}" ${out?'disabled':''}>+</button></div></div></article></div>`;
  }

  function renderProducts() {
    const grid = $('#productGrid'); if (!grid) return;
    const list = state.products.filter(p => state.category === 'all' || p.category === state.category);
    grid.innerHTML = list.length ? list.map(productCard).join('') : '<div class="col-12"><div class="empty-state">No products are currently listed in this category.</div></div>';
  }

  function renderBuilder() {
    const target = $('#builderOptions'); if (!target) return;
    const groups = [
      ['flower', 'Flowers'], ['wrapping', 'Wrapping'], ['ribbon', 'Ribbons'], ['decoration', 'Decorations'], ['bouquet', 'Ready-made bouquets']
    ];
    target.innerHTML = groups.map(([key, label]) => {
      const list = state.products.filter(p => p.category === key);
      if (!list.length) return '';
      return `<div class="builder-category">${label}</div>${list.map(p => {
        const qty = state.cart.get(p.id)?.quantity || 0;
        return `<div class="builder-item"><div class="emoji">${escapeHtml(p.icon)}</div><div class="detail"><strong>${escapeHtml(p.name)}</strong><small>${money(p.price)} / ${escapeHtml(p.unit_label)} · ${p.stock} available</small></div><div class="qty-control"><button type="button" data-qty="${p.id}" data-delta="-1" aria-label="Remove one">−</button><span>${qty}</span><button type="button" data-qty="${p.id}" data-delta="1" aria-label="Add one" ${p.stock<1?'disabled':''}>+</button></div></div>`;
      }).join('')}`;
    }).join('') || '<div class="empty-state mt-3">There are no active products yet.</div>';
  }

  function renderCart(refresh = true) {
    const target = $('#cartItems'); if (!target) return;
    const items = [...state.cart.values()];
    if (!items.length) target.innerHTML = '<div class="empty-state">Your selection is empty. Add flowers or a bouquet to begin.</div>';
    else target.innerHTML = items.map(item => `<div class="cart-line"><span>${escapeHtml(item.icon)}</span><div class="cart-info"><strong>${escapeHtml(item.name)}</strong><small>${item.quantity} × ${money(item.price)}</small></div><div class="text-end fw-bold">${money(item.quantity*item.price)}<br><button class="cart-remove" type="button" data-remove="${item.id}">Remove</button></div></div>`).join('');
    const total = items.reduce((sum,item) => sum + item.price*item.quantity,0);
    $('#cartTotal').textContent = money(total);
    const preview = $('#previewFlowers');
    if (preview) {
      const visualItems = items.filter(i => ['flower','bouquet'].includes(i.category));
      const symbols = visualItems.flatMap(i => Array(Math.min(i.quantity,3)).fill(i.icon)).slice(0,12);
      preview.innerHTML = symbols.length ? symbols.map(icon=>`<span>${escapeHtml(icon)}</span>`).join('') : '<span>🌷</span><span>🌹</span><span>🌼</span>';
    }
    renderBuilder();
    if (refresh) refreshQuote();
  }

  function addProduct(id, delta=1) {
    const p = state.products.find(x => Number(x.id) === Number(id)); if (!p) return;
    const current = state.cart.get(p.id)?.quantity || 0;
    const next = current + delta;
    if (next > p.stock) { toast(`Only ${p.stock} ${p.unit_label}(s) of ${p.name} are available.`, 'error'); return; }
    if (next <= 0) state.cart.delete(p.id);
    else state.cart.set(p.id, {...p, quantity:next});
    state.orderRequestKey = null;
    renderCart();
    if (delta > 0) toast(`${p.name} added to your arrangement.`, 'success');
  }

  let quoteTimer;
  async function refreshQuote() {
    clearTimeout(quoteTimer);
    quoteTimer = setTimeout(async () => {
      const items = [...state.cart.values()].map(i=>({product_id:i.id,quantity:i.quantity}));
      if (!items.length) { state.latestQuote=null; updateBudget(0); return; }
      try {
        const data = await request(`${api}/quotes.php`, {method:'POST',body:JSON.stringify({items,budget:$('#budgetInput')?.value || null})});
        state.latestQuote=data.data;
        for (const line of (data.data.items || [])) {
          const chosen=state.cart.get(Number(line.product_id));
          if (chosen) chosen.price=Number(line.unit_price);
          const catalog=state.products.find(p=>Number(p.id)===Number(line.product_id));
          if (catalog) catalog.price=Number(line.unit_price);
        }
        renderCart(false); renderProducts(); $('#cartTotal').textContent=money(data.data.total); updateBudget(data.data.total);
      } catch (err) { updateBudget(null,err.message); }
    }, 180);
  }

  function updateBudget(total, error='') {
    const msg=$('#budgetMessage'); if(!msg) return;
    const budget=Number($('#budgetInput')?.value || 0);
    if (error) { msg.textContent=error; msg.className='small text-danger mt-1'; return; }
    if (!budget) { msg.textContent='Set a budget to check whether your current arrangement fits.'; msg.className='small text-secondary mt-1'; }
    else if (total === null) { msg.textContent='Unable to verify your current selection.'; msg.className='small text-danger mt-1'; }
    else if (total <= budget) { msg.textContent=`Within budget - ${money(budget-total)} remaining.`; msg.className='small text-success mt-1'; }
    else { msg.textContent=`Over budget by ${money(total-budget)}. Adjust your selection to fit.`; msg.className='small text-danger mt-1'; }
  }

  function setMinDate() {
    const input=$('#scheduleDate'); if (!input) return;
    const now=new Date(); const local=new Date(now.getTime()-now.getTimezoneOffset()*60000).toISOString().slice(0,10);
    input.min=local; if (!input.value) input.value=local;
  }

  async function loadScheduleSlots() {
    const date=$('#scheduleDate')?.value;
    const fulfillment=$('#fulfillment')?.value || 'pickup';
    const select=$('#scheduleTime');
    const message=$('#scheduleMessage');
    if (!select || !date) return;
    select.disabled=true;
    select.innerHTML='<option value="">Checking available time windows...</option>';
    try {
      const result=await request(`${api}/schedules.php?date=${encodeURIComponent(date)}&fulfillment=${encodeURIComponent(fulfillment)}`);
      const available=result.data.filter(slot=>slot.available);
      select.innerHTML='<option value="">Choose a time window</option>'+result.data.map(slot=>`<option value="${escapeHtml(slot.time)}" ${slot.available?'':'disabled'}>${escapeHtml(formatTime(slot.time))} · ${slot.remaining} slot(s) left ${slot.available?'':'(fully booked)'}</option>`).join('');
      select.disabled=available.length===0;
      if(message) message.textContent=available.length ? `${available.length} time window(s) available for this date.` : 'No time windows remain for this date. Please choose another date.';
    } catch(err) {
      select.innerHTML='<option value="">Schedule unavailable</option>';
      if(message) message.textContent=err.message;
    }
  }

  function formatTime(value) {
    const [hour,minute]=value.split(':').map(Number);
    const suffix=hour>=12?'PM':'AM'; const h=hour%12||12;
    const next=(hour+2)%24; const nextSuffix=next>=12?'PM':'AM'; const nh=next%12||12;
    return `${h}:${String(minute).padStart(2,'0')} ${suffix} - ${nh}:${String(minute).padStart(2,'0')} ${nextSuffix}`;
  }

  function clearSessionForm() {
    state.cart.clear(); state.orderRequestKey=null; renderCart();
    $('#checkoutForm')?.reset(); setMinDate(); loadScheduleSlots();
    $('#addressWrap')?.classList.add('d-none');
    if ($('#deliveryAddress')) $('#deliveryAddress').required=false;
    if ($('#orderResult')) $('#orderResult').innerHTML='';
    if ($('#trackResult')) $('#trackResult').innerHTML='';
    if ($('#trackCode')) $('#trackCode').value='';
    if ($('#budgetInput')) $('#budgetInput').value=''; updateBudget(0);
  }

  async function submitOrder(event) {
    event.preventDefault();
    const items=[...state.cart.values()].map(i=>({product_id:i.id,quantity:i.quantity}));
    if (!items.length) { toast('Add at least one flower or bouquet before checkout.','error'); return; }
    const budget=Number($('#budgetInput')?.value || 0);
    if (budget > 0) {
      try { const fresh=await request(`${api}/quotes.php`,{method:'POST',body:JSON.stringify({items,budget})}); state.latestQuote=fresh.data; if (fresh.data.total > budget) { toast('Your selection is above the budget you entered. Adjust it before ordering.','error'); return; } }
      catch(err) { toast(err.message,'error'); return; }
    }
    const fulfillment=$('#fulfillment').value;
    if (!state.orderRequestKey) state.orderRequestKey = (window.crypto?.randomUUID ? crypto.randomUUID() : `fleur-${Date.now()}-${Math.random().toString(16).slice(2)}`);
    const payload={
      source, customer_name:$('#customerName').value.trim(), phone:$('#customerPhone').value.trim(), email:$('#customerEmail').value.trim(),
      fulfillment_method:fulfillment, delivery_address:$('#deliveryAddress').value.trim(), scheduled_date:$('#scheduleDate').value,
      scheduled_time:$('#scheduleTime').value, notes:$('#orderNotes').value.trim(), items,
      idempotency_key: state.orderRequestKey
    };
    const button=$('#submitOrder'); const old=button.innerHTML; let orderSubmitted=false; button.disabled=true; button.textContent='Submitting...';
    try {
      const result=await request(`${api}/orders.php`,{method:'POST',body:JSON.stringify(payload)});
      const order=result.data;
      $('#orderResult').innerHTML=`<div class="alert alert-success rounded-4"><div class="fw-bold fs-5">Your order has been received! 🌷</div><div class="mt-1">Reference: <strong>${escapeHtml(order.order_code)}</strong></div><div>Status: <span class="status-pill">${escapeHtml(order.status)}</span></div><div class="mt-2">Estimated total: <strong>${money(order.total)}</strong></div><div class="small mt-2">Please keep your reference. The shop will review and confirm your order.</div>${kiosk?'<button type="button" class="btn btn-outline-fleur btn-sm mt-3" id="newKioskOrder">Start a new customer session</button>':''}</div>`;
      state.cart.clear(); state.orderRequestKey=null; renderCart();
      if (kiosk) { $('#checkoutForm')?.reset(); setMinDate(); $('#addressWrap')?.classList.add('d-none'); $('#deliveryAddress').required=false; loadScheduleSlots(); }
      orderSubmitted=true; $('#submitOrder').disabled=true;
      if (kiosk) {
        $('#newKioskOrder')?.addEventListener('click',()=>{clearSessionForm();$('#submitOrder').disabled=false;window.scrollTo({top:0,behavior:'smooth'});});
        clearTimeout(state.resetTimer); state.resetTimer=setTimeout(()=>{clearSessionForm();$('#submitOrder').disabled=false;window.scrollTo({top:0,behavior:'smooth'});},60000);
      } else if ($('#trackCode')) $('#trackCode').value=order.order_code;
    } catch(err) { toast(err.message,'error'); }
    finally { if ($('#submitOrder')) { $('#submitOrder').disabled=orderSubmitted; $('#submitOrder').innerHTML=old; } }
  }

  async function trackOrder(event) {
    event.preventDefault(); const code=$('#trackCode').value.trim().toUpperCase();
    $('#trackResult').innerHTML='<div class="small text-secondary">Checking order status...</div>';
    try {
      const result=await request(`${api}/order-status.php?code=${encodeURIComponent(code)}`); const o=result.data;
      $('#trackResult').innerHTML=`<div class="alert alert-light border rounded-4 mb-0"><div class="d-flex justify-content-between flex-wrap gap-2"><strong>${escapeHtml(o.order_code)}</strong><span class="status-pill">${escapeHtml(o.status)}</span></div><div class="small text-secondary mt-2">${escapeHtml(o.fulfillment_method)} · ${escapeHtml(o.scheduled_date)} · ${escapeHtml(o.scheduled_time)}</div></div>`;
    } catch(err) { $('#trackResult').innerHTML=`<div class="alert alert-danger rounded-4 mb-0">${escapeHtml(err.message)}</div>`; }
  }

  function startKioskIdleTimer() {
    if (!kiosk) return;
    const reset=()=>{ clearTimeout(state.idleTimer); state.idleTimer=setTimeout(()=>{clearSessionForm();$('#submitOrder').disabled=false;window.scrollTo({top:0,behavior:'smooth'});toast('Kiosk session reset for the next customer.');},180000); };
    ['click','keydown','touchstart','input'].forEach(event=>document.addEventListener(event,reset,{passive:true})); reset();
    $('#kioskRestart')?.addEventListener('click',()=>{clearSessionForm();$('#submitOrder').disabled=false;window.scrollTo({top:0,behavior:'smooth'});toast('Kiosk session cleared.');reset();});
  }

  async function init() {
    try {
      const result=await request(`${api}/products.php`); state.products=result.data;
      renderProducts(); renderBuilder();
    } catch(err) {
      $('#productGrid').innerHTML=`<div class="col-12"><div class="alert alert-danger">Cannot load the catalog: ${escapeHtml(err.message)}. Check the database connection.</div></div>`;
      $('#builderOptions').innerHTML='<div class="empty-state">Catalog unavailable.</div>';
    }
    $('#categoryTabs')?.addEventListener('click',e=>{const btn=e.target.closest('[data-category]');if(!btn)return;state.category=btn.dataset.category;document.querySelectorAll('.category-btn').forEach(b=>b.classList.toggle('active',b===btn));renderProducts();});
    $('#productGrid')?.addEventListener('click',e=>{const btn=e.target.closest('[data-add]');if(btn)addProduct(Number(btn.dataset.add),1);});
    $('#builderOptions')?.addEventListener('click',e=>{const btn=e.target.closest('[data-qty]');if(btn)addProduct(Number(btn.dataset.qty),Number(btn.dataset.delta));});
    $('#cartItems')?.addEventListener('click',e=>{const btn=e.target.closest('[data-remove]');if(btn){state.cart.delete(Number(btn.dataset.remove));state.orderRequestKey=null;renderCart();}});
    $('#clearCart')?.addEventListener('click',()=>{state.cart.clear();state.orderRequestKey=null;renderCart();});
    $('#budgetInput')?.addEventListener('input',()=>refreshQuote());
    $('#fulfillment')?.addEventListener('change',()=>{const delivery=$('#fulfillment').value==='delivery';$('#addressWrap').classList.toggle('d-none',!delivery);$('#deliveryAddress').required=delivery;loadScheduleSlots();});
    $('#scheduleDate')?.addEventListener('change',loadScheduleSlots);
    $('#checkoutForm')?.addEventListener('submit',submitOrder);
    $('#trackForm')?.addEventListener('submit',trackOrder);
    setMinDate(); renderCart(); loadScheduleSlots(); startKioskIdleTimer();
  }
  document.addEventListener('DOMContentLoaded',init);
})();
