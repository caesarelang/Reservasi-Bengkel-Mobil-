@extends('layouts.app')
@section('title', 'Input Reservasi')
@section('content')

    <div class="container">
        <div class="row justify-content-center mb-3">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h2>Input Reservasi</h2>
                        <hr>
                        <form action="{{ url('reservation') }}" method="POST" id="reservationForm">
                            @csrf
                            <div class="row">
                                <!-- Kolom Kiri -->
                                <div class="col-md-6 mb-md-0 mb-3">
                                    <div class="row">
                                      <div class="col-12 mb-3">
                                            <label for="service_type">Tipe Layanan <span class="text-danger">*</span></label>
                                            <select id="service_type" class="form-control @error('service_type') is-invalid @enderror" 
                                                    name="service_type" required onchange="toggleServiceType()">
                                                <option value="">--Pilih Tipe Layanan--</option>
                                                <option value="non_package" {{ old('service_type') == 'non_package' ? 'selected' : '' }}>Layanan Service</option>
                                                <option value="warranty_claim" {{ old('service_type') == 'warranty_claim' ? 'selected' : '' }}>Klaim Garansi</option>
                                            </select>
                                            @error('service_type')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Jenis Service (hanya muncul jika pilih non_package) -->
                                        <div class="col-12 mb-3" id="service-category-section" style="display: none;">
                                            <label for="service_category">Jenis Service <span class="text-danger">*</span></label>
                                            <select id="service_category" class="form-control @error('service_category') is-invalid @enderror" 
                                                    name="service_category">
                                                <option value="">--Pilih Jenis Service--</option>
                                                <option value="ringan" {{ old('service_category') == 'ringan' ? 'selected' : '' }}>Service Ringan</option>
                                                <option value="sedang" {{ old('service_category') == 'sedang' ? 'selected' : '' }}>Service Sedang</option>
                                                <option value="berat" {{ old('service_category') == 'berat' ? 'selected' : '' }}>Service Berat</option>
                                            </select>
                                            @error('service_category')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle"></i>
                                                <strong>Service Ringan:</strong> Ganti oli, filter, dll.<br>
                                                <strong>Service Sedang:</strong> Tune up, kampas rem, dll.<br>
                                                <strong>Service Berat:</strong> Overhaul mesin, transmisi, dll.
                                            </small>
                                        </div>

                                        <!-- Pelanggan -->
                                        <div class="col-12 mb-3">
                                            <label for="customer">Pelanggan <span class="text-danger">*</span></label>
                                            <select id="customer" class="form-control @error('customer_id') is-invalid @enderror" 
                                                    name="customer_id" required onchange="loadVehiclesAndWarranties()">
                                                <option value="">--Pilih Pelanggan--</option>
                                                @foreach($customers as $customer)
                                                    <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                                        {{ $customer->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('customer_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Pilihan Garansi (hanya muncul jika pilih warranty_claim) -->
                                        <div class="col-12 mb-3" id="warranty-section" style="display: none;">
                                            <label for="warranty_service">Pilih Garansi <span class="text-danger">*</span></label>
                                            <select id="warranty_service" class="form-control @error('warranty_service_id') is-invalid @enderror" 
                                                    name="warranty_service_id" onchange="loadWarrantyVehicle()">
                                                <option value="">--Pilih Garansi--</option>
                                            </select>
                                            @error('warranty_service_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">Hanya menampilkan garansi yang masih aktif</small>
                                        </div>

                                        <!-- Alert jika tidak ada garansi -->
                                        <div class="col-12 mb-3" id="no-warranty-alert" style="display: none;">
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Pelanggan tidak memiliki garansi yang masih aktif.
                                            </div>
                                        </div>

                                        <!-- Kendaraan -->
                                        <div class="col-12 mb-3" id="vehicle-section" style="display: none;">
                                            <label for="vehicle">Kendaraan Pelanggan <span class="text-danger">*</span></label>
                                            <select id="vehicle" class="form-control @error('vehicle_id') is-invalid @enderror" 
                                                    name="vehicle_id" required onchange="showComplaintSection()">
                                                <option value="">--Pilih Kendaraan--</option>
                                            </select>
                                            @error('vehicle_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Alert jika tidak ada kendaraan -->
                                        <div class="col-12 mb-3" id="no-vehicle-alert" style="display: none;">
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Pelanggan belum memiliki kendaraan. Silakan
                                                <a href="#" id="add-vehicle-link" class="alert-link">tambahkan kendaraan</a>
                                                terlebih dahulu.
                                            </div>
                                        </div>

                                        <!-- Keluhan Kendaraan -->
                                        <div class="col-12 mb-3" id="complaint-section" style="display: none;">
                                            <label for="vehicle_complaint">Keluhan Kendaraan <span class="text-danger">*</span></label>
                                            <textarea name="vehicle_complaint" id="vehicle_complaint" 
                                                      class="form-control @error('vehicle_complaint') is-invalid @enderror" 
                                                      rows="3" placeholder="Jelaskan keluhan atau masalah pada kendaraan..." required>{{ old('vehicle_complaint') }}</textarea>
                                            @error('vehicle_complaint')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Info Garansi Terpilih -->
                                        <div class="col-12 mb-3" id="warranty-info" style="display: none;">
                                            <div class="alert alert-info">
                                                <h6><i class="fas fa-shield-alt"></i> Informasi Garansi</h6>
                                                <div id="warranty-details">
                                                    <!-- Detail garansi akan ditampilkan di sini -->
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tanggal Reservasi -->
                                        <div class="col-12 mb-3">
                                            <label for="reservation_date">Tanggal Reservasi <span class="text-danger">*</span></label>
                                            <input type="date" name="reservation_date" id="reservation_date" 
                                                   class="form-control @error('reservation_date') is-invalid @enderror" 
                                                   min="{{ date('Y-m-d') }}" 
                                                   value="{{ old('reservation_date') }}"
                                                   required onchange="checkSlotAvailability()" />
                                            @error('reservation_date')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Jam Reservasi -->
                                        <div class="col-12 mb-3">
                                            <label for="reservation_time">Jam Reservasi <span class="text-danger">*</span></label>
                                            <select name="reservation_time" id="reservation_time" 
                                                    class="form-control @error('reservation_time') is-invalid @enderror" 
                                                    required onchange="checkSlotAvailability()">
                                                <option value="">--Pilih Jam--</option>
                                                <option value="09:00" {{ old('reservation_time') == '09:00' ? 'selected' : '' }}>09:00</option>
                                                <option value="10:00" {{ old('reservation_time') == '10:00' ? 'selected' : '' }}>10:00</option>
                                                <option value="11:00" {{ old('reservation_time') == '11:00' ? 'selected' : '' }}>11:00</option>
                                                <option value="13:00" {{ old('reservation_time') == '13:00' ? 'selected' : '' }}>13:00</option>
                                                <option value="14:00" {{ old('reservation_time') == '14:00' ? 'selected' : '' }}>14:00</option>
                                                <option value="15:00" {{ old('reservation_time') == '15:00' ? 'selected' : '' }}>15:00</option>
                                                <option value="16:00" {{ old('reservation_time') == '16:00' ? 'selected' : '' }}>16:00</option>
                                            </select>
                                            @error('reservation_time')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <input type="hidden" name="reservation_origin" value="Offline" />
                                        </div>

                                        <!-- Alert ketersediaan slot -->
                                        <div class="col-12 mb-3" id="availability-alert" style="display: none;">
                                            <!-- Alert akan ditampilkan di sini -->
                                        </div>

                                        <!-- BARU: Tombol kirim WhatsApp alternatif saat slot penuh -->
                                        <div class="col-12 mb-3" id="slot-full-actions" style="display: none;">
                                            <div class="card border-warning">
                                                <div class="card-body">
                                                    <h6 class="card-title text-warning">
                                                        <i class="fas fa-exclamation-triangle"></i> Slot Reservasi Penuh
                                                    </h6>
                                                    <p class="card-text small mb-3">
                                                        Slot untuk tanggal dan kategori service yang dipilih sudah penuh. 
                                                        Anda dapat mengirim WhatsApp ke customer dengan pilihan tanggal alternatif.
                                                    </p>
                                                    <button type="button" class="btn btn-warning btn-sm" 
                                                            id="send-alternatives-btn" onclick="sendAlternativeWhatsApp()">
                                                        <i class="fas fa-whatsapp"></i> Kirim Alternatif ke Customer
                                                    </button>
                                                    <div id="whatsapp-status" class="mt-2" style="display: none;">
                                                        <!-- Status pengiriman WhatsApp -->
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Kolom Kanan -->
                                <div class="col-md-6 mb-md-0 mb-3">
                                    <div class="row">
                                        <!-- Paket Layanan (hanya muncul jika pilih layanan paket) -->
                                        <div class="col-12 mb-3" id="package-section" style="display: none;">
                                            <label for="package">Paket Layanan <span class="text-danger">*</span></label>
                                            <select id="package" class="form-control @error('package_id') is-invalid @enderror" 
                                                    name="package_id" onchange="loadPackageProducts()">
                                                <option value="">--Pilih Paket--</option>
                                                @foreach($packages as $package)
                                                    <option value="{{ $package->id }}" {{ old('package_id') == $package->id ? 'selected' : '' }}>
                                                        {{ $package->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('package_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Produk Individual (hanya muncul jika pilih layanan non-paket) -->
                                        <div class="col-12 mb-3" id="individual-products-section" style="display: none;">
                                            <label>Pilih Produk/Komponen <span class="text-danger">*</span></label>
                                            <div class="border p-3 @error('selected_products') border-danger @enderror" style="max-height: 300px; overflow-y: auto;">
                                                @foreach($products as $product)
                                                    <div class="form-check">
                                                        <input class="form-check-input product-checkbox" type="checkbox" 
                                                               name="selected_products[]" value="{{ $product->id }}" 
                                                               id="product{{ $product->id }}" onchange="calculateTotal()"
                                                               {{ in_array($product->id, old('selected_products', [])) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="product{{ $product->id }}">
                                                            {{ $product->name }} - Rp {{ number_format($product->price, 0, ',', '.') }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                            @error('selected_products')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Tampilan Produk/Komponen -->
                                        <div class="col-12 mb-3" id="products-display" style="display: none;">
                                            <label>Produk/Komponen Terpilih</label>
                                            <div class="table-responsive">
                                                <table class="table table-bordered table-sm">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="10%">#</th>
                                                            <th>Nama</th>
                                                            <th width="30%">Harga</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody id="products-list">
                                                        <!-- Produk akan ditampilkan di sini -->
                                                    </tbody>
                                                    <tfoot class="table-secondary">
                                                        <tr>
                                                            <th colspan="2"><strong>Total</strong></th>
                                                            <th>
                                                                <div class="d-flex justify-content-between">
                                                                    <span><strong>Rp</strong></span> 
                                                                    <span id="total-price"><strong>0</strong></span>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>

                                        <!-- Alert jika paket tidak memiliki produk -->
                                        <div class="col-12 mb-3" id="no-products-alert" style="display: none;">
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Paket layanan belum memiliki produk/komponen. Silakan
                                                <a href="#" id="edit-package-link" class="alert-link">tambahkan produk</a>
                                                terlebih dahulu.
                                            </div>
                                        </div>

                                        <!-- Tombol Filter Produk -->
                                        <div class="mb-2" id="product-level-filter">
                                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="filterProductsByCategory('ringan')">Ringan</button>
                                            <button type="button" class="btn btn-outline-warning btn-sm" onclick="filterProductsByCategory('sedang')">Sedang</button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="filterProductsByCategory('berat')">Berat</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="filterProductsByCategory('')">Semua</button>
                                        </div>

                                        <!-- Info kapasitas harian -->
                                        <div class="col-12 mb-3">
                                            <div class="alert alert-info">
                                                <i class="fas fa-info-circle"></i>
                                                <strong>Informasi:</strong><br>
                                                <ul class="mb-0">
                                                    <li>Servis Berat: Maksimal <strong>3 reservasi per minggu</strong></li>
                                                    <li>Servis Sedang: Maksimal <strong>14 reservasi per minggu</strong></li>
                                                    <li>Servis Ringan: Maksimal <strong>5 reservasi per hari</strong></li>
                                                    <li>Montir akan ditentukan kemudian</li>
                                                </ul>
                                                    <li id="warranty-info-text" style="display: none; color: #28a745; font-weight: bold;">
                                                        <i class="fas fa-shield-alt"></i> Layanan garansi GRATIS
                                                    </li>
                                                    <li id="service-category-info-text" style="display: none; color: #007bff; font-weight: bold;">
                                                        <i class="fas fa-tools"></i> <span id="service-category-display">-</span>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <div class="row">
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary btn-block" id="submit-btn">
                                        <i class="fas fa-save"></i> Simpan Reservasi
                                    </button>
                                    <a href="{{ url('reservation') }}" class="btn btn-secondary btn-block mt-2">
                                        <i class="fas fa-arrow-left"></i> Kembali
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    // Data dari controller
    const customers = @json($customers);
    const packages = @json($packages);
    const products = @json($products);
    
    let selectedProducts = [];
    let availabilityCheckTimeout;
    let customerWarranties = []; // Data garansi customer
    let currentSlotCheckData = null; // Data untuk pengecekan slot

    // Initialize form pada page load
    document.addEventListener('DOMContentLoaded', function() {
        // Restore state jika ada old input
        const oldServiceType = '{{ old("service_type") }}';
        const oldCustomerId = '{{ old("customer_id") }}';
        const oldPackageId = '{{ old("package_id") }}';
        const oldSelectedProducts = @json(old('selected_products', []));
        const oldServiceCategory = '{{ old("service_category") }}';
        
        if (oldServiceType) {
            toggleServiceType();
        }
        
        if (oldCustomerId) {
            loadVehiclesAndWarranties();
        }
        
        if (oldPackageId && oldServiceType === 'package') {
            loadPackageProducts();
        }
        
        if (oldSelectedProducts.length > 0 && oldServiceType === 'non_package') {
            calculateTotal();
        }
        
        if (oldServiceCategory && oldServiceType === 'non_package') {
            updateServiceCategoryInfo(oldServiceCategory);
        }
    });

    function toggleServiceType() {
        const serviceType = document.getElementById('service_type').value;
        const packageSection = document.getElementById('package-section');
        const individualProductsSection = document.getElementById('individual-products-section');
        const warrantySection = document.getElementById('warranty-section');
        const serviceCategorySection = document.getElementById('service-category-section');
        const warrantyInfoText = document.getElementById('warranty-info-text');
        const serviceCategoryInfoText = document.getElementById('service-category-info-text');
        
        // Reset form sections
        document.getElementById('package').value = '';
        document.getElementById('service_category').value = '';
        document.querySelectorAll('.product-checkbox').forEach(cb => {
            if (!cb.checked) cb.checked = false;
        });
        hideProductsDisplay();
        
        // Hide all sections first
        packageSection.style.display = 'none';
        individualProductsSection.style.display = 'none';
        warrantySection.style.display = 'none';
        serviceCategorySection.style.display = 'none';
        warrantyInfoText.style.display = 'none';
        serviceCategoryInfoText.style.display = 'none';
        document.getElementById('warranty-info').style.display = 'none';
        document.getElementById('no-warranty-alert').style.display = 'none';
        
        if (serviceType === 'package') {
            packageSection.style.display = 'block';
            // Set required attribute
            document.getElementById('package').setAttribute('required', 'required');
            document.querySelectorAll('.product-checkbox').forEach(cb => cb.removeAttribute('required'));
            document.getElementById('warranty_service').removeAttribute('required');
            document.getElementById('service_category').removeAttribute('required');
        } else if (serviceType === 'non_package') {
            individualProductsSection.style.display = 'block';
            serviceCategorySection.style.display = 'block';
            serviceCategoryInfoText.style.display = 'block';
            // Remove required from package, akan divalidasi via JavaScript
            document.getElementById('package').removeAttribute('required');
            document.getElementById('warranty_service').removeAttribute('required');
            document.getElementById('service_category').setAttribute('required', 'required');
        } else if (serviceType === 'warranty_claim') {
            warrantySection.style.display = 'block';
            warrantyInfoText.style.display = 'block';
            document.getElementById('warranty_service').setAttribute('required', 'required');
            document.getElementById('package').removeAttribute('required');
            document.getElementById('service_category').removeAttribute('required');
            // Load warranties if customer already selected
            const customerId = document.getElementById('customer').value;
            if (customerId) {
                loadCustomerWarranties(customerId);
            }
        } else {
            document.getElementById('package').removeAttribute('required');
            document.getElementById('warranty_service').removeAttribute('required');
            document.getElementById('service_category').removeAttribute('required');
        }
    }

    function updateServiceCategoryInfo(category) {
        const serviceCategoryDisplay = document.getElementById('service-category-display');
        const categoryNames = {
            'ringan': 'Service Ringan',
            'sedang': 'Service Sedang',
            'berat': 'Service Berat'
        };
        
        if (category && categoryNames[category]) {
            serviceCategoryDisplay.textContent = categoryNames[category];
        } else {
            serviceCategoryDisplay.textContent = '-';
        }
    }

    // Fungsi filter produk sesuai level
    function filterProductsByCategory(category) {
        document.querySelectorAll('.form-check').forEach(function(item) {
            const checkbox = item.querySelector('.product-checkbox');
            const productId = parseInt(checkbox.value);
            const product = products.find(p => p.id === productId);
            if (product && product.level === category) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
                checkbox.checked = false; // Uncheck jika tidak sesuai kategori
            }
        });
        calculateTotal(); // Update total jika ada perubahan
    }

    // Event listener untuk service category
    document.getElementById('service_category').addEventListener('change', function() {
        updateServiceCategoryInfo(this.value);
        filterProductsByCategory(this.value); // Tambahkan ini
        // Reset slot check saat kategori berubah
        document.getElementById('slot-full-actions').style.display = 'none';
        document.getElementById('availability-alert').style.display = 'none';
        checkSlotAvailability();
    });

    function loadVehiclesAndWarranties() {
        const customerId = document.getElementById('customer').value;
        const serviceType = document.getElementById('service_type').value;
        
        if (serviceType === 'warranty_claim') {
            loadCustomerWarranties(customerId);
        } else {
            loadVehicles();
        }
    }

    function loadCustomerWarranties(customerId) {
        if (!customerId) return;
        
        const warrantySelect = document.getElementById('warranty_service');
        const noWarrantyAlert = document.getElementById('no-warranty-alert');
        
        // Reset
        warrantySelect.innerHTML = '<option value="">--Memuat garansi...--</option>';
        noWarrantyAlert.style.display = 'none';
        document.getElementById('warranty-info').style.display = 'none';
        
        // AJAX call untuk mengambil garansi customer
        fetch(`{{ url('reservation/get-customer-warranties') }}?customer_id=${customerId}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            warrantySelect.innerHTML = '<option value="">--Pilih Garansi--</option>';
            
            if (data.length > 0) {
                customerWarranties = data;
                data.forEach(warranty => {
                    const option = document.createElement('option');
                    option.value = warranty.service_id;
                    option.textContent = `${warranty.vehicle_name} - ${warranty.warranty_info} (${warranty.service_date})`;
                    warrantySelect.appendChild(option);
                });
            } else {
                noWarrantyAlert.style.display = 'block';
            }
        })
        .catch(error => {
            console.error('Error loading warranties:', error);
            warrantySelect.innerHTML = '<option value="">--Error memuat garansi--</option>';
            noWarrantyAlert.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Gagal memuat data garansi. Silakan refresh halaman.
                </div>
            `;
            noWarrantyAlert.style.display = 'block';
        });
    }

    function loadWarrantyVehicle() {
        const warrantyServiceId = document.getElementById('warranty_service').value;
        const vehicleSelect = document.getElementById('vehicle');
        const vehicleSection = document.getElementById('vehicle-section');
        const warrantyInfo = document.getElementById('warranty-info');
        const warrantyDetails = document.getElementById('warranty-details');
        
        if (warrantyServiceId) {
            const selectedWarranty = customerWarranties.find(w => w.service_id == warrantyServiceId);
            if (selectedWarranty) {
                // Set vehicle automatically
                vehicleSelect.innerHTML = `<option value="${selectedWarranty.vehicle_id}" selected>${selectedWarranty.vehicle_name}</option>`;
                vehicleSection.style.display = 'block';
                
                // Show warranty details
                warrantyDetails.innerHTML = `
                    <p><strong>Kendaraan:</strong> ${selectedWarranty.vehicle_name}</p>
                    <p><strong>Tanggal Service:</strong> ${selectedWarranty.service_date}</p>
                    <p><strong>Garansi:</strong> ${selectedWarranty.warranty_info}</p>
                    <p><strong>Berlaku hingga:</strong> ${selectedWarranty.warranty_end_date}</p>
                    <p class="text-success"><strong>Status:</strong> Masih Berlaku</p>
                `;
                warrantyInfo.style.display = 'block';
                
                // Show complaint section
                showComplaintSection();
            }
        } else {
            vehicleSection.style.display = 'none';
            warrantyInfo.style.display = 'none';
            document.getElementById('complaint-section').style.display = 'none';
        }
    }

    function loadVehicles() {
        const customerId = document.getElementById('customer').value;
        const vehicleSelect = document.getElementById('vehicle');
        const vehicleSection = document.getElementById('vehicle-section');
        const noVehicleAlert = document.getElementById('no-vehicle-alert');
        const complaintSection = document.getElementById('complaint-section');
        const addVehicleLink = document.getElementById('add-vehicle-link');
        
        // Reset
        vehicleSelect.innerHTML = '<option value="">--Pilih Kendaraan--</option>';
        vehicleSection.style.display = 'none';
        noVehicleAlert.style.display = 'none';
        complaintSection.style.display = 'none';
        
        if (customerId) {
            const customer = customers.find(c => c.id == customerId);
            if (customer && customer.vehicles && customer.vehicles.length > 0) {
                customer.vehicles.forEach(vehicle => {
                    const option = document.createElement('option');
                    option.value = vehicle.id;
                    option.textContent = `${vehicle.name} (${vehicle.plate_number || 'No Plat'})`;
                    option.setAttribute('data-plate', vehicle.plate_number || '');
                    vehicleSelect.appendChild(option);
                });
                vehicleSection.style.display = 'block';
                
                // Restore old value jika ada
                const oldVehicleId = '{{ old("vehicle_id") }}';
                if (oldVehicleId) {
                    vehicleSelect.value = oldVehicleId;
                    showComplaintSection();
                }
            } else {
                noVehicleAlert.style.display = 'block';
                addVehicleLink.href = '{{ url("vehicle/create") }}?ref_customer=' + customerId;
            }
        }
    }

    function showComplaintSection() {
        const vehicleId = document.getElementById('vehicle').value;
        const complaintSection = document.getElementById('complaint-section');
        
        if (vehicleId) {
            complaintSection.style.display = 'block';
        } else {
            complaintSection.style.display = 'none';
        }
    }

    function loadPackageProducts() {
        const packageId = document.getElementById('package').value;
        const productsDisplay = document.getElementById('products-display');
        const noProductsAlert = document.getElementById('no-products-alert');
        const editPackageLink = document.getElementById('edit-package-link');
        
        hideProductsDisplay();
        
        if (packageId) {
            const selectedPackage = packages.find(p => p.id == packageId);
            if (selectedPackage && selectedPackage.products && selectedPackage.products.length > 0) {
                selectedProducts = selectedPackage.products;
                displayProducts();
                productsDisplay.style.display = 'block';
                noProductsAlert.style.display = 'none';
            } else {
                noProductsAlert.style.display = 'block';
                editPackageLink.href = '{{ url("package") }}/' + packageId + '/edit';
            }
        }
    }

    function calculateTotal() {
        const serviceType = document.getElementById('service_type').value;
        
        if (serviceType === 'non_package') {
            const checkedBoxes = document.querySelectorAll('.product-checkbox:checked');
            selectedProducts = [];
            
            checkedBoxes.forEach(checkbox => {
                const productId = parseInt(checkbox.value);
                const product = products.find(p => p.id === productId);
                if (product) {
                    selectedProducts.push(product);
                }
            });
            
            if (selectedProducts.length > 0) {
                displayProducts();
                document.getElementById('products-display').style.display = 'block';
            } else {
                hideProductsDisplay();
            }
        }
    }

    function displayProducts() {
        const productsList = document.getElementById('products-list');
        const totalPriceElement = document.getElementById('total-price');
        
        productsList.innerHTML = '';
        let total = 0;
        
        selectedProducts.forEach((product, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${index + 1}</td>
                <td>${product.name}</td>
                <td>
                    <div class="d-flex justify-content-between">
                        <span>Rp</span> 
                        <span>${formatNumber(product.price)}</span>
                    </div>
                </td>
            `;
            productsList.appendChild(row);
            total += parseInt(product.price);
        });
        
        totalPriceElement.innerHTML = `<strong>${formatNumber(total)}</strong>`;
    }

    function hideProductsDisplay() {
        document.getElementById('products-display').style.display = 'none';
        document.getElementById('no-products-alert').style.display = 'none';
    }

    function formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    // BARU: Fungsi untuk check slot availability
    function checkSlotAvailability() {
        const date = document.getElementById('reservation_date').value;
        const time = document.getElementById('reservation_time').value;
        const serviceType = document.getElementById('service_type').value;
        const serviceCategory = document.getElementById('service_category').value;
        const customerId = document.getElementById('customer').value;
        
        const alertDiv = document.getElementById('availability-alert');
        const slotFullActionsDiv = document.getElementById('slot-full-actions');
        
        // Reset displays
        alertDiv.style.display = 'none';
        slotFullActionsDiv.style.display = 'none';
        document.getElementById('submit-btn').disabled = false;
        
        // Clear previous timeout
        if (availabilityCheckTimeout) {
            clearTimeout(availabilityCheckTimeout);
        }
        
        // Hanya check untuk non_package dengan service_category
        if (serviceType !== 'non_package' || !serviceCategory || !date || !time || !customerId) {
            return;
        }
        
        // Simpan data untuk penggunaan di fungsi lain
        currentSlotCheckData = {
            date: date,
            time: time,
            serviceType: serviceType,
            serviceCategory: serviceCategory,
            customerId: customerId
        };
        
        availabilityCheckTimeout = setTimeout(() => {
            fetch('{{ url("reservation/check-slot-availability") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    reservation_date: date,
                    service_type: serviceType,
                    service_category: serviceCategory,
                    customer_id: customerId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.available) {
                    alertDiv.innerHTML = `
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i>
                            ${data.message}
                        </div>
                    `;
                    alertDiv.style.display = 'block';
                    document.getElementById('submit-btn').disabled = false;
                    slotFullActionsDiv.style.display = 'none';
                } else {
                    // Slot penuh - tampilkan alert dan tombol WhatsApp
                    let errorMessages = '';
                    if (data.errors) {
                        Object.values(data.errors).forEach(errors => {
                            errors.forEach(error => {
                                errorMessages += `<li>${error}</li>`;
                            });
                        });
                    } else {
                        errorMessages = `<li>${data.message || 'Slot tidak tersedia'}</li>`;
                    }
                    
                    alertDiv.innerHTML = `
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>Slot tidak tersedia:</strong>
                            <ul class="mb-0 mt-1">${errorMessages}</ul>
                        </div>
                    `;
                    alertDiv.style.display = 'block';
                    document.getElementById('submit-btn').disabled = true;
                    
                    // Tampilkan tombol WhatsApp alternatif
                    slotFullActionsDiv.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error checking slot availability:', error);
                alertDiv.style.display = 'none';
                slotFullActionsDiv.style.display = 'none';
                document.getElementById('submit-btn').disabled = false;
            });
        }, 500); // Debounce 500ms
    }

    // BARU: Fungsi untuk kirim WhatsApp alternatif
    function sendAlternativeWhatsApp() {
        if (!currentSlotCheckData) {
            alert('Data tidak lengkap. Silakan pilih tanggal dan kategori service terlebih dahulu.');
            return;
        }
        
        const sendBtn = document.getElementById('send-alternatives-btn');
        const statusDiv = document.getElementById('whatsapp-status');
        
        // Disable button dan show loading
        sendBtn.disabled = true;
        sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
        statusDiv.style.display = 'none';
        
        // Kirim request ke server
        fetch('{{ url("reservation/send-slot-full-whatsapp") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(currentSlotCheckData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                statusDiv.innerHTML = `
                    <div class="alert alert-success alert-sm">
                        <i class="fas fa-check-circle"></i>
                        ${data.message}
                    </div>
                `;
                sendBtn.innerHTML = '<i class="fas fa-check"></i> Terkirim';
                sendBtn.classList.remove('btn-warning');
                sendBtn.classList.add('btn-success');
            } else {
                statusDiv.innerHTML = `
                    <div class="alert alert-danger alert-sm">
                        <i class="fas fa-exclamation-triangle"></i>
                        ${data.message || 'Gagal mengirim WhatsApp'}
                    </div>
                `;
                sendBtn.disabled = false;
                sendBtn.innerHTML = '<i class="fas fa-whatsapp"></i> Coba Lagi';
            }
            statusDiv.style.display = 'block';
        })
        .catch(error => {
            console.error('Error sending WhatsApp:', error);
            statusDiv.innerHTML = `
                <div class="alert alert-danger alert-sm">
                    <i class="fas fa-exclamation-triangle"></i>
                    Terjadi kesalahan sistem. Silakan coba lagi.
                </div>
            `;
            statusDiv.style.display = 'block';
            sendBtn.disabled = false;
            sendBtn.innerHTML = '<i class="fas fa-whatsapp"></i> Coba Lagi';
        });
    }

    // Form validation
    document.getElementById('reservationForm').addEventListener('submit', function(e) {
        const serviceType = document.getElementById('service_type').value;
        
        if (serviceType === 'package') {
            const packageId = document.getElementById('package').value;
            if (!packageId) {
                e.preventDefault();
                alert('Silakan pilih paket layanan!');
                document.getElementById('package').focus();
                return;
            }
        } else if (serviceType === 'non_package') {
            const serviceCategory = document.getElementById('service_category').value;
            if (!serviceCategory) {
                e.preventDefault();
                alert('Silakan pilih jenis service!');
                document.getElementById('service_category').focus();
                return;
            }
            
            const checkedBoxes = document.querySelectorAll('.product-checkbox:checked');
            if (checkedBoxes.length === 0) {
                e.preventDefault();
                alert('Silakan pilih minimal satu produk/komponen!');
                document.querySelector('.product-checkbox').focus();
                return;
            }
        } else if (serviceType === 'warranty_claim') {
            const warrantyServiceId = document.getElementById('warranty_service').value;
            if (!warrantyServiceId) {
                e.preventDefault();
                alert('Silakan pilih garansi yang akan diklaim!');
                document.getElementById('warranty_service').focus();
                return;
            }
        }
        
        // Disable submit button to prevent double submission
        document.getElementById('submit-btn').disabled = true;
        document.getElementById('submit-btn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    });
</script>

@endsection