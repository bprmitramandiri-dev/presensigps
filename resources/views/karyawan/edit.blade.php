<div class="edit-form-wrapper">
<form action="/karyawan/{{ $karyawan->nik }}/update" method="POST">
    @csrf

    <div class="row">
        <div class="col-12">
            <label>NIK</label>
            <input type="text" class="form-control" value="{{ $karyawan->nik }}" readonly>
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12">
            <label>Nama Lengkap</label>
            <input type="text" class="form-control" name="nama_lengkap" value="{{ $karyawan->nama_lengkap }}">
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12">
            <label>Jabatan</label>
            <input type="text" class="form-control" name="jabatan" value="{{ $karyawan->jabatan }}">
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12">
            <label>No HP</label>
            <input type="text" class="form-control" name="no_hp" value="{{ $karyawan->no_hp }}">
        </div>
    </div>

    <div class="row mt-2">
        <div class="col-12">
            <label>Departemen</label>
            <select name="kode_dept" class="form-select">
                @foreach ($departemen as $dept)
                    <option value="{{ $dept->kode_dept }}"
                        @if($dept->kode_dept == $karyawan->kode_dept) selected @endif>
                        {{ $dept->nama_dept }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <button class="btn btn-primary w-100">Update</button>
        </div>
    </div>

</form>

</div>
