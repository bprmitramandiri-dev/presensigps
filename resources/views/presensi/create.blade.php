@extends('layouts.presensi')

@section('header')
<div class="appHeader bg-primary text-light">
    <div class="left">
        <a href="javascript:;" class="headerButton goBack">
            <ion-icon name="chevron-back-outline"></ion-icon>
        </a>
    </div>
    <div class="pageTitle">E-Absensi</div>
    <div class="right"></div>
</div>

<style>
    .webcam-capture,
    .webcam-capture video {
        display: inline-block;
        width: 100% !important;
        margin: auto;
        height: auto !important;
        border-radius: 15px;
    }

    #map {
        height: 200px;
        border-radius: 15px;
        overflow: hidden;
    }
</style>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endsection

@section('content')
<div class="row" style="margin-top: 70px">
    <div class="col">
        <input type="hidden" id="Lokasi">
        <div class="webcam-capture"></div>
    </div>
</div>

<div class="row mt-2">
    <div class="col">
        @if($cek > 0)
            <button id="takeabsen" class="btn btn-danger btn-block">
                <ion-icon name="camera-outline"></ion-icon> Absen Pulang
            </button>
        @else
            <button id="takeabsen" class="btn btn-primary btn-block">
                <ion-icon name="camera-outline"></ion-icon> Absen Masuk
            </button>
        @endif
    </div>
</div>

<div class="row mt-2">
    <div class="col">
        <div id="map"></div>
    </div>
</div>

<audio id="notifikasi_in">
    <source src="{{ asset('assets/sound/notifikasi_in.mpeg') }}" type="audio/mpeg">
</audio>
<audio id="notifikasi_out">
    <source src="{{ asset('assets/sound/notifikasi_out.mpeg') }}" type="audio/mpeg">
</audio>
@endsection

@push('myscript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>

<script>
$(document).ready(function() {

    var notifikasi_in = document.getElementById("notifikasi_in");
    var notifikasi_out = document.getElementById("notifikasi_out");

    Webcam.set({
        height: 480,
        width: 640,
        image_format: 'jpeg',
        jpeg_quality: 80
    });
    Webcam.attach('.webcam-capture');

    var lokasi = document.getElementById('Lokasi');
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(successCallback, errorCallback);
    } else {
        alert("Browser tidak mendukung geolocation.");
    }

    function successCallback(position) {
        lokasi.value = position.coords.latitude + "," + position.coords.longitude;
        var map = L.map('map').setView([position.coords.latitude, position.coords.longitude], 17);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        L.marker([position.coords.latitude, position.coords.longitude]).addTo(map)
            .bindPopup("Lokasi Anda").openPopup();

        L.circle([-8.581018920386265, 115.18673195364808], {
            color: 'red',
            fillColor: '#f03',
            fillOpacity: 0.5,
            radius: 15
        }).addTo(map);
    }

    function errorCallback(error) {
        console.error(error);
        Swal.fire({
            title: 'Gagal!',
            text: 'Tidak bisa mendapatkan lokasi. Pastikan GPS aktif & izin lokasi diaktifkan.',
            icon: 'error'
        });
    }

    $("#takeabsen").click(function(e) {
        e.preventDefault();
        Webcam.snap(function(uri) {
            var image = uri;
            var lokasiVal = $("#Lokasi").val();

            if (!lokasiVal) {
                Swal.fire({
                    title: 'Lokasi Tidak Terdeteksi!',
                    text: 'Aktifkan GPS dan coba lagi.',
                    icon: 'warning'
                });
                return;
            }

            $.ajax({
                type: 'POST',
                url: '/presensi/store',
                data: {
                    _token: "{{ csrf_token() }}",
                    image: image,
                    lokasi: lokasiVal
                },
                dataType: 'json',
                cache: false,
                success: function(respond) {
                    if (respond.status === "success") {
                        if (respond.type === "in") {
                            notifikasi_in.play();
                        } else {
                            notifikasi_out.play();
                        }
                        Swal.fire({
                            title: 'Berhasil!',
                            text: respond.message,
                            icon: 'success'
                        });
                        setTimeout(function() {
                            location.href = '/dashboard';
                        }, 3000);
                    } else {
                        Swal.fire({
                            title: 'Error!',
                            text: respond.message,
                            icon: 'error',
                            confirmButtonText: 'OK'
                        });
                    }
                },
                error: function(xhr) {
                    Swal.fire({
                        title: 'Gagal!',
                        text: 'Terjadi kesalahan koneksi ke server.',
                        icon: 'error'
                    });
                    console.error(xhr.responseText);
                }
            });
        });
    });
});
</script>
@endpush
