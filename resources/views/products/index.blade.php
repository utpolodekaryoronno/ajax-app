@extends('layouts.app')

@section('title', 'Products')

@section('content')
<div class="container-fluid py-4">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Product Management</h4>
        <button class="btn btn-primary" id="btnAdd">
            <i class="fas fa-plus me-1"></i> Add
        </button>
    </div>

    <div class="card shadow border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table
                    id="productTable"
                    class="table table-bordered table-hover w-100 ajax-datatable"
                    data-url="{{ route('products.index') }}"
                    data-export-title="Product List"
                    data-export-filename="products"
                    data-exclude-columns="1,5">  {{-- ছবি(index 1) ও Action(index 5) export এ বাদ --}}
                    <thead class="table-secondary">
                        <tr>
                            <th data-col="DT_RowIndex" class="not-export">#</th>
                            <th data-col="image_preview" data-orderable="false" data-searchable="false">Image</th>
                            <th data-col="name">Name</th>
                            <th data-col="description">Description</th>
                            <th data-col="price">Price</th>
                            <th data-col="action" data-orderable="false" data-searchable="false">Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>


{{-- =====================================================
    Add and Update Modal
===================================================== --}}
<div class="modal fade" id="crudModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">নতুন পণ্য</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="crudForm" enctype="multipart/form-data">
                @csrf
                <div id="methodField"></div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">পণ্যের নাম <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">মূল্য (৳) <span class="text-danger">*</span></label>
                            <input type="number" name="price" id="price" class="form-control" step="0.01">
                        </div>
                        <div class="col-12">
                            <label class="form-label">বিবরণ</label>
                            <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">ছবি <span class="text-danger">*</span></label>
                            <input type="file" name="image" id="image" class="form-control" accept="image/*">
                            <div id="currentImageWrapper" class="mt-2" style="display:none">
                                <small class="text-muted">বর্তমান ছবি:</small><br>
                                <img id="imagePreview" src="" class="mt-1 rounded"
                                    style="max-width:80px;max-height:80px;object-fit:cover;">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বাতিল</button>
                    <button type="submit" id="submitBtn" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> সংরক্ষণ
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- =====================================================
    VIEW Modal
===================================================== --}}
<div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-eye me-2"></i>পণ্যের বিবরণ
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

                {{-- Loading spinner --}}
                <div id="viewLoader" class="text-center py-4">
                    <div class="spinner-border text-info" role="status"></div>
                    <p class="mt-2 text-muted">লোড হচ্ছে...</p>
                </div>

                {{-- Content (লোড হওয়ার পরে দেখাবে) --}}
                <div id="viewContent" style="display:none">
                    <div class="text-center mb-3">
                        <img id="viewImage" src="" alt="Product Image"
                            class="rounded shadow-sm"
                            style="max-width:150px;max-height:150px;object-fit:cover;">
                        <div id="viewNoImage" class="text-muted" style="display:none">
                            <i class="fas fa-image fa-3x text-secondary"></i>
                            <p class="mt-1 small">কোনো ছবি নেই</p>
                        </div>
                    </div>

                    <table class="table table-bordered table-sm">
                        <tr>
                            <th class="bg-light" width="35%">নাম</th>
                            <td id="viewName"></td>
                        </tr>
                        <tr>
                            <th class="bg-light">মূল্য</th>
                            <td id="viewPrice"></td>
                        </tr>
                        <tr>
                            <th class="bg-light">বিবরণ</th>
                            <td id="viewDescription"></td>
                        </tr>
                        <tr>
                            <th class="bg-light">তৈরির তারিখ</th>
                            <td id="viewCreatedAt"></td>
                        </tr>
                    </table>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বন্ধ করুন</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- <script>
$(document).ready(function () {

    let $modal = $('#crudModal');
    let $viewModal = $('#viewModal');
    let $form  = $('#crudForm');

    // ADD
    $('#btnAdd').on('click', function () {
        openModal('নতুন পণ্য যোগ করুন', '{{ route("products.store") }}', false);
        $modal.modal('show');
    });

    // EDIT
    $(document).on('click', '.btn-edit', function () {
        let $btn = $(this);

        openModal(
            'পণ্য আপডেট করুন',
            '{{ url("products") }}/' + $btn.data('id'),
            true
        );

        $('#name').val($btn.data('name'));
        $('#price').val($btn.data('price'));
        $('#description').val($btn.data('description'));

        let img = $btn.data('image');
        if (img) {
            $('#imagePreview').attr('src', img);
            $('#currentImageWrapper').show();
        } else {
            $('#currentImageWrapper').hide();
        }

        $modal.modal('show');
    });

    // SUBMIT
    $form.on('submit', function (e) {
        e.preventDefault();

        let formData = new FormData(this);
        let isPut    = $form.data('method') === 'PUT';
        if (isPut) formData.append('_method', 'PUT');

        let $btn     = $('#submitBtn');
        let origText = $btn.html();
        $btn.prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span>অপেক্ষা করুন...');

        $.ajax({
            url        : $form.attr('action'),
            method     : 'POST',
            data       : formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (!res.success) return;
                $modal.modal('hide');
                toastr.success(res.message);
                $('#productTable').DataTable().ajax.reload(null, false);
            },
            error: function (xhr) {
                toastr.error(
                    xhr.status === 422
                        ? xhr.responseJSON.message
                        : 'কিছু একটা সমস্যা হয়েছে!'
                );
            },
            complete: function () {
                $btn.prop('disabled', false).html(origText);
            }
        });
    });

    // Modal helper
    function openModal(title, action, isPut) {
        $('#modalTitle').text(title);
        $form[0].reset();
        $form.attr('action', action).data('method', isPut ? 'PUT' : 'POST');
        $('#currentImageWrapper').hide();
        $('#imagePreview').attr('src', '');
        $('#methodField').html(
            isPut ? '<input type="hidden" name="_method" value="PUT">' : ''
        );
    }

});
</script> --}}

<script>
$(document).ready(function () {

    let $crudModal = $('#crudModal');
    let $viewModal = $('#viewModal');
    let $form      = $('#crudForm');

    // =====================================================
    // ADD
    // =====================================================
    $('#btnAdd').on('click', function () {
        openModal('নতুন পণ্য যোগ করুন', '{{ route("products.store") }}', false);
        $crudModal.modal('show');
    });

    // =====================================================
    // EDIT
    // =====================================================
    $(document).on('click', '.btn-edit', function () {
        let $btn = $(this);

        openModal(
            'পণ্য আপডেট করুন',
            '{{ url("products") }}/' + $btn.data('id'),
            true
        );

        $('#name').val($btn.data('name'));
        $('#price').val($btn.data('price'));
        $('#description').val($btn.data('description'));

        let img = $btn.data('image');
        if (img) {
            $('#imagePreview').attr('src', img);
            $('#currentImageWrapper').show();
        } else {
            $('#currentImageWrapper').hide();
        }

        $crudModal.modal('show');
    });

    // =====================================================
    // VIEW — AJAX দিয়ে data load করবে
    // =====================================================
    $(document).on('click', '.btn-view', function () {
        let url = $(this).data('url');

        // modal খুলুন, loader দেখান, content লুকান
        $('#viewLoader').show();
        $('#viewContent').hide();
        $viewModal.modal('show');

        $.ajax({
            url    : url,
            method : 'GET',
            success: function (res) {
                if (!res.success) return;

                let d = res.data;

                // image
                if (d.image) {
                    $('#viewImage').attr('src', '/storage/' + d.image).show();
                    $('#viewNoImage').hide();
                } else {
                    $('#viewImage').hide();
                    $('#viewNoImage').show();
                }

                // fields
                $('#viewName').text(d.name || '—');
                $('#viewPrice').text('৳ ' + parseFloat(d.price).toLocaleString('bn-BD'));
                $('#viewDescription').text(d.description || '—');
                $('#viewCreatedAt').text(
                    new Date(d.created_at).toLocaleDateString('bn-BD', {
                        year : 'numeric',
                        month: 'long',
                        day  : 'numeric',
                    })
                );

                // loader লুকান, content দেখান
                $('#viewLoader').hide();
                $('#viewContent').show();
            },
            error: function () {
                $viewModal.modal('hide');
                toastr.error('তথ্য লোড করতে সমস্যা হয়েছে!');
            }
        });
    });

    // =====================================================
    // FORM SUBMIT
    // =====================================================
    $form.on('submit', function (e) {
        e.preventDefault();

        let formData = new FormData(this);
        let isPut    = $form.data('method') === 'PUT';
        if (isPut) formData.append('_method', 'PUT');

        let $btn     = $('#submitBtn');
        let origText = $btn.html();
        $btn.prop('disabled', true)
            .html('<span class="spinner-border spinner-border-sm me-1"></span>অপেক্ষা করুন...');

        $.ajax({
            url        : $form.attr('action'),
            method     : 'POST',
            data       : formData,
            processData: false,
            contentType: false,
            success: function (res) {
                if (!res.success) return;
                $crudModal.modal('hide');
                toastr.success(res.message);
                $('#productTable').DataTable().ajax.reload(null, false);
            },
            error: function (xhr) {
                toastr.error(
                    xhr.status === 422
                        ? xhr.responseJSON.message
                        : 'কিছু একটা সমস্যা হয়েছে!'
                );
            },
            complete: function () {
                $btn.prop('disabled', false).html(origText);
            }
        });
    });

    // =====================================================
    // Modal Reset Helper
    // =====================================================
    function openModal(title, action, isPut) {
        $('#modalTitle').text(title);
        $form[0].reset();
        $form.attr('action', action).data('method', isPut ? 'PUT' : 'POST');
        $('#currentImageWrapper').hide();
        $('#imagePreview').attr('src', '');
        $('#methodField').html(
            isPut ? '<input type="hidden" name="_method" value="PUT">' : ''
        );
    }

});
</script>
@endpush
