<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Hash;

class PresensiController extends Controller
{
    public function create()
    {
        $hariini = date("Y-m-d");
        $user = Auth::guard('karyawan')->user();

        if (!$user) {
            return redirect('/')->with('error', 'Silakan login terlebih dahulu.');
        }

        $nik = $user->nik;
        $cek = DB::table('presensi')->where('tgl_presensi', $hariini)->where('nik', $nik)->count();

        return view('presensi.create', compact('cek'));
    }

    public function store(Request $request)
    {
        $user = Auth::guard('karyawan')->user();

        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
        }

        $nik = $user->nik;
        $tgl_presensi = date("Y-m-d");
        $jam = date("H:i:s");
        $latitudekantor = -8.581018920386265;
        $longitudekantor = 115.18673195364808;

        $lokasi = $request->lokasi;
        if (!$lokasi) {
            return response()->json(['status' => 'error', 'message' => 'Lokasi tidak ditemukan.']);
        }

        $lokasiuser = explode(",", $lokasi);
        $latitudeuser = $lokasiuser[0];
        $longitudeuser = $lokasiuser[1];
        $jarak = $this->distance($latitudekantor, $longitudekantor, $latitudeuser, $longitudeuser);
        $radius = round($jarak["meters"]);

        $cek = DB::table('presensi')->where('tgl_presensi', $tgl_presensi)->where('nik', $nik)->count();
        $ket = $cek > 0 ? "out" : "in";

        $image = $request->image;
        if (!$image) {
            return response()->json(['status' => 'error', 'message' => 'Foto tidak ditemukan.']);
        }

        $formatName = $nik . "-" . $tgl_presensi . "-" . $ket;
        $image_parts = explode(";base64,", $image);
        $image_base64 = base64_decode($image_parts[1]);

        if ($radius > 10) {
            return response()->json(['status' => 'error', 'message' => 'Anda berada di luar radius absensi.']);
        }

        if ($cek > 0) {
            // Absen pulang
            $fileName = $formatName . "-out-" . date("His") . ".png";
            $data_pulang = [
                'jam_out' => $jam,
                'foto_out' => $fileName,
                'lokasi_out' => $lokasi
            ];

            $update = DB::table('presensi')->where('tgl_presensi', $tgl_presensi)->where('nik', $nik)->update($data_pulang);

            if ($update) {
                Storage::disk('public')->put('uploads/absensi/' . $fileName, $image_base64);
                return response()->json(['status' => 'success', 'message' => 'Terima kasih, hati-hati di jalan!', 'type' => 'out']);
            }
        } else {
            // Absen masuk
            $fileName = $formatName . "-in-" . date("His") . ".png";
            $data = [
                'nik' => $nik,
                'tgl_presensi' => $tgl_presensi,
                'jam_in' => $jam,
                'foto_in' => $fileName,
                'lokasi_in' => $lokasi
            ];

            $simpan = DB::table('presensi')->insert($data);

            if ($simpan) {
                Storage::disk('public')->put('uploads/absensi/' . $fileName, $image_base64);
                return response()->json(['status' => 'success', 'message' => 'Terima kasih, selamat bekerja!', 'type' => 'in']);
            }
        }

        return response()->json(['status' => 'error', 'message' => 'Gagal menyimpan presensi.']);
    }

    // === Hitung jarak ===
    private function distance($lat1, $lon1, $lat2, $lon2)
    {
        $theta = $lon1 - $lon2;
        $miles = (sin(deg2rad($lat1)) * sin(deg2rad($lat2))) +
                 (cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta)));
        $miles = acos($miles);
        $miles = rad2deg($miles);
        $miles = $miles * 60 * 1.1515;
        $kilometers = $miles * 1.609344;
        $meters = $kilometers * 1000;
        return compact('meters');
    }

    // === Edit profile ===
    public function editprofile()
    {
        $user = Auth::guard('karyawan')->user();

        if (!$user) {
            return redirect('/')->with('error', 'Silakan login terlebih dahulu.');
        }

        $karyawan = DB::table('karyawan')->where('nik', $user->nik)->first();
        return view('presensi.editprofile', compact('karyawan'));
    }

    // === Update profile ===
    public function updateprofile(Request $request)
    {
        $user = Auth::guard('karyawan')->user();

        if (!$user) {
            return redirect('/')->with('error', 'Silakan login terlebih dahulu.');
        }

        $nik = $user->nik;
        $karyawan = DB::table('karyawan')->where('nik', $nik)->first();

        $data = [
            'nama_lengkap' => $request->nama_lengkap,
            'no_hp' => $request->no_hp,
        ];

        if (!empty($request->password)) {
            $data['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('foto')) {
            $foto = $nik . "." . $request->file('foto')->getClientOriginalExtension();
            $request->file('foto')->storeAs('public/uploads/karyawan', $foto);
            $data['foto'] = $foto;
        }

        $update = DB::table('karyawan')->where('nik', $nik)->update($data);

        if ($update) {
            return Redirect::back()->with(['success' => 'Data berhasil diperbarui.']);
        } else {
            return Redirect::back()->with(['error' => 'Data gagal diperbarui.']);
        }
    }

    public function histori()
    {
        $namabulan = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",
        "September", "Oktober", "November", "Desember"];
        return view('presensi.histori', compact('namabulan'));
    }

public function gethistori(Request $request)
{
    $bulan = $request->bulan;
    $tahun = $request->tahun;
    $nik = Auth::guard('karyawan')->user()->nik;

    $histori = DB::table('presensi')
        ->whereMonth('tgl_presensi', $bulan)
        ->whereYear('tgl_presensi', $tahun)
        ->where('nik', $nik)
        ->orderBy('tgl_presensi', 'desc')
        ->get();

    // kembalikan view untuk AJAX
    return view('presensi.gethistori', compact('histori'));
}

public function izin(){
    $nik = Auth::guard('karyawan')->user()->nik;
    $dataizin = DB::table('pengajuan_izin')->where('nik',$nik)->get();
    return view('presensi.izin', compact('dataizin'));
}

public function buatizin(){
    return view('presensi.buatizin');
}

public function storeizin(Request $request){
    $nik = Auth::guard('karyawan')->user()->nik;
    $tgl_izin = $request->tgl_izin;
    $status = $request->status;
    $keterangan = $request->keterangan;    

    $data = [
        'nik' => $nik,
        'tgl_izin' => $tgl_izin,
        'status' => $status,
        'keterangan' => $keterangan
    ];
    $simpan = DB::table('pengajuan_izin')->insert($data);

    if ($simpan) {
    return redirect('/presensi/izin')->with(['success' => 'Data Berhasil Disimpan']);
} else {
    return redirect('/presensi/izin')->with(['error' => 'Data Gagal Disimpan']);
}
}
}
