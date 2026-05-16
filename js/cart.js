/* cart.js — Doucha's Craft */
const CART_KEY = 'doucha_cart';

function getCart()   { try{return JSON.parse(localStorage.getItem(CART_KEY)||'[]');}catch(e){return[];} }
function saveCart(c) { localStorage.setItem(CART_KEY,JSON.stringify(c)); updateBadge(); }
function cartTotal() { return getCart().reduce((s,i)=>s+i.price*i.qty,0); }
function cartCount() { return getCart().reduce((s,i)=>s+i.qty,0); }
function clearCart() { localStorage.removeItem(CART_KEY); updateBadge(); }

function addToCart(p) {
  var c=getCart(), ex=c.find(i=>i.id===String(p.id));
  if (ex) ex.qty++;
  else c.push({id:String(p.id),name:String(p.name),price:parseFloat(p.price)||0,image:String(p.image||''),qty:1});
  saveCart(c);
  if (window.showToast) showToast('"'+p.name+'" ajouté au panier !','success');
}

function removeItem(id) { saveCart(getCart().filter(i=>i.id!==String(id))); if(window.renderCart)renderCart(); }
function setQty(id,q)   { q=parseInt(q); if(q<=0){removeItem(id);return;} var c=getCart(),it=c.find(i=>i.id===String(id)); if(it){it.qty=q;saveCart(c);} if(window.renderCart)renderCart(); }
function changeQty(id,d){ var it=getCart().find(i=>i.id===String(id)); if(it)setQty(id,it.qty+d); }

function updateBadge() {
  var n=cartCount();
  document.querySelectorAll('a[href="panier.html"]').forEach(function(lk){
    lk.style.position='relative';
    var b=lk.querySelector('.cart-bd');
    if(!b){b=document.createElement('span');b.className='cart-bd';b.style.cssText='position:absolute;top:-6px;right:-8px;background:#c084fc;color:#fff;font-size:.62rem;font-weight:700;min-width:16px;height:16px;border-radius:8px;display:flex;align-items:center;justify-content:center;border:2px solid #fff;padding:0 2px;pointer-events:none';lk.appendChild(b);}
    b.textContent=n; b.style.display=n>0?'flex':'none';
  });
}

/* Boutons + Panier */
document.addEventListener('click',function(e){
  var btn=e.target.closest('[data-add-cart]');
  if(!btn)return;
  e.preventDefault();
  var card=btn.closest('[data-product-id]');
  if(!card)return;
  addToCart({id:card.dataset.productId,name:card.dataset.name||(card.querySelector('h3')?card.querySelector('h3').textContent.trim():'Produit'),price:parseFloat(card.dataset.price)||0,image:card.dataset.image||(card.querySelector('img')?card.querySelector('img').src:'')});
  var orig=btn.innerHTML; btn.innerHTML='✓ Ajouté !'; btn.style.background='#22c55e'; btn.style.borderColor='#22c55e';
  setTimeout(function(){btn.innerHTML=orig;btn.style.background='';btn.style.borderColor='';},2000);
});

/* Rendu page panier */
window.renderCart = function() {
  var area=document.getElementById('cart-items-dynamic');
  if(!area)return;
  var cart=getCart();
  if(!cart.length){
    area.innerHTML='<div style="text-align:center;padding:4rem 2rem"><div style="font-size:3.5rem;margin-bottom:1rem">🛒</div><h3 style="color:var(--secondary);margin-bottom:.5rem">Votre panier est vide</h3><p style="color:var(--text-muted);margin-bottom:1.5rem">Découvrez nos créations artisanales !</p><a href="produits.html" class="btn btn-primary">Voir les produits</a></div>';
    updateSummary(0);return;
  }
  var html='';
  cart.forEach(function(it){
    html+='<div class="cart-item" data-id="'+it.id+'">'
      +'<div class="cart-item-image"><img src="'+escH(it.image)+'" alt="'+escH(it.name)+'" onerror="this.parentElement.innerHTML=\'<div style=width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.8rem>🧶</div>\'"></div>'
      +'<div class="cart-item-info"><h4>'+escH(it.name)+'</h4><p style="font-size:.83rem;color:var(--text-muted);margin-top:.2rem">'+it.price.toFixed(2)+' DT / unité</p></div>'
      +'<div class="quantity-control" style="display:flex;align-items:center;gap:.4rem">'
      +'<button onclick="changeQty(\''+it.id+'\',-1)" style="width:30px;height:30px;border:2px solid var(--border);border-radius:8px;background:white;cursor:pointer;font-size:1rem;font-weight:700">−</button>'
      +'<input type="number" value="'+it.qty+'" min="1" max="99" onchange="setQty(\''+it.id+'\',this.value)" style="width:48px;text-align:center;border:2px solid var(--border);border-radius:8px;padding:.3rem;font-size:.9rem">'
      +'<button onclick="changeQty(\''+it.id+'\',+1)" style="width:30px;height:30px;border:2px solid var(--border);border-radius:8px;background:white;cursor:pointer;font-size:1rem;font-weight:700">+</button>'
      +'</div>'
      +'<div class="cart-item-price">'+(it.price*it.qty).toFixed(2)+' DT</div>'
      +'<button onclick="removeItem(\''+it.id+'\')" style="background:none;border:none;color:#e74c3c;font-size:1.4rem;cursor:pointer;padding:.2rem .5rem;border-radius:6px">×</button>'
      +'</div>';
  });
  area.innerHTML=html;
  updateSummary(cartTotal());
};

function updateSummary(sub) {
  var promo=null; try{promo=JSON.parse(sessionStorage.getItem('promo_applied')||'null');}catch(e){}
  var del=sub>0?7:0, dis=(promo&&promo.discount)?parseFloat(promo.discount):0, tot=Math.max(0,sub+del-dis);
  function s(id,v){var el=document.getElementById(id);if(el)el.textContent=v;}
  s('sum-subtotal',sub.toFixed(2)+' DT'); s('sum-delivery',del>0?del+' DT':'Gratuite');
  s('sum-discount',dis>0?'-'+dis.toFixed(2)+' DT':(sub>=150?'Livraison offerte !':'—')); s('sum-total',tot.toFixed(2)+' DT');
  var btn=document.getElementById('btn-to-checkout'); if(btn){btn.style.opacity=sub>0?'1':'0.5';btn.style.pointerEvents=sub>0?'auto':'none';}
}

function escH(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

document.addEventListener('DOMContentLoaded',function(){
  updateBadge();
  if(document.getElementById('cart-items-dynamic')) renderCart();
});

window.Cart={add:addToCart,remove:removeItem,setQty:setQty,changeQty:changeQty,get:getCart,clear:clearCart,total:cartTotal,count:cartCount};
