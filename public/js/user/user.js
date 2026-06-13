document.addEventListener('DOMContentLoaded', function () {

    // ====================== HELPERS ======================
    function debounce(fn, delay) {
        let t;
        return function (...args) {
            clearTimeout(t);
            t = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    function stripHtml(html) {
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        return tmp.textContent || tmp.innerText || '';
    }

    function normalizeName(str) {
        if (!str) return '';
        return str
            .replace(/đ/g, 'd').replace(/Đ/g, 'D')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/^(xa|phuong|thi ?tran|thi ?xa|quan|huyen|duong|pho|dai ?lo|quoc ?lo|tinh ?lo)\s*/i, '')
            .replace(/\s+/g, '')
            .trim();
    }


    // ====================== CKEDITOR 5 ======================
    const editorEl = document.getElementById('description-editor');
    if (editorEl && typeof ClassicEditor !== 'undefined') {
        ClassicEditor.create(editorEl, {
            language: 'vi',
            placeholder: 'Mô tả chi tiết về phòng trọ, tiện ích xung quanh, điều kiện thuê...',
            toolbar: {
                items: [
                    'heading', '|',
                    'bold', 'italic', 'underline', 'strikethrough', '|',
                    'bulletedList', 'numberedList', '|',
                    'link', 'insertTable', '|',
                    'undo', 'redo', 'sourceEditing'
                ]
            }
        }).then(editor => {
            window.descriptionEditor = editor;

            const hidden   = document.getElementById('description-hidden');
            const descCount = document.getElementById('descCount');

            // Nếu có dữ liệu cũ (old input) thì set vào editor
            if (hidden?.value) editor.setData(hidden.value);

            editor.model.document.on('change:data', () => {
                const data = editor.getData();
                if (hidden)    hidden.value    = data;
                if (descCount) descCount.textContent = stripHtml(data).length;
            });

            if (descCount) descCount.textContent = stripHtml(editor.getData()).length;
        }).catch(err => console.error('CKEditor lỗi:', err));
    }


    // ====================== TITLE COUNTER ======================
    const titleInput = document.getElementById('title');
    const titleCount = document.getElementById('titleCount');
    if (titleInput && titleCount) {
        titleCount.textContent = titleInput.value.length;
        titleInput.addEventListener('input', function () {
            titleCount.textContent = this.value.length;
        });
    }


    // ====================== STEP NAVIGATION ======================
    const steps = document.querySelectorAll('.step');
    if (steps.length) {
        steps.forEach(step => {
            step.addEventListener('click', function (e) {
                e.preventDefault();
                steps.forEach(s => s.classList.remove('active'));
                this.classList.add('active');
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    window.scrollTo({
                        top: target.getBoundingClientRect().top + window.scrollY - 90,
                        behavior: 'smooth'
                    });
                }
            });
        });

        // Highlight step active khi scroll
        window.addEventListener('scroll', debounce(function () {
            const sectionIds = ['section-1', 'section-2', 'section-3', 'section-4', 'section-5', 'section-6'];
            let current = sectionIds[0];
            sectionIds.forEach(id => {
                const el = document.getElementById(id);
                if (el && el.getBoundingClientRect().top <= 120) current = id;
            });
            steps.forEach(s => {
                s.classList.toggle('active', s.getAttribute('href') === '#' + current);
            });
        }, 100));

        // Active step đầu tiên khi load
        document.querySelector('.step[href="#section-1"]')?.classList.add('active');
    }


    // ====================== PROVINCE / WARD ======================
    const provinceInput   = document.getElementById('province');
    const provinceIdInput = document.getElementById('province_id_input');
    const districtSelect  = document.getElementById('district');
    const wardSelect      = document.getElementById('ward');
    const houseNumberInput = document.getElementById('houseNumber');
    const fullAddressInput = document.getElementById('fullAddressInput');

    if (!provinceInput) return; // Trang không có form địa chỉ thì dừng

    // Build map tên tỉnh → id từ datalist
    const locationRoutePrefix = window.location.pathname.startsWith('/user/')
        ? '/user'
        : (window.location.pathname.startsWith('/admin/') ? '/admin' : '');

    function uniqueUrls(urls) {
        return urls.filter((url, index) => urls.indexOf(url) === index);
    }

    async function fetchLocationJson(urls) {
        let lastError = null;

        for (const url of uniqueUrls(urls)) {
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 10000);

            try {
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin',
                    signal: controller.signal
                });

                if (!response.ok) throw new Error('HTTP ' + response.status);

                const data = await response.json();
                if (!Array.isArray(data)) throw new Error('Invalid location response');

                return data;
            } catch (error) {
                lastError = error;
            } finally {
                clearTimeout(timer);
            }
        }

        throw lastError || new Error('Location request failed');
    }

    const provinceMap = {};
    document.querySelectorAll('#province-list option').forEach(opt => {
        provinceMap[opt.value.trim().toLowerCase()] = opt.getAttribute('data-id');
    });

    ['input', 'change', 'blur'].forEach(evt => {
        provinceInput.addEventListener(evt, function () {
            tryLoadDistrict(this.value.trim());
        });
    });

    function tryLoadDistrict(value) {
        let id = provinceMap[value.toLowerCase()];

        // Cập nhật: Fix cứng cho Hà Nội nếu không có datalist
        if (!id && provinceIdInput && provinceIdInput.value) {
            id = provinceIdInput.value;
        }

        provinceIdInput.value = id || '';
        if (id) {
            loadDistricts(id, value);
        } else {
            resetDistrict();
        }
    }

    // Tự động tải danh sách Quận/Huyện khi load trang nếu đã có Tỉnh (ví dụ fix cứng Hà Nội)
    if (provinceIdInput && provinceIdInput.value && districtSelect) {
        loadDistricts(provinceIdInput.value, provinceInput.value);
    }

    function loadDistricts(provinceId, provinceName) {
        districtSelect.disabled = true;
        districtSelect.innerHTML = '<option value="">Đang tải...</option>';
        resetWard();

        fetchLocationJson([
            `${locationRoutePrefix}/districts/${provinceId}`,
            `/districts/${provinceId}`,
            `/api/districts/${provinceId}`
        ])
            .then(data => {
                districtSelect.innerHTML = '<option value="">-- Chọn quận/huyện --</option>';

                data.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.id;
                    opt.textContent = d.name;
                    districtSelect.appendChild(opt);
                });

                districtSelect._provinceName = provinceName;
                districtSelect.disabled = false;

                // Nếu có giá trị cũ từ input ẩn (khi load lại trang)
                const oldDistrictId = districtSelect.getAttribute('data-old');
                if (oldDistrictId) {
                    districtSelect.value = oldDistrictId;
                    // Kích hoạt event change
                    const distName = districtSelect.options[districtSelect.selectedIndex]?.text;
                    if (districtSelect.value) {
                        loadWards(districtSelect.value, provinceName, distName);
                    }
                }
            })
            .catch(err => {
                console.error('Load district lỗi:', err);
                districtSelect.innerHTML = '<option value="">Lỗi tải dữ liệu</option>';
                districtSelect.disabled = false;
            });
    }

    function resetDistrict() {
        districtSelect.disabled = true;
        districtSelect.innerHTML = '<option value="">-- Chọn tỉnh/thành trước --</option>';
        resetWard();
    }

    if (districtSelect) {
        districtSelect.addEventListener('change', function () {
            const distId = this.value;
            const distName = this.options[this.selectedIndex]?.text;
            if (distId) {
                loadWards(distId, this._provinceName, distName);
            } else {
                resetWard();
            }
        });
    }

    function loadWards(districtId, provinceName, districtName) {
        wardSelect.disabled = true;
        wardSelect.innerHTML = '<option value="">Đang tải...</option>';

        fetchLocationJson([
            `${locationRoutePrefix}/wards/${districtId}`,
            `/wards/${districtId}`,
            `/api/wards/${districtId}`
        ])
            .then(data => {
                wardSelect.innerHTML = '<option value="">-- Chọn phường/xã --</option>';

                data.forEach(w => {
                    const opt = document.createElement('option');
                    opt.value = w.id;
                    opt.textContent = w.name;
                    wardSelect.appendChild(opt);
                });

                wardSelect._provinceName = provinceName;
                wardSelect._districtName = districtName;
                wardSelect.disabled = false;

                // Nếu có giá trị cũ từ input ẩn
                const oldWardId = wardSelect.getAttribute('data-old');
                if (oldWardId) {
                    wardSelect.value = oldWardId;
                }
            })
            .catch(err => {
                console.error('Load ward lỗi:', err);
                wardSelect.innerHTML = '<option value="">Lỗi tải dữ liệu</option>';
                wardSelect.disabled = false;
            });
    }

    function resetWard() {
        if (!wardSelect) return;
        wardSelect.disabled = true;
        wardSelect.innerHTML = '<option value="">-- Chọn quận/huyện trước --</option>';
    }

    // ====================== ĐỊA CHỈ ĐẦY ĐỦ ======================
    function formatAddressPart(value) {
        const text = (value || '').trim();
        if (!text) return '';

        return text.replace(/^(Quận|Huyện|Thị xã|Phường|Xã|Thị trấn)\s+/i, (prefix) => {
            return prefix.toLocaleLowerCase('vi-VN');
        });
    }

    function formatProvinceName(value) {
        const text = (value || '').trim();
        return text.includes('Hà Nội') ? 'Hà Nội' : formatAddressPart(text);
    }

    function updateAddress() {
        const form = locateAddressBtn?.closest('form');
        const houseField = form?.elements.namedItem('house_number') || houseNumberInput;
        const wardField = form?.elements.namedItem('ward_id') || wardSelect;
        const districtField = form?.elements.namedItem('district_id') || districtSelect;
        const addressField = form?.elements.namedItem('address') || fullAddressInput;

        const wardName = wardField?.value
            ? wardField.options[wardField.selectedIndex]?.textContent?.trim() || ''
            : '';
        const districtName = districtField?.value
            ? districtField.options[districtField.selectedIndex]?.textContent?.trim() || ''
            : '';
        const provinceName = wardSelect._provinceName
            || districtSelect._provinceName
            || provinceInput?.value
            || 'Hà Nội';
        const house = houseField?.value?.trim() || '';
        const full = [
            house,
            formatAddressPart(wardName),
            formatAddressPart(districtName),
            formatProvinceName(provinceName)
        ].filter(Boolean).join(', ');

        if (addressField) {
            addressField.value = full;
            addressField.dispatchEvent(new Event('input', { bubbles: true }));
        }

        return full;
    }

    districtSelect?.addEventListener('change', updateAddress);
    wardSelect?.addEventListener('change', updateAddress);
    houseNumberInput?.addEventListener('input', updateAddress);


    // ====================== LEAFLET MAP ======================
    const mapEl = document.getElementById('map');
    if (!mapEl) return;

    if (typeof L === 'undefined') {
        console.error('Leaflet chua duoc load!');
        return;
    }

    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const savedLat = parseFloat(latInput?.value || '');
    const savedLng = parseFloat(lngInput?.value || '');
    const hasSavedLocation = Number.isFinite(savedLat)
        && Number.isFinite(savedLng)
        && savedLat !== 0
        && savedLng !== 0;

    const map = L.map('map').setView(
        hasSavedLocation ? [savedLat, savedLng] : [21.0278, 105.8342],
        hasSavedLocation ? 17 : 11
    );
    const HANOI_BOUNDS = {
        west: 105.25,
        south: 20.52,
        east: 106.05,
        north: 21.40
    };

    const googleStreet = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
        attribution: '© Google Maps',
        maxZoom: 20
    });

    googleStreet.addTo(map);

    let pinMarker = null;

    if (hasSavedLocation) {
        setMapPin(savedLat, savedLng, fullAddressInput?.value || 'Vị trí đã lưu');
    }

    map.on('click', function (e) {
        const { lat, lng } = e.latlng;
        fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json&accept-language=vi`)
            .then(r => r.json())
            .then(data => {
                setMapPin(lat, lng, data.display_name || 'Khong xac dinh');
            })
            .catch(err => console.error('Reverse geocode loi:', err));
    });

    const locateAddressBtn = document.getElementById('locateAddressBtn');
    locateAddressBtn?.addEventListener('click', () => {
        const address = fullAddressInput?.value.trim() || '';
        if (!address) {
            alert('Vui lòng nhập địa chỉ đầy đủ trước khi tìm vị trí.');
            return;
        }

        geocodeAddress(address, 17, true);
    });

    function buildAddressCandidates(query) {
        const currentAddress = (query || '').replace(/\s+/g, ' ').trim();
        const parts = currentAddress.split(',').map(part => part.trim()).filter(Boolean);
        const selectedWard = wardSelect.value
            ? wardSelect.options[wardSelect.selectedIndex]?.textContent?.trim() || ''
            : '';
        const selectedDistrict = districtSelect.value
            ? districtSelect.options[districtSelect.selectedIndex]?.textContent?.trim() || ''
            : '';
        const provinceName = 'Hà Nội';
        const normalizedAddress = normalizeName(currentAddress);
        const wardName = selectedWard && normalizedAddress.includes(normalizeName(selectedWard))
            ? selectedWard
            : parts.find(part => /^(phường|xã|thị trấn)\s+/i.test(part)) || '';
        const districtName = selectedDistrict && normalizedAddress.includes(normalizeName(selectedDistrict))
            ? selectedDistrict
            : parts.find(part => /^(quận|huyện|thị xã)\s+/i.test(part)) || '';
        const streetName = extractStreetName(parts, wardName, districtName);
        const hasStreet = Boolean(streetName);
        const hasWard = Boolean(wardName);

        const candidates = [{
            query: appendVietnam(currentAddress),
            precision: hasStreet ? 'exact' : (hasWard ? 'ward' : 'district'),
            expectedStreet: streetName,
            expectedWard: wardName,
            expectedDistrict: districtName
        }];

        if (hasStreet) {
            candidates.push({
                query: appendVietnam([streetName, wardName, districtName, provinceName].filter(Boolean).join(', ')),
                precision: 'street',
                expectedStreet: streetName,
                expectedWard: wardName,
                expectedDistrict: districtName
            });
        }

        if (hasWard) {
            candidates.push({
                query: appendVietnam([wardName, districtName, provinceName].filter(Boolean).join(', ')),
                precision: 'ward',
                expectedWard: wardName,
                expectedDistrict: districtName
            });
        }

        if (districtName) {
            candidates.push({
                query: appendVietnam([districtName, provinceName].filter(Boolean).join(', ')),
                precision: 'district',
                expectedDistrict: districtName
            });
        }

        return candidates
            .map(item => ({
                ...item,
                query: item.query.replace(/\s+/g, ' ').replace(/\s+,/g, ',').trim()
            }))
            .filter((item, index, arr) => item.query.length >= 6
                && arr.findIndex(candidate => candidate.query === item.query) === index);
    }

    function appendVietnam(address) {
        return /(?:việt nam|vietnam)\s*$/i.test(address)
            ? address
            : `${address}, Vietnam`;
    }

    function extractStreetName(parts, wardName, districtName) {
        const administrativeNames = [wardName, districtName, 'Hà Nội', 'Vietnam']
            .filter(Boolean)
            .map(normalizeName);
        const addressParts = parts.filter(part => !administrativeNames.includes(normalizeName(part)));
        const namedRoad = [...addressParts].reverse().find(part =>
            /^(đường|phố|đại lộ|quốc lộ|tỉnh lộ)\s+/i.test(part)
        );

        if (namedRoad) return namedRoad;

        const houseValue = houseNumberInput?.value.trim() || '';
        const houseIsStillPresent = houseValue
            && normalizeName(parts.join(', ')).includes(normalizeName(houseValue));

        if (!houseIsStillPresent) return '';

        return houseValue
            .split(',')
            .map(part => part.trim())
            .filter(Boolean)
            .reverse()
            .find(part => /[A-Za-zÀ-ỹ]/u.test(part) && !/^(số|ngách|ngõ|hẻm)\s*\d+/i.test(part))
            || houseValue.replace(/^\s*(?:số\s*)?\d+[A-Za-zÀ-ỹ/-]*[\s,]+/iu, '').trim();
    }

    function isInHanoi(lat, lon) {
        return lat >= HANOI_BOUNDS.south
            && lat <= HANOI_BOUNDS.north
            && lon >= HANOI_BOUNDS.west
            && lon <= HANOI_BOUNDS.east;
    }

    async function geocodeAddress(query, zoom = 17, shouldPin = true) {
        const candidates = buildAddressCandidates(query);
        if (!candidates.length) return;

        setLocateButtonLoading(true);

        try {
            for (let index = 0; index < candidates.length; index += 1) {
                const candidate = candidates[index];
                if (index > 0) {
                    await new Promise(resolve => setTimeout(resolve, 1100));
                }

                const params = new URLSearchParams({
                    q: candidate.query,
                    format: 'json',
                    limit: '5',
                    addressdetails: '1',
                    'accept-language': 'vi',
                    countrycodes: 'vn',
                    bounded: '1',
                    viewbox: `${HANOI_BOUNDS.west},${HANOI_BOUNDS.north},${HANOI_BOUNDS.east},${HANOI_BOUNDS.south}`
                });

                const response = await fetch(`https://nominatim.openstreetmap.org/search?${params.toString()}`);
                if (!response.ok) throw new Error(`Nominatim HTTP ${response.status}`);

                const data = await response.json();
                const results = data.filter(item => isInHanoi(parseFloat(item.lat), parseFloat(item.lon)));
                const result = pickBestAddressResult(results, candidate);

                if (!result) continue;

                const lat = parseFloat(result.lat);
                const lon = parseFloat(result.lon);
                const isExactHouse = candidate.precision === 'exact' && hasHouseNumber(result);
                const zoomByPrecision = {
                    exact: isExactHouse ? 18 : 17,
                    street: 17,
                    ward: 15,
                    district: 13
                };

                map.setView([lat, lon], Math.min(zoom, zoomByPrecision[candidate.precision] || 15));

                if (shouldPin) {
                    setMapPin(lat, lon, buildGeocodeLabel(result, candidate.precision, isExactHouse));
                }

                return result;
            }

            alert('Không tìm thấy số nhà hoặc tên đường này tại khu vực đã chọn. Hãy kiểm tra lại cách viết tên đường, hoặc click trực tiếp lên bản đồ để ghim vị trí.');
        } catch (err) {
            console.error('Geocode loi:', err);
            alert('Không tìm được vị trí từ địa chỉ lúc này. Vui lòng thử lại hoặc click trực tiếp lên bản đồ.');
        } finally {
            setLocateButtonLoading(false);
        }
    }

    function hasHouseNumber(result) {
        return Boolean(result?.address?.house_number)
            || ['house', 'building', 'apartments', 'residential'].includes(result?.type);
    }

    function buildGeocodeLabel(result, precision, isExactHouse) {
        if (isExactHouse) return result.display_name;

        const notes = {
            exact: 'Chưa xác định được đúng số nhà; marker đang ở vị trí phù hợp nhất trên tuyến đường.',
            street: 'Không tìm được số nhà; marker được đặt theo tuyến đường.',
            ward: 'Không tìm được tuyến đường; marker được đặt theo phường/xã.',
            district: 'Không tìm được phường/xã; marker được đặt theo quận/huyện.'
        };

        return `${result.display_name}<br><small>${notes[precision] || ''} Bạn có thể kéo marker để chỉnh chính xác.</small>`;
    }

    function pickBestAddressResult(results, candidate) {
        if (!results.length) return null;

        const expectedStreet = normalizeName(candidate.expectedStreet || '');
        const expectedWard = normalizeName(candidate.expectedWard || '');
        const expectedDistrict = normalizeName(candidate.expectedDistrict || '');

        const score = result => {
            const address = result.address || {};
            const resultText = normalizeName([
                address.road,
                address.pedestrian,
                address.residential,
                address.neighbourhood,
                result.display_name
            ].filter(Boolean).join(' '));
            const displayName = normalizeName(result.display_name);

            let points = 0;
            if (hasHouseNumber(result)) points += 8;
            if (expectedStreet && resultText.includes(expectedStreet)) points += 6;
            if (expectedWard && displayName.includes(expectedWard)) points += 3;
            if (expectedDistrict && displayName.includes(expectedDistrict)) points += 2;
            points += Number(result.importance || 0);
            return points;
        };

        const ranked = [...results].sort((a, b) => score(b) - score(a));

        return ranked.find(result => {
            const address = result.address || {};
            const resultText = normalizeName([
                address.road,
                address.pedestrian,
                address.residential,
                address.neighbourhood,
                result.display_name
            ].filter(Boolean).join(' '));
            const displayName = normalizeName(result.display_name);

            if (candidate.precision === 'exact' || candidate.precision === 'street') {
                return expectedStreet && resultText.includes(expectedStreet);
            }

            if (candidate.precision === 'ward') {
                return expectedWard && displayName.includes(expectedWard);
            }

            return !expectedDistrict || displayName.includes(expectedDistrict);
        }) || null;
    }

    function setLocateButtonLoading(isLoading) {
        if (!locateAddressBtn) return;
        locateAddressBtn.disabled = isLoading;
        locateAddressBtn.innerHTML = isLoading
            ? '<i class="bi bi-hourglass-split"></i> Đang tìm...'
            : '<i class="bi bi-search"></i> Tìm vị trí từ địa chỉ';
    }

    function setMapPin(lat, lng, label) {
        const popup = buildPopup(label, lat, lng);

        if (pinMarker) {
            pinMarker.setLatLng([lat, lng]).setPopupContent(popup).openPopup();
        } else {
            pinMarker = L.marker([lat, lng], { draggable: true })
                .addTo(map)
                .bindPopup(popup)
                .openPopup();

            pinMarker.on('dragend', () => {
                const position = pinMarker.getLatLng();
                saveLatLng(position);

                fetch(`https://nominatim.openstreetmap.org/reverse?lat=${position.lat}&lon=${position.lng}&format=json&accept-language=vi`)
                    .then(r => r.json())
                    .then(data => {
                        pinMarker.setPopupContent(buildPopup(data.display_name || 'Khong xac dinh', position.lat, position.lng));
                    })
                    .catch(err => console.error('Reverse geocode loi:', err));
            });
        }

        saveLatLng({ lat, lng });
    }

    function saveLatLng({ lat, lng }) {
        const latEl = document.getElementById('latitude');
        const lngEl = document.getElementById('longitude');
        if (latEl) latEl.value = parseFloat(lat).toFixed(7);
        if (lngEl) lngEl.value = parseFloat(lng).toFixed(7);
    }

    function buildPopup(name, lat, lng) {
        return `<div style="font-family:'Nunito',sans-serif;font-size:.8rem;line-height:1.6">
            <div style="font-weight:700;color:#4e73df;margin-bottom:.3rem">
                <i class="fas fa-map-marker-alt"></i> Vi tri da chon
            </div>
            <div style="color:#5a5c69">${name}</div>
            <div style="margin-top:.4rem;color:#858796;font-size:.75rem">
                ${parseFloat(lat).toFixed(6)}, ${parseFloat(lng).toFixed(6)}
            </div>
        </div>`;
    }
    // ====================== IMAGE UPLOAD ======================
    const imgInput    = document.getElementById('imgInput');
    const previewGrid = document.getElementById('previewGrid');
    const uploadZone  = document.getElementById('uploadZone');

    if (!imgInput || !previewGrid || !uploadZone) return;

    let selectedFiles = [];

    imgInput.addEventListener('change', function () {
        handleFiles(Array.from(this.files));
    });

    uploadZone.addEventListener('dragover', e => {
        e.preventDefault();
        uploadZone.classList.add('dragging');
    });

    uploadZone.addEventListener('dragleave', () => {
        uploadZone.classList.remove('dragging');
    });

    uploadZone.addEventListener('drop', e => {
        e.preventDefault();
        uploadZone.classList.remove('dragging');
        const files = Array.from(e.dataTransfer.files).filter(f => f.type.match('image.*'));
        handleFiles(files);
    });

    function handleFiles(newFiles) {
        const MAX      = 20;
        const MAX_SIZE = 10 * 1024 * 1024;

        newFiles.forEach(file => {
            if (selectedFiles.length >= MAX) {
                alert('Chỉ được tải tối đa 20 ảnh');
                return;
            }
            if (!file.type.match('image/(jpeg|png|webp)')) return;
            if (file.size > MAX_SIZE) {
                alert(`Ảnh "${file.name}" vượt quá 10MB`);
                return;
            }
            selectedFiles.push(file);
            renderPreview(file, selectedFiles.length - 1);
        });

        syncInput();
    }

    function renderPreview(file, index) {
        const reader = new FileReader();
        reader.onload = e => {
            const item = document.createElement('div');
            item.className        = 'img-preview-item';
            item.dataset.index    = index;
            item.innerHTML        = `
                <img src="${e.target.result}" alt="preview">
                <button type="button" class="remove-btn" data-index="${index}">&times;</button>
            `;
            item.querySelector('.remove-btn').addEventListener('click', () => removeImage(index));
            previewGrid.appendChild(item);
        };
        reader.readAsDataURL(file);
    }

    function removeImage(index) {
        selectedFiles.splice(index, 1);
        previewGrid.innerHTML = '';
        selectedFiles.forEach((file, i) => renderPreview(file, i));
        syncInput();
    }

    function syncInput() {
        const dt = new DataTransfer();
        selectedFiles.forEach(f => dt.items.add(f));
        imgInput.files = dt.files;
    }


    // ====================== SIDEBAR DRAWER (MOBILE) ======================
    const sidebarBtn     = document.getElementById('sidebarBtn');
    const sidebarDrawer  = document.getElementById('sidebarDrawer');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarClose   = document.getElementById('sidebarClose');

    function openDrawer()  { sidebarDrawer?.classList.add('open');    sidebarOverlay?.classList.add('show');    document.body.style.overflow = 'hidden'; }
    function closeDrawer() { sidebarDrawer?.classList.remove('open'); sidebarOverlay?.classList.remove('show'); document.body.style.overflow = '';       }

    sidebarBtn?.addEventListener('click', openDrawer);
    sidebarOverlay?.addEventListener('click', closeDrawer);
    sidebarClose?.addEventListener('click', closeDrawer);


    // ====================== SEARCH BÀI ĐĂNG ======================
    const postSearch = document.getElementById('postSearch');
    postSearch?.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.post-manage-card').forEach(card => {
            const title = card.querySelector('.post-manage-title')?.textContent.toLowerCase() ?? '';
            card.style.display = (!q || title.includes(q)) ? '' : 'none';
        });
    });

}); // end DOMContentLoaded
