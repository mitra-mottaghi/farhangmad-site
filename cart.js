(function(){
  "use strict";
  var CART_KEY = 'fm_cart_v1';

  function toPersianDigits(str){
    return String(str).replace(/[0-9]/g, function(d){ return '۰۱۲۳۴۵۶۷۸۹'[d]; });
  }
  function formatPrice(n){
    var withCommas = Number(n || 0).toLocaleString('en-US');
    return toPersianDigits(withCommas);
  }
  window.fmFormatPrice = formatPrice;
  window.fmToPersianDigits = toPersianDigits;

  function getCart(){
    try{ return JSON.parse(localStorage.getItem(CART_KEY)) || []; }
    catch(e){ return []; }
  }
  function saveCart(cart){
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    updateBadge();
  }
  function addToCart(id, name, price, qty){
    qty = qty || 1;
    var cart = getCart();
    var existing = null;
    for(var i=0;i<cart.length;i++){ if(cart[i].id===id){ existing = cart[i]; break; } }
    if(existing){ existing.qty += qty; }
    else { cart.push({id:id, name:name, price:price, qty:qty}); }
    saveCart(cart);
  }
  function removeFromCart(id){
    var cart = getCart().filter(function(i){ return i.id!==id; });
    saveCart(cart);
    renderCartPage();
  }
  function setQty(id, qty){
    var cart = getCart();
    for(var i=0;i<cart.length;i++){
      if(cart[i].id===id){ cart[i].qty = Math.max(1, qty); }
    }
    saveCart(cart);
    renderCartPage();
  }
  function cartCount(){
    return getCart().reduce(function(s,i){ return s+i.qty; }, 0);
  }
  function updateBadge(){
    var n = cartCount();
    document.querySelectorAll('.badge').forEach(function(b){ b.textContent = toPersianDigits(n); });
  }

  function readCardPrice(card){
    return parseInt(card.getAttribute('data-price'), 10) || 0;
  }
  function cardId(card){
    var titleEl = card.querySelector('.card-title') || card.querySelector('h1');
    var nameBase = titleEl ? titleEl.textContent.trim() : (card.getAttribute('data-name') || 'محصول');
    var select = card.querySelector('.variant-select');
    var variantText = '';
    if(select && select.options.length > 0 && select.selectedIndex >= 0){
      variantText = select.options[select.selectedIndex].textContent.trim();
    }
    return variantText ? (nameBase + ' — ' + variantText) : nameBase;
  }

  function initVariantSelectors(){
    document.querySelectorAll('.variant-select').forEach(function(sel){
      var attr = sel.getAttribute('data-prices');
      if(!attr) return; // hidden/empty variant select (e.g. product has no size options) — nothing to wire up
      var prices = attr.split('|').map(Number);
      var card = sel.closest('.card') || sel.closest('.pd-info');
      var priceEl = card ? card.querySelector('.price-num') : null;
      function sync(){
        var p = prices[sel.selectedIndex];
        if(card) card.setAttribute('data-price', p);
        if(priceEl) priceEl.textContent = formatPrice(p);
      }
      sel.addEventListener('change', sync);
      sync();
    });
  }

  function formatStaticPrices(){
    document.querySelectorAll('.price-num[data-static]').forEach(function(el){
      el.textContent = formatPrice(el.getAttribute('data-static'));
    });
  }

  function initBuyButtons(){
    document.querySelectorAll('[data-role="add"]').forEach(function(btn){
      btn.addEventListener('click', function(e){
        e.preventDefault();
        var card = btn.closest('.card') || btn.closest('.pd-info') || document;
        var price = readCardPrice(card);
        var id = cardId(card);
        var qtyInput = card.querySelector('.stepper input');
        var qty = qtyInput ? (parseInt(qtyInput.value,10) || 1) : 1;
        addToCart(id, id, price, qty);
        var original = btn.innerHTML;
        btn.textContent = 'اضافه شد ✓';
        setTimeout(function(){ btn.innerHTML = original; }, 1200);
      });
    });
  }

  function renderCartPage(){
    var root = document.getElementById('cartRoot');
    if(!root) return;
    var cart = getCart();
    if(cart.length === 0){
      root.innerHTML =
        '<div class="empty-state">' +
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 4h2l2.4 12.4a2 2 0 002 1.6h8.4a2 2 0 002-1.6L20 8H6"/><circle cx="9" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></svg>' +
        '<h3>سبد خرید شما خالی است</h3>' +
        '<p>هنوز محصولی به سبد خرید اضافه نکرده‌اید. از میان محصولات پزشکی و بهداشتی ما انتخاب کنید.</p>' +
        '<a href="products.html" class="cta">مشاهده محصولات<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M14 5l-7 7 7 7"/></svg></a>' +
        '</div>';
      return;
    }
    var rowsHtml = cart.map(function(item){
      return (
        '<div class="cart-row">' +
        '<div class="cart-thumb"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="8" width="16" height="12" rx="2"/><path d="M9 8V6a3 3 0 013-3v0a3 3 0 013 3v2"/></svg></div>' +
        '<div class="cart-name">' + item.name + '</div>' +
        '<div class="stepper cart-qty">' +
        '<button data-act="dec" data-id="' + item.id.replace(/"/g,'&quot;') + '">−</button>' +
        '<input type="text" value="' + toPersianDigits(item.qty) + '" readonly>' +
        '<button data-act="inc" data-id="' + item.id.replace(/"/g,'&quot;') + '">+</button>' +
        '</div>' +
        '<div class="cart-price cart-total-cell">' + formatPrice(item.price*item.qty) + ' تومان</div>' +
        '<button class="remove-btn" data-act="remove" data-id="' + item.id.replace(/"/g,'&quot;') + '" aria-label="حذف"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M9 7V5a2 2 0 012-2h2a2 2 0 012 2v2m2 0-1 13a2 2 0 01-2 2H10a2 2 0 01-2-2L7 7"/></svg></button>' +
        '</div>'
      );
    }).join('');

    var subtotal = cart.reduce(function(s,i){ return s+i.price*i.qty; }, 0);
    var shipping = subtotal > 0 ? 45000 : 0;
    var total = subtotal + shipping;

    root.innerHTML =
      '<div class="cart-layout">' +
      '<div><div class="cart-table">' +
      '<div class="cart-row head"><span>تصویر</span><span>محصول</span><span>تعداد</span><span>قیمت</span><span></span></div>' +
      rowsHtml +
      '</div>' +
      '<a href="products.html" class="cta ghost" style="margin-top:20px;display:inline-flex;">' +
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M10 19l-7-7 7-7"/></svg>بازگشت و ادامه خرید</a>' +
      '</div>' +
      '<aside class="summary"><h3>خلاصه سفارش</h3>' +
      '<div class="sum-row"><span>جمع کل کالاها</span><span>' + formatPrice(subtotal) + ' تومان</span></div>' +
      '<div class="sum-row"><span>هزینه ارسال</span><span>' + formatPrice(shipping) + ' تومان</span></div>' +
      '<div class="sum-row total"><span>مبلغ قابل پرداخت</span><span>' + formatPrice(total) + ' تومان</span></div>' +
      '<button class="checkout-btn">ادامه فرآیند خرید</button></aside>' +
      '</div>';

    root.querySelectorAll('[data-act]').forEach(function(btn){
      btn.addEventListener('click', function(){
        var id = btn.getAttribute('data-id');
        var act = btn.getAttribute('data-act');
        if(act==='remove'){ removeFromCart(id); return; }
        var cart2 = getCart();
        var item = null;
        for(var i=0;i<cart2.length;i++){ if(cart2[i].id===id){ item = cart2[i]; break; } }
        if(!item) return;
        setQty(id, act==='inc' ? item.qty+1 : item.qty-1);
      });
    });
  }

  function initSort(){
    var sel = document.querySelector('.sort-select');
    if(!sel) return;
    sel.addEventListener('change', function(){
      var mode = sel.value;
      document.querySelectorAll('.cat-block .grid').forEach(function(grid){
        var cards = Array.prototype.slice.call(grid.children);
        cards.sort(function(a,b){
          if(mode==='cheap') return readCardPrice(a) - readCardPrice(b);
          if(mode==='expensive') return readCardPrice(b) - readCardPrice(a);
          if(mode==='rating') return parseFloat(b.getAttribute('data-rating')) - parseFloat(a.getAttribute('data-rating'));
          return (a.getAttribute('data-order')||0) - (b.getAttribute('data-order')||0);
        });
        cards.forEach(function(c){ grid.appendChild(c); });
      });
    });
  }

  function initCategoryFilter(){
    var applyBtn = document.getElementById('applyFilter');
    if(!applyBtn) return;
    function apply(){
      var checked = Array.prototype.slice.call(document.querySelectorAll('.filter-item input[data-cat]'))
        .filter(function(cb){ return cb.checked; })
        .map(function(cb){ return cb.getAttribute('data-cat'); });
      document.querySelectorAll('.cat-block').forEach(function(block){
        var cat = block.getAttribute('data-cat');
        block.classList.toggle('is-hidden', checked.indexOf(cat) === -1);
      });
    }
    applyBtn.addEventListener('click', apply);
    document.querySelectorAll('.filter-item input[data-cat]').forEach(function(cb){
      cb.addEventListener('change', apply);
    });
  }

  // ---------- Reviews (stored in the real database via api/) ----------
  var _currentUser = null; // filled in by initAuthHeader()

  function getReviews(productId){
    return fetch('api/reviews_get.php?product_id=' + encodeURIComponent(productId))
      .then(function(res){ return res.json(); })
      .then(function(data){ return (data && data.ok) ? data.reviews : []; })
      .catch(function(){ return []; });
  }
  function saveReview(productId, review){
    return fetch('api/reviews_add.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({
        product_id: productId,
        rating: review.rating,
        text: review.text,
        guest_name: review.name
      })
    }).then(function(res){ return res.json(); });
  }
  function renderReviews(){
    var root = document.getElementById('reviewsRoot');
    if(!root) return;
    var productId = root.getAttribute('data-product-id') || 'default';
    var listEl = root.querySelector('.reviews-list');
    listEl.innerHTML = '<p style="font-size:13px;color:#84A09B;padding:16px 0;">در حال بارگذاری نظرات...</p>';

    getReviews(productId).then(function(reviews){
      var listHtml = '';
      if(reviews.length === 0){
        listHtml = '<div class="empty-state" style="padding:36px 20px;">' +
          '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 11.5a8.5 8.5 0 01-11.9 7.8L4 21l1.7-5.1A8.5 8.5 0 1121 11.5z"/></svg>' +
          '<h3>هنوز نظری ثبت نشده</h3><p>اولین نفری باشید که درباره‌ی این محصول نظر می‌دهد.</p></div>';
      } else {
        listHtml = reviews.map(function(r){
          var stars = '★★★★★☆☆☆☆☆'.slice(5-r.rating, 10-r.rating);
          return '<div style="border:1px solid var(--line);border-radius:12px;padding:16px 18px;margin-bottom:12px;">' +
            '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">' +
            '<b style="font-size:14px;color:var(--teal-900);">' + escapeHtml(r.name) + '</b>' +
            '<span class="stars" style="font-size:13px;">' + stars + '</span>' +
            '</div><p style="font-size:13.5px;color:#3C5B57;margin:0;">' + escapeHtml(r.text) + '</p></div>';
        }).join('');
      }
      var countLabel = document.getElementById('reviewsCount');
      if(countLabel) countLabel.textContent = toPersianDigits(reviews.length);
      listEl.innerHTML = listHtml;
    });
  }
  function escapeHtml(s){
    var d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
  }
  function initReviewForm(){
    var form = document.getElementById('reviewForm');
    if(!form) return;
    var root = document.getElementById('reviewsRoot');
    var productId = root.getAttribute('data-product-id') || 'default';
    var stars = form.querySelectorAll('.rate-star');
    var ratingInput = form.querySelector('input[name="rating"]');
    var nameField = form.querySelector('[name="name"]');
    var errBox = form.querySelector('.review-error');

    stars.forEach(function(star){
      star.addEventListener('click', function(){
        var val = parseInt(star.getAttribute('data-val'),10);
        ratingInput.value = val;
        stars.forEach(function(s){
          s.classList.toggle('is-filled', parseInt(s.getAttribute('data-val'),10) <= val);
        });
      });
    });

    form.addEventListener('submit', function(e){
      e.preventDefault();
      var text = form.querySelector('[name="text"]').value.trim();
      var rating = parseInt(ratingInput.value,10) || 5;
      if(!text) return;
      var name = nameField ? nameField.value.trim() : '';
      var submitBtn = form.querySelector('button[type="submit"]');
      var originalLabel = submitBtn.textContent;
      submitBtn.textContent = 'در حال ارسال...';
      submitBtn.disabled = true;

      saveReview(productId, {name:name, text:text, rating:rating}).then(function(data){
        submitBtn.disabled = false;
        submitBtn.textContent = originalLabel;
        if(!data || !data.ok){
          if(errBox){
            errBox.textContent = (data && data.error) ? data.error : 'ثبت نظر با خطا مواجه شد.';
            errBox.classList.add('show');
          }
          return;
        }
        if(errBox) errBox.classList.remove('show');
        form.reset();
        stars.forEach(function(s){ s.classList.remove('is-filled'); });
        ratingInput.value = 5;
        stars.forEach(function(s){
          s.classList.toggle('is-filled', parseInt(s.getAttribute('data-val'),10) <= 5);
        });
        renderReviews();
      }).catch(function(){
        submitBtn.disabled = false;
        submitBtn.textContent = originalLabel;
        if(errBox){
          errBox.textContent = 'خطا در ارتباط با سرور.';
          errBox.classList.add('show');
        }
      });
    });
  }

  // ---------- Auth header (login state shown site-wide) ----------
  function initAuthHeader(){
    var slots = document.querySelectorAll('#accountSlot');
    if(!slots.length) return;
    fetch('api/session.php').then(function(res){ return res.json(); }).then(function(data){
      _currentUser = (data && data.ok) ? data.user : null;
      slots.forEach(function(slot){
        if(_currentUser){
          slot.innerHTML = '<a href="dashboard.html" class="account-pill" style="text-decoration:none;">' + escapeHtml(_currentUser.name) +
            '</a><button type="button" data-logout="1" style="color:#C5504A;font-size:12px;font-weight:700;margin-right:6px;">خروج</button>';
        } else {
          slot.innerHTML = '<a class="icon-btn" href="login.html" aria-label="حساب کاربری">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg></a>';
        }
      });
      document.querySelectorAll('[data-logout]').forEach(function(btn){
        btn.addEventListener('click', function(){
          fetch('api/logout.php', {method:'POST'}).then(function(){ window.location.reload(); });
        });
      });
      // update the review form's name field visibility now that we know login state
      var nameField = document.querySelector('#reviewForm [name="name"]');
      if(nameField){
        if(_currentUser){
          nameField.closest('.field-row') && (nameField.closest('.field-row').style.display = 'none');
          nameField.style.display = 'none';
          nameField.removeAttribute('required');
          var note = document.getElementById('reviewAsNote');
          if(note) note.textContent = 'در حال ثبت نظر با نام: ' + _currentUser.name;
        }
      }
    }).catch(function(){ /* API not set up yet — header just stays as a login link */ });
  }

  // ---------- Search ----------
  function applySearch(q){
    var norm = q.trim();
    document.querySelectorAll('.card').forEach(function(card){
      var titleEl = card.querySelector('.card-title');
      var text = titleEl ? titleEl.textContent : '';
      var match = norm === '' || text.indexOf(norm) !== -1;
      card.style.display = match ? '' : 'none';
    });
    document.querySelectorAll('.cat-block').forEach(function(block){
      var cards = block.querySelectorAll('.card');
      var anyVisible = Array.prototype.some.call(cards, function(c){ return c.style.display !== 'none'; });
      block.classList.toggle('is-hidden', cards.length > 0 && !anyVisible);
    });
    var countEl = document.querySelector('.products-toolbar .count');
    if(countEl){
      if(norm){
        var visibleCount = document.querySelectorAll('.card').length -
          Array.prototype.filter.call(document.querySelectorAll('.card'), function(c){ return c.style.display==='none'; }).length;
        countEl.textContent = 'نتایج جستجو برای «' + norm + '»: ' + toPersianDigits(visibleCount) + ' محصول';
      }
    }
  }

  function initSearch(){
    document.querySelectorAll('.search').forEach(function(box){
      var input = box.querySelector('input');
      var btn = box.querySelector('button');
      if(!input) return;
      function go(){
        var q = input.value.trim();
        if(!q) return;
        if(/products\.html/.test(window.location.pathname)){
          applySearch(q);
        } else {
          window.location.href = 'products.html?q=' + encodeURIComponent(q);
        }
      }
      if(btn) btn.addEventListener('click', function(e){ e.preventDefault(); go(); });
      input.addEventListener('keydown', function(e){
        if(e.key === 'Enter'){ e.preventDefault(); go(); }
      });
    });

    if(/products\.html/.test(window.location.pathname)){
      var params = new URLSearchParams(window.location.search);
      var q = params.get('q');
      if(q){
        document.querySelectorAll('.search input').forEach(function(i){ i.value = q; });
        applySearch(q);
      }
    }
  }

  // ---------- Product detail tabs ----------
  function initTabs(){
    var tabButtons = document.querySelectorAll('.tabs button');
    if(!tabButtons.length) return;
    tabButtons.forEach(function(btn, idx){
      btn.addEventListener('click', function(){
        tabButtons.forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        document.querySelectorAll('.tab-panel').forEach(function(p){ p.classList.remove('active'); });
        var panels = document.querySelectorAll('.tab-panel');
        if(panels[idx]) panels[idx].classList.add('active');
      });
    });
  }

  // ---------- Generic qty stepper (product detail page) ----------
  function initQtyStepper(){
    document.querySelectorAll('.stepper button').forEach(function(btn, i){
      if(btn.hasAttribute('data-act')) return; // cart-page steppers are handled separately
      btn.addEventListener('click', function(){
        var input = btn.parentElement.querySelector('input');
        var val = parseInt(input.value, 10) || 1;
        var isPlus = btn.textContent.trim() === '+';
        val = isPlus ? val + 1 : Math.max(1, val - 1);
        input.value = val;
      });
    });
  }

  // ---------- Checkout gate (cart.html only): require login before checkout ----------
  function initCheckoutRedirect(){
    var cartRoot = document.getElementById('cartRoot');
    if(!cartRoot) return; // only relevant on cart.html
    document.addEventListener('click', function(e){
      var btn = e.target.closest('.checkout-btn');
      if(!btn || !cartRoot.contains(btn)) return;
      e.preventDefault();
      fetch('api/session.php').then(function(r){ return r.json(); }).then(function(data){
        if(data && data.ok && data.user){
          window.location.href = 'checkout.html';
        } else {
          window.location.href = 'login.html?redirect=checkout';
        }
      }).catch(function(){
        window.location.href = 'login.html?redirect=checkout';
      });
    });
  }

  // ---------- Homepage hero carousel ----------
  // ---------- Scroll-reveal animation ----------
  function initScrollReveal(){
    var items = document.querySelectorAll('.reveal');
    if(!items.length) return;
    if(!('IntersectionObserver' in window)){
      items.forEach(function(el){ el.classList.add('in'); });
      return;
    }
    var observer = new IntersectionObserver(function(entries){
      entries.forEach(function(entry){
        if(entry.isIntersecting){
          entry.target.classList.add('in');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.15 });
    items.forEach(function(el){ observer.observe(el); });
  }

  function initHeroCarousel(){
    var track = document.getElementById('heroTrack');
    var dotsWrap = document.getElementById('heroDots');
    if(!track || !dotsWrap) return;
    var slides = track.querySelectorAll('.hero-slide');
    var count = slides.length;
    var index = 0;
    var timer = null;

    for(var i=0;i<count;i++){
      var dot = document.createElement('span');
      dot.className = 'hero-dot' + (i===0 ? ' active' : '');
      dot.setAttribute('data-i', i);
      dotsWrap.appendChild(dot);
    }
    var dots = dotsWrap.querySelectorAll('.hero-dot');

    function goTo(i){
      index = (i + count) % count;
      track.style.transform = 'translateX(-' + (index * 100) + '%)';
      dots.forEach(function(d,di){ d.classList.toggle('active', di===index); });
      slides.forEach(function(s,si){
        if(si===index){
          s.classList.remove('active');
          void s.offsetWidth; // restart CSS animation
          s.classList.add('active');
        } else {
          s.classList.remove('active');
        }
      });
    }
    function next(){ goTo(index+1); }
    function prev(){ goTo(index-1); }
    function startAuto(){
      timer = setInterval(next, 5000);
    }
    function stopAuto(){
      if(timer) clearInterval(timer);
    }

    dots.forEach(function(d){
      d.addEventListener('click', function(){
        goTo(parseInt(d.getAttribute('data-i'),10));
        stopAuto(); startAuto();
      });
    });
    var nextBtn = document.getElementById('heroNext');
    var prevBtn = document.getElementById('heroPrev');
    if(nextBtn) nextBtn.addEventListener('click', function(){ next(); stopAuto(); startAuto(); });
    if(prevBtn) prevBtn.addEventListener('click', function(){ prev(); stopAuto(); startAuto(); });

    var wrap = document.getElementById('heroCarousel');
    wrap.addEventListener('mouseenter', stopAuto);
    wrap.addEventListener('mouseleave', startAuto);

    goTo(0);
    startAuto();
  }

  // ---------- Product gallery thumbnails ----------
  function initGallery(){
    var thumbs = document.querySelectorAll('.gallery-thumbs .thumb');
    var mainImg = document.querySelector('.gallery-main');
    if(!thumbs.length || !mainImg) return;
    thumbs.forEach(function(t){
      t.addEventListener('click', function(){
        thumbs.forEach(function(x){ x.classList.remove('active'); });
        t.classList.add('active');
        var src = t.getAttribute('data-full');
        if(src){
          mainImg.innerHTML = '<img src="' + src + '" alt="">';
        }
      });
    });
  }

  // ---------- Dynamic product detail page ----------
  var CATEGORY_LABELS = {
    kits: "کیت و کیف کمک اولیه",
    bandages: "گاز، باند و چسب",
    antiseptic: "ضدعفونی و مراقبت زخم",
    hygiene: "دستکش و بهداشتی",
    clinical: "تجهیزات و مبلمان کلینیکی"
  };

  function renderProductCardHtml(id, p){
    var mediaInner = p.image
      ? '<img src="' + p.image + '" alt="' + escapeHtml(p.name) + '">'
      : (p.icon || '');
    var tagHtml = p.tag ? '<span class="tag">' + escapeHtml(p.tag) + '</span>' : '';
    var priceHtml;
    var dataPrice;
    if(p.variants){
      dataPrice = p.variants[0].price;
      priceHtml = formatPrice(dataPrice) + ' <small>تومان</small>';
    } else {
      dataPrice = p.price;
      priceHtml = formatPrice(p.price) + ' <small>تومان</small>';
    }
    var starCount = Math.round(p.rating);
    var stars = '★★★★★☆☆☆☆☆'.slice(5-starCount, 10-starCount);
    return (
      '<div class="card" data-price="' + dataPrice + '" data-rating="' + p.rating + '">' +
        '<div class="card-media">' + tagHtml + mediaInner + '</div>' +
        '<div class="card-body">' +
          '<div class="card-title"><a href="product.html?id=' + id + '">' + escapeHtml(p.name) + '</a></div>' +
          '<div class="stars">' + stars + '<span>(' + toPersianDigits(p.rating.toFixed(1)) + ')</span></div>' +
          '<div class="price">' + priceHtml + '</div>' +
          '<button type="button" class="buy" data-role="add">افزودن به سبد خرید</button>' +
        '</div>' +
      '</div>'
    );
  }

  function initProductPage(){
    var root = document.getElementById('pdInfo');
    if(!root || typeof PRODUCTS_DATA === 'undefined') return;

    var params = new URLSearchParams(window.location.search);
    var id = params.get('id');
    if(!id || !PRODUCTS_DATA[id]) id = 'aidbag';
    var p = PRODUCTS_DATA[id];

    document.getElementById('pdPageTitle').textContent = p.name + ' | تجهیزات پزشکی فرهنگ‌مد';
    document.getElementById('pdBreadcrumbName').textContent = p.name;
    document.getElementById('pdName').textContent = p.name;
    document.getElementById('pdCode').textContent = 'کد محصول: ' + (p.code || '—');
    document.getElementById('pdDesc').textContent = p.desc;
    document.getElementById('pdDescFull').textContent = 'این محصول شامل ویژگی‌های زیر است:';

    var starCount = Math.round(p.rating);
    var starsHtml = '★★★★★☆☆☆☆☆'.slice(5-starCount, 10-starCount);
    document.getElementById('pdStars').innerHTML = starsHtml + '<span> (' + toPersianDigits(p.rating.toFixed(1)) + ' از ' + toPersianDigits(p.reviewCountBase || 0) + ' نظر)</span>';

    // gallery
    var gallery = document.getElementById('pdGallery');
    gallery.innerHTML = p.image ? ('<img src="' + p.image + '" alt="' + escapeHtml(p.name) + '">') : (p.icon || '');

    // price / variants
    if(p.variants){
      root.setAttribute('data-price', p.variants[0].price);
      var row = document.getElementById('pdVariantRow');
      row.style.display = 'flex';
      var sel = document.getElementById('pdVariantSelect');
      sel.setAttribute('data-prices', p.variants.map(function(v){ return v.price; }).join('|'));
      sel.innerHTML = p.variants.map(function(v){ return '<option>' + escapeHtml(v.label) + '</option>'; }).join('');
    } else {
      root.setAttribute('data-price', p.price);
      document.getElementById('pdPriceNow').textContent = formatPrice(p.price);
    }

    if(p.oldPrice){
      var del = document.getElementById('pdOldPrice');
      del.textContent = formatPrice(p.oldPrice) + ' تومان';
      del.style.display = '';
    }

    // features list (description tab)
    var ul = document.getElementById('pdFeaturesList');
    ul.innerHTML = (p.features || []).map(function(f){ return '<li>' + escapeHtml(f) + '</li>'; }).join('');

    // specs table
    var table = document.getElementById('pdSpecsTable');
    table.innerHTML = (p.specs || []).map(function(row){
      return '<tr><td>' + escapeHtml(row[0]) + '</td><td>' + escapeHtml(row[1]) + '</td></tr>';
    }).join('');

    // reviews
    document.getElementById('reviewsRoot').setAttribute('data-product-id', id);

    // related products (same category, excluding this one)
    var relatedHtml = '';
    var count = 0;
    for(var key in PRODUCTS_DATA){
      if(count >= 4) break;
      if(key === id) continue;
      if(PRODUCTS_DATA[key].category !== p.category) continue;
      relatedHtml += renderProductCardHtml(key, PRODUCTS_DATA[key]);
      count++;
    }
    if(count < 4){
      for(var key2 in PRODUCTS_DATA){
        if(count >= 4) break;
        if(key2 === id) continue;
        if(PRODUCTS_DATA[key2].category === p.category) continue; // already added above
        relatedHtml += renderProductCardHtml(key2, PRODUCTS_DATA[key2]);
        count++;
      }
    }
    document.getElementById('pdRelated').innerHTML = relatedHtml;
  }

  document.addEventListener('DOMContentLoaded', function(){
    initProductPage();
    updateBadge();
    formatStaticPrices();
    initVariantSelectors();
    initBuyButtons();
    initSort();
    initCategoryFilter();
    initSearch();
    initTabs();
    initQtyStepper();
    initGallery();
    initHeroCarousel();
    initScrollReveal();
    renderCartPage();
    initCheckoutRedirect();
    renderReviews();
    initReviewForm();
    initAuthHeader();
  });
})();
