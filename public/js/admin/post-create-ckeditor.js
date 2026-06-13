// ====================== CKEDITOR 5 ======================
let descriptionEditor;

const stripHtml = (html) => {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    return tmp.textContent || tmp.innerText || '';
};

ClassicEditor.create(document.getElementById('description-editor'), {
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
    descriptionEditor = editor;
    const hidden = document.getElementById('description-hidden');

    if (hidden?.value) {
        editor.setData(hidden.value);
    }

    editor.model.document.on('change:data', () => {
        const data = editor.getData();
        if (hidden) hidden.value = data;
        const counter = document.getElementById('descCount');
        if (counter) counter.textContent = stripHtml(data).length;
    });

    const counter = document.getElementById('descCount');
    if (counter) counter.textContent = stripHtml(editor.getData()).length;
}).catch(console.error);

// ====================== TITLE COUNTER ======================
document.getElementById('title')?.addEventListener('input', function () {
    const counter = document.getElementById('titleCount');
    if (counter) counter.textContent = this.value.length;
});

// ====================== STEP NAVIGATION ======================
document.querySelectorAll('.step').forEach(step => {
    step.addEventListener('click', function (e) {
        e.preventDefault();

        document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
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

window.addEventListener('load', () => {
    document.querySelector('.step[href="#section-1"]')?.classList.add('active');
});

// ====================== DOM ======================
const provinceInput = document.getElementById('province');
const provinceIdInput = document.getElementById('province_id_input');
const districtSelect = document.getElementById('district');
const wardSelect = document.getElementById('ward');
const houseInput = document.getElementById('houseNumber');
const fullAddressDisplay = document.getElementById('fullAddressDisplay');
const fullAddressInput = document.getElementById('fullAddressInput');

// ====================== PROVINCE / WARD ======================
if (provinceIdInput && provinceIdInput.value && districtSelect) {
    loadDistricts(provinceIdInput.value, provinceInput?.value || 'Thành phố Hà Nội');
    loadProvinceGeoJson(provinceInput?.value || 'Thành phố Hà Nội');
}

function loadDistricts(provinceId, provinceName) {
    districtSelect.disabled = true;
    districtSelect.innerHTML = '<option value="">Đang tải...</option>';
    resetWard();

    fetch('/districts/' + provinceId)
        .then(r => r.json())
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
            
            const oldDistrictId = districtSelect.getAttribute('data-old');
            if (oldDistrictId) {
                districtSelect.value = oldDistrictId;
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

    fetch('/wards/' + districtId)
        .then(r => r.json())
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
            
            const oldWardId = wardSelect.getAttribute('data-old');
            if (oldWardId) {
                wardSelect.value = oldWardId;
                const wardName = wardSelect.options[wardSelect.selectedIndex]?.text;
                updateAddress(wardName || '', provinceName, districtName);
                highlightWardOnMap(wardName || '');
            } else {
                updateAddress('', provinceName, districtName);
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
    updateAddress('', '', '');
    resetWardStyle();
}

if (wardSelect) {
    wardSelect.addEventListener('change', function () {
        const wardId = this.value;
        const wardName = this.options[this.selectedIndex]?.text;
        if (wardId) {
            updateAddress(wardName, this._provinceName || '', this._districtName || '');
            highlightWardOnMap(wardName);
        } else {
            updateAddress('', this._provinceName || '', this._districtName || '');
            resetWardStyle();
        }
    });
}

// ====================== ĐỊA CHỈ ĐẦY ĐỦ ======================
function updateAddress(wardName, provinceName, districtName) {
    const house = houseInput?.value.trim() || '';
    const full = [house, wardName, districtName, provinceName].filter(Boolean).join(', ');

    if (fullAddressDisplay) {
        fullAddressDisplay.textContent = full || '-- Chọn tỉnh/thành, quận/huyện và phường/xã --';
    }

    if (fullAddressInput) {
        fullAddressInput.value = full;
    }
}

houseInput?.addEventListener('input', function () {
    const wardName = wardSelect?.options[wardSelect.selectedIndex]?.text || '';
    updateAddress(wardName, wardSelect?._provinceName || '', wardSelect?._districtName || '');
});

// ====================== LEAFLET MAP ======================
const map = L.map('map').setView([10.5216, 105.1259], 10);

const googleStreet = L.tileLayer(
    'https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}',
    { attribution: '© Google Maps', maxZoom: 20 }
);

const googleSatellite = L.tileLayer(
    'https://mt1.google.com/vt/lyrs=s&x={x}&y={y}&z={z}',
    { attribution: '© Google Maps', maxZoom: 20 }
);

const googleHybrid = L.tileLayer(
    'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}',
    { attribution: '© Google Maps', maxZoom: 20 }
);

googleStreet.addTo(map);

L.control.layers({
    '🗺 Bản đồ': googleStreet,
    '🛰 Vệ tinh': googleSatellite,
    '🛰 Vệ tinh + tên': googleHybrid
}, null, { position: 'topright' }).addTo(map);

let geoLayer = null;
let pinMarker = null;

function clearGeoLayer() {
    if (geoLayer) {
        map.removeLayer(geoLayer);
        geoLayer = null;
    }
}

function loadProvinceGeoJson(provinceName) {
    const key = normalizeSearch(provinceName);
    const file = provinceGeojsonMap[key];

    clearGeoLayer();

    if (!file) return;

    fetch(file)
        .then(r => r.json())
        .then(data => {
            geoLayer = L.geoJSON(data, {
                style: {
                    color: '#aaaaaa',
                    weight: 1,
                    fillOpacity: 0,
                    opacity: 0.5
                },
                onEachFeature(feature, layer) {
                    layer.bindPopup(feature.properties.ten_xa || '');

                    layer.on('click', (e) => {
                        L.DomEvent.stopPropagation(e);
                        map.fire('click', { latlng: e.latlng });
                    });
                }
            }).addTo(map);

            if (geoLayer.getBounds().isValid()) {
                map.fitBounds(geoLayer.getBounds(), { padding: [20, 20] });
            }
        })
        .catch(err => {
            console.error('Lỗi tải GeoJSON:', err);
        });
}

// Click map — reverse geocode + pin
map.on('click', function (e) {
    const { lat, lng } = e.latlng;

    fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json&accept-language=vi`)
        .then(r => r.json())
        .then(data => {
            const popup = buildPopup(data.display_name || 'Không xác định', lat, lng);

            if (pinMarker) {
                pinMarker.setLatLng(e.latlng).setPopupContent(popup).openPopup();
            } else {
                pinMarker = L.marker(e.latlng, { draggable: true })
                    .addTo(map)
                    .bindPopup(popup)
                    .openPopup();

                pinMarker.on('dragend', () => saveLatLng(pinMarker.getLatLng()));
            }

            saveLatLng({ lat, lng });
        })
        .catch(console.error);
});

// Zoom + pin khi nhập số nhà
houseInput?.addEventListener('input', debounce(function () {
    const house = this.value.trim();
    const wardName = wardSelect?.options[wardSelect.selectedIndex]?.text || '';
    const districtName = wardSelect?._districtName || '';
    const provinceName = wardSelect?._provinceName || '';

    if (!house || !wardName || !provinceName) return;

    const query = `${house}, ${wardName}, ${districtName}, ${provinceName}, Vietnam`;

    fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&limit=1&accept-language=vi`)
        .then(r => r.json())
        .then(data => {
            if (!data.length) return;

            const { lat, lon, display_name } = data[0];
            map.setView([lat, lon], 17);

            const popup = buildPopup(display_name, lat, lon);

            if (pinMarker) {
                pinMarker.setLatLng([lat, lon]).setPopupContent(popup).openPopup();
            } else {
                pinMarker = L.marker([lat, lon], { draggable: true })
                    .addTo(map)
                    .bindPopup(popup)
                    .openPopup();

                pinMarker.on('dragend', () => saveLatLng(pinMarker.getLatLng()));
            }

            saveLatLng({ lat, lng: lon });
        })
        .catch(console.error);
}, 800));

// ====================== HIGHLIGHT WARD ======================
function highlightWardOnMap(wardName) {
    if (!geoLayer) return;

    const norm = normalizeName(wardName);
    let matchedLayer = null;

    geoLayer.eachLayer(layer => {
        const featureName = layer.feature?.properties?.ten_xa || '';
        const isMatch = normalizeName(featureName) === norm;

        layer.setStyle(isMatch
            ? {
                color: '#4e73df',
                weight: 2.5,
                fillColor: '#4e73df',
                fillOpacity: 0.3,
                opacity: 1
            }
            : {
                color: '#aaaaaa',
                weight: 1,
                fillOpacity: 0,
                opacity: 0.15
            }
        );

        if (isMatch) {
            matchedLayer = layer;
        }
    });

    if (matchedLayer) {
        map.fitBounds(matchedLayer.getBounds(), { padding: [20, 20] });
        matchedLayer.openPopup();
    }
}

function resetWardStyle() {
    if (!geoLayer) return;

    geoLayer.eachLayer(layer => {
        layer.setStyle({
            color: '#aaaaaa',
            weight: 1,
            fillOpacity: 0,
            opacity: 0.5
        });
    });
}

// ====================== HELPERS ======================
function saveLatLng({ lat, lng }) {
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');

    if (latInput) latInput.value = parseFloat(lat).toFixed(7);
    if (lngInput) lngInput.value = parseFloat(lng).toFixed(7);
}

function buildPopup(name, lat, lng) {
    return `
        <div style="font-family:'Nunito',sans-serif;font-size:.8rem;line-height:1.6">
            <div style="font-weight:700;color:#4e73df;margin-bottom:.3rem">
                <i class="fas fa-map-marker-alt"></i> Vị trí đã chọn
            </div>
            <div style="color:#5a5c69">${name}</div>
            <div style="margin-top:.4rem;color:#858796;font-size:.75rem">
                📍 ${parseFloat(lat).toFixed(6)}, ${parseFloat(lng).toFixed(6)}
            </div>
        </div>
    `;
}

function normalizeName(str) {
    if (!str) return '';
    return str
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/^(xa|phuong|thi ?tran|thi ?xa|quan)\s*/i, '')
        .replace(/\s+/g, '')
        .trim();
}

function debounce(fn, delay) {
    let t;
    return function (...args) {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), delay);
    };
}

// ====================== IMAGE UPLOAD ======================
const imgInput = document.getElementById('imgInput');
const previewGrid = document.getElementById('previewGrid');
const uploadZone = document.getElementById('uploadZone');

let selectedFiles = [];

imgInput?.addEventListener('change', function () {
    handleFiles(Array.from(this.files));
});

uploadZone?.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadZone.classList.add('dragging');
});

uploadZone?.addEventListener('dragleave', () => {
    uploadZone.classList.remove('dragging');
});

uploadZone?.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadZone.classList.remove('dragging');
    const files = Array.from(e.dataTransfer.files).filter(f => f.type.match('image.*'));
    handleFiles(files);
});

function handleFiles(newFiles) {
    const MAX = 20;
    const MAX_SIZE = 10 * 1024 * 1024;

    newFiles.forEach(file => {
        if (selectedFiles.length >= MAX) return;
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

    reader.onload = (e) => {
        const item = document.createElement('div');
        item.className = 'img-preview-item';
        item.dataset.index = index;
        item.innerHTML = `
            <img src="${e.target.result}" alt="preview">
            <button type="button" class="remove-btn" onclick="removeImage(${index})">&times;</button>
        `;
        previewGrid?.appendChild(item);
    };

    reader.readAsDataURL(file);
}

function removeImage(index) {
    selectedFiles.splice(index, 1);
    if (previewGrid) previewGrid.innerHTML = '';
    selectedFiles.forEach((file, i) => renderPreview(file, i));
    syncInput();
}

function syncInput() {
    if (!imgInput) return;

    const dt = new DataTransfer();
    selectedFiles.forEach(f => dt.items.add(f));
    imgInput.files = dt.files;
}

window.removeImage = removeImage;