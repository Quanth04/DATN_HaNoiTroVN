/**
 * PhongTroVN247 — home.js
 */
document.addEventListener('DOMContentLoaded', () => {

  // ═══════════════════════════════════════
  // NOTIFICATION DROPDOWN
  // ═══════════════════════════════════════
  const overlay = document.getElementById('headerOverlay');
  const notifToggle = document.getElementById('notifToggle');
  const notifDrop = document.getElementById('notifDropdown');

  function closeNotif() {
    notifDrop?.classList.remove('show');
    if (overlay) overlay.style.display = 'none';
  }

  function openNotif() {
    notifDrop?.classList.add('show');
    if (overlay) overlay.style.display = 'block';
  }

  function toggleNotif() {
    if (!notifDrop) return;

    const isOpen = notifDrop.classList.contains('show');
    closeNotif();

    if (!isOpen) {
      openNotif();
    }
  }

 
  notifToggle?.addEventListener('click', (e) => {

  if (notifDrop?.contains(e.target)) return;

  e.preventDefault();
  e.stopPropagation();
  toggleNotif();
});

  // Click trong dropdown thì không đóng
  notifDrop?.addEventListener('click', (e) => {
    e.stopPropagation();
  });

  // Click overlay thì đóng
  overlay?.addEventListener('click', () => {
    closeNotif();
  });

  // Click ra ngoài thì đóng
  document.addEventListener('click', () => {
    closeNotif();
  });


  // ═══════════════════════════════════════
  // AVATAR CHEVRON (Bootstrap Dropdown events)
  // ═══════════════════════════════════════
  const avatarToggle = document.getElementById('avatarToggle');

  avatarToggle?.addEventListener('show.bs.dropdown', () => {
    avatarToggle.classList.add('open');
  });

  avatarToggle?.addEventListener('hide.bs.dropdown', () => {
    avatarToggle.classList.remove('open');
  });


  // ═══════════════════════════════════════
  // LISTING TABS
  // ═══════════════════════════════════════
  document.querySelectorAll('.listing-tab').forEach((tab) => {
    tab.addEventListener('click', function (e) {
      const target = this.dataset.tab
        ? document.getElementById('tab-' + this.dataset.tab)
        : null;

      if (!target) return;

      e.preventDefault();

      document.querySelectorAll('.listing-tab').forEach((t) => {
        t.classList.remove('active');
      });

      document.querySelectorAll('.tab-pane-custom').forEach((p) => {
        p.classList.remove('active');
      });

      this.classList.add('active');
      target.classList.add('active');
    });
  });


  // ═══════════════════════════════════════
  // PHONE REVEAL
  // ═══════════════════════════════════════
 document.querySelectorAll('.phone-btn').forEach((btn) => {
    const originalHtml = btn.innerHTML;
    const originalBackground = btn.style.background;
    const phone = btn.dataset.phone; // ✅ Lấy số thật

    btn.addEventListener('click', () => {
        if (btn.disabled || !phone) return;

        btn.disabled = true;
        btn.innerHTML = `<i class="bi bi-telephone-fill"></i> ${phone}`;
        btn.style.background = '#16a34a';

        setTimeout(() => {
            btn.innerHTML = originalHtml;
            btn.style.background = originalBackground;
            btn.disabled = false;
        }, 6000);
    });
});


  // ═══════════════════════════════════════
  // SAVE / BOOKMARK
  // ═══════════════════════════════════════
  document.querySelectorAll('.save-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const saved = btn.classList.toggle('saved');

      btn.innerHTML = saved
        ? '<i class="bi bi-bookmark-fill" style="color:var(--primary)"></i>'
        : '<i class="bi bi-bookmark"></i>';

      btn.setAttribute('aria-label', saved ? 'Bỏ lưu' : 'Lưu tin');
    });
  });


  // ═══════════════════════════════════════
  // CATEGORY CHIPS
  // ═══════════════════════════════════════
  document.querySelectorAll('.cat-chip').forEach((chip) => {
    chip.addEventListener('click', (e) => {
      if (chip.getAttribute('href') === '#') {
        e.preventDefault();
      }

      document.querySelectorAll('.cat-chip').forEach((c) => {
        c.classList.remove('active');
      });

      chip.classList.add('active');
    });
  });


  // ═══════════════════════════════════════
  // FILTER MODAL
  // ═══════════════════════════════════════

  // Danh mục — single select
  document.querySelectorAll('.cat-grid-item').forEach((item) => {
    item.addEventListener('click', () => {
      document.querySelectorAll('.cat-grid-item').forEach((i) => {
        i.classList.remove('active');
      });

      item.classList.add('active');
    });
  });

  // Giá / diện tích — multi select với "Tất cả"
  document.querySelectorAll('[data-filter="price"], [data-filter="area"]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const group = chip.dataset.filter;
      const all = [...document.querySelectorAll(`[data-filter="${group}"]`)];

      if (chip.dataset.value === 'all') {
        all.forEach((c) => c.classList.remove('active', 'active-all'));
        chip.classList.add('active-all');
      } else {
        all.find((c) => c.dataset.value === 'all')?.classList.remove('active-all');
        chip.classList.toggle('active');

        if (!all.some((c) => c.classList.contains('active'))) {
          all.find((c) => c.dataset.value === 'all')?.classList.add('active-all');
        }
      }
    });
  });

  // Tiện ích — checkbox chips
  document.querySelectorAll('.feature-chip input').forEach((cb) => {
    const label = cb.closest('.feature-chip');
    if (!label) return;

    label.classList.toggle('checked', cb.checked);
    cb.addEventListener('change', () => {
      label.classList.toggle('checked', cb.checked);
    });
  });

  // Apply filter
  document.getElementById('applyFilter')?.addEventListener('click', () => {
    const chips = [];

    const activeCategory = document.querySelector('.cat-grid-item.active');
    if (activeCategory?.dataset.value) {
      chips.push(activeCategory.dataset.value);
    }

    const prov = document.getElementById('filterProvince')?.value;
    if (prov) chips.push(prov);

    document.querySelectorAll('[data-filter="price"].active, [data-filter="area"].active')
      .forEach((c) => chips.push(c.dataset.value));

    document.querySelectorAll('.feature-chip.checked input')
      .forEach((cb) => chips.push(cb.value));

    renderActiveFilters(chips);
    updateFilterBadge(chips.length);
  });

  // Reset filter
  document.getElementById('resetFilter')?.addEventListener('click', () => {
    document.querySelectorAll('.cat-grid-item').forEach((item, index) => {
      item.classList.toggle('active', index === 0);
    });

    ['filterProvince', 'filterWard'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });

    document.querySelectorAll('[data-filter="price"], [data-filter="area"]').forEach((c) => {
      c.classList.remove('active');

      if (c.dataset.value === 'all') {
        c.classList.add('active-all');
      } else {
        c.classList.remove('active-all');
      }
    });

    document.querySelectorAll('.feature-chip').forEach((label) => {
      label.classList.remove('checked');
      const cb = label.querySelector('input');
      if (cb) cb.checked = false;
    });

    renderActiveFilters([]);
    updateFilterBadge(0);
  });

  function renderActiveFilters(chips) {
    const row = document.getElementById('activeFiltersRow');
    if (!row) return;

    if (!chips.length) {
      row.classList.add('d-none');
      row.innerHTML = '';
      return;
    }

    row.classList.remove('d-none');
    row.innerHTML = chips.map((chip) => `
      <span class="active-filter-chip" data-label="${chip}">
        ${chip} <i class="bi bi-x-circle-fill"></i>
      </span>
    `).join('');

    row.querySelectorAll('.active-filter-chip').forEach((el) => {
      el.addEventListener('click', () => {
        el.remove();

        const remaining = row.querySelectorAll('.active-filter-chip').length;
        updateFilterBadge(remaining);

        if (!remaining) {
          row.classList.add('d-none');
        }
      });
    });
  }

  function updateFilterBadge(count) {
    const badge = document.getElementById('filterBadge');
    const btn = document.getElementById('openFilterModal');

    if (!badge) return;

    badge.classList.toggle('d-none', !count);

    if (count) {
      badge.textContent = count;
    }

    if (btn) {
      btn.style.borderColor = count ? 'var(--primary)' : '';
      btn.style.color = count ? 'var(--primary)' : '';
    }
  }


  // ═══════════════════════════════════════
  // MOBILE BOTTOM NAV
  // ═══════════════════════════════════════
  document.querySelectorAll('.mobile-nav-item').forEach((item) => {
    item.addEventListener('click', function () {
      if (this.tagName !== 'A') return;

      document.querySelectorAll('.mobile-nav-item').forEach((i) => {
        i.classList.remove('active');
      });

      this.classList.add('active');
    });
  });


  // ═══════════════════════════════════════
  // QUICK TAGS
  // ═══════════════════════════════════════
  document.querySelectorAll('.quick-tag').forEach((tag) => {
    tag.addEventListener('click', () => {
      document.querySelectorAll('.quick-tag').forEach((t) => {
        t.style.background = '';
      });

      tag.style.background = 'rgba(255,255,255,.28)';
    });
  });

  // ═══════════════════════════════════════
  // PRICE DROPDOWN (DUAL SLIDER & RADIOS)
  // ═══════════════════════════════════════
  const rangeMin = document.getElementById('range-min-price');
  const rangeMax = document.getElementById('range-max-price');
  const inputMin = document.getElementById('input-min-price');
  const inputMax = document.getElementById('input-max-price');
  const hiddenMin = document.getElementById('hidden_min_price');
  const hiddenMax = document.getElementById('hidden_max_price');
  const sliderTrack = document.getElementById('price-slider-track');
  const priceRadios = document.querySelectorAll('.price-radio');
  const priceDropdownBtn = document.getElementById('priceDropdown');
  const btnResetPrice = document.getElementById('btn-reset-price');

  const maxPriceValue = 50; // Trùng với max của range input

  function updatePriceSlider() {
    if (!rangeMin || !rangeMax) return;
    let minVal = parseFloat(rangeMin.value);
    let maxVal = parseFloat(rangeMax.value);

    if (minVal > maxVal) {
      // Swap nếu kéo lố
      let tmp = minVal;
      minVal = maxVal;
      maxVal = tmp;
    }
    
    // Cập nhật vị trí track
    if(sliderTrack) {
      sliderTrack.style.left = (minVal / maxPriceValue) * 100 + '%';
      sliderTrack.style.right = 100 - (maxVal / maxPriceValue) * 100 + '%';
    }

    // Cập nhật text input
    if(inputMin) inputMin.value = minVal;
    if(inputMax) inputMax.value = maxVal;

    // Cập nhật hidden input để submit
    if(hiddenMin) hiddenMin.value = minVal;
    if(hiddenMax) hiddenMax.value = maxVal;

    // Uncheck tất cả radio, ngoại trừ nếu vô tình khớp với data-min data-max
    let matchedRadio = Array.from(priceRadios).find(r => parseFloat(r.dataset.min) === minVal && parseFloat(r.dataset.max) === maxVal);
    priceRadios.forEach(r => r.checked = false);
    if (matchedRadio) {
      matchedRadio.checked = true;
    }
    
    updatePriceLabel(minVal, maxVal);
  }

  function updatePriceLabel(min, max) {
    if(priceDropdownBtn) {
        if(min === 0 && max === maxPriceValue) {
            priceDropdownBtn.textContent = 'Mức giá';
        } else {
            priceDropdownBtn.textContent = min + ' - ' + (max === maxPriceValue ? 'Max' : max) + ' triệu';
        }
    }
  }

  // Khi kéo thanh trượt
  rangeMin?.addEventListener('input', updatePriceSlider);
  rangeMax?.addEventListener('input', updatePriceSlider);

  // Khi nhập số trực tiếp vào ô input
  function handleInputDirect() {
    let min = parseFloat(inputMin.value) || 0;
    let max = parseFloat(inputMax.value) || maxPriceValue;
    if(min < 0) min = 0;
    if(max > maxPriceValue) max = maxPriceValue;
    
    if(min > max) {
        let tmp = min;
        min = max;
        max = tmp;
    }
    
    if(rangeMin) rangeMin.value = min;
    if(rangeMax) rangeMax.value = max;
    updatePriceSlider();
  }

  inputMin?.addEventListener('change', handleInputDirect);
  inputMax?.addEventListener('change', handleInputDirect);

  // Khi click vào danh sách chọn nhanh (radio)
  priceRadios?.forEach(radio => {
    radio.addEventListener('change', () => {
      if(radio.value === 'all') {
        if(rangeMin) rangeMin.value = 0;
        if(rangeMax) rangeMax.value = maxPriceValue;
        if(hiddenMin) hiddenMin.value = '';
        if(hiddenMax) hiddenMax.value = '';
        if(inputMin) inputMin.value = '';
        if(inputMax) inputMax.value = '';
        if(priceDropdownBtn) priceDropdownBtn.textContent = 'Mức giá';
        if(sliderTrack) {
          sliderTrack.style.left = '0%';
          sliderTrack.style.right = '0%';
        }
      } else {
        let min = parseFloat(radio.dataset.min);
        let max = parseFloat(radio.dataset.max);
        if(rangeMin) rangeMin.value = min;
        if(rangeMax) rangeMax.value = max;
        if(hiddenMin) hiddenMin.value = min;
        if(hiddenMax) hiddenMax.value = max;
        if(priceDropdownBtn) priceDropdownBtn.textContent = radio.value;
        if(sliderTrack) {
          sliderTrack.style.left = (min / maxPriceValue) * 100 + '%';
          sliderTrack.style.right = 100 - (max / maxPriceValue) * 100 + '%';
        }
        if(inputMin) inputMin.value = min;
        if(inputMax) inputMax.value = max;
      }
    });
  });

  // Nút đặt lại Mức Giá
  btnResetPrice?.addEventListener('click', () => {
    const radioAll = document.getElementById('price_all') || document.querySelector('.price-radio[value="all"]');
    if(radioAll) radioAll.checked = true;
    if(rangeMin) rangeMin.value = 0;
    if(rangeMax) rangeMax.value = maxPriceValue;
    if(hiddenMin) hiddenMin.value = '';
    if(hiddenMax) hiddenMax.value = '';
    if(inputMin) inputMin.value = '';
    if(inputMax) inputMax.value = '';
    if(sliderTrack) {
      sliderTrack.style.left = '0%';
      sliderTrack.style.right = '0%';
    }
    if(priceDropdownBtn) priceDropdownBtn.textContent = 'Mức giá';
  });

  // Khởi tạo slider track khi tải trang
  if(rangeMin && rangeMax && sliderTrack) {
    let minVal = parseFloat(rangeMin.value);
    let maxVal = parseFloat(rangeMax.value);
    sliderTrack.style.left = (minVal / maxPriceValue) * 100 + '%';
    sliderTrack.style.right = 100 - (maxVal / maxPriceValue) * 100 + '%';
  }

  // ═══════════════════════════════════════
  // AREA DROPDOWN
  // ═══════════════════════════════════════
  const areaRadios = document.querySelectorAll('.area-radio');
  const btnResetArea = document.getElementById('btn-reset-area');
  const areaDropdownBtn = document.getElementById('areaDropdown');

  areaRadios.forEach(radio => {
    radio.addEventListener('change', () => {
      if(areaDropdownBtn) {
        areaDropdownBtn.textContent = radio.value === 'all' ? 'Diện tích' : radio.value;
      }
    });
  });

  btnResetArea?.addEventListener('click', () => {
    const areaAll = document.getElementById('area_all') || document.querySelector('.area-radio[value="all"]');
    if(areaAll) areaAll.checked = true;
    if(areaDropdownBtn) areaDropdownBtn.textContent = 'Diện tích';
  });

  // HOME LOCATION DROPDOWN
  const homeDistrictSelect = document.getElementById('homeDistrictSelect');
  const homeWardSelect = document.getElementById('homeWardSelect');
  const locationLabel = document.getElementById('locationLabel');
  const btnResetLocation = document.getElementById('btn-reset-location');
  const oldDistrict = homeDistrictSelect?.dataset.current || '';
  const oldWard = homeWardSelect?.dataset.current || '';
  const hanoiProvinceId = 1;

  function setLocationLabel() {
    if (!locationLabel || !homeDistrictSelect || !homeWardSelect) return;

    const districtText = homeDistrictSelect.selectedOptions[0]?.textContent || '';
    const wardText = homeWardSelect.selectedOptions[0]?.textContent || '';
    const parts = [];

    if (homeWardSelect.value && wardText) parts.push(wardText);
    if (homeDistrictSelect.value && districtText) parts.push(districtText);

    locationLabel.textContent = parts.length ? parts.join(', ') : 'Chọn khu vực';
  }

  function fillSelect(select, items, placeholder, selectedValue = '') {
    if (!select) return;
    select.innerHTML = `<option value="">${placeholder}</option>`;
    items.forEach((item) => {
      const option = document.createElement('option');
      option.value = item.id;
      option.textContent = item.name;
      option.selected = String(item.id) === String(selectedValue);
      select.appendChild(option);
    });
  }

  async function loadHomeDistricts() {
    if (!homeDistrictSelect) return;

    try {
      const response = await fetch(`/districts/${hanoiProvinceId}`, {
        headers: { Accept: 'application/json' }
      });
      const districts = await response.json();
      fillSelect(homeDistrictSelect, districts, 'Quận/Huyện...', oldDistrict);

      if (oldDistrict) {
        await loadHomeWards(oldDistrict, oldWard);
      }

      setLocationLabel();
    } catch (error) {
      fillSelect(homeDistrictSelect, [], 'Không tải được Quận/Huyện');
    }
  }

  async function loadHomeWards(districtId, selectedWard = '') {
    if (!homeWardSelect) return;

    if (!districtId) {
      homeWardSelect.disabled = true;
      fillSelect(homeWardSelect, [], 'Phường/Xã...');
      setLocationLabel();
      return;
    }

    homeWardSelect.disabled = true;
    fillSelect(homeWardSelect, [], 'Đang tải...');

    try {
      const response = await fetch(`/wards/${districtId}`, {
        headers: { Accept: 'application/json' }
      });
      const wards = await response.json();
      fillSelect(homeWardSelect, wards, 'Phường/Xã...', selectedWard);
      homeWardSelect.disabled = false;
      setLocationLabel();
    } catch (error) {
      fillSelect(homeWardSelect, [], 'Không tải được Phường/Xã');
    }
  }

  homeDistrictSelect?.addEventListener('change', () => {
    loadHomeWards(homeDistrictSelect.value);
  });

  homeWardSelect?.addEventListener('change', setLocationLabel);

  btnResetLocation?.addEventListener('click', () => {
    if (homeDistrictSelect) homeDistrictSelect.value = '';
    if (homeWardSelect) {
      homeWardSelect.disabled = true;
      fillSelect(homeWardSelect, [], 'Phường/Xã...');
    }
    setLocationLabel();
  });

  loadHomeDistricts();

});
