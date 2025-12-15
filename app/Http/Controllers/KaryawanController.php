<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Hash;

class KaryawanController extends Controller
{
public function index(Request $request)
{
    $query = Karyawan::query();
    $query->select('karyawan.*', 'departemen.nama_dept');
    $query->join('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept');
    $query->orderBy('nama_lengkap', 'asc');

    // Filter nama
    if ($request->filled('nama_karyawan')) {
        $query->where('nama_lengkap', 'like', '%' . $request->nama_karyawan . '%');
    }

    // Filter departemen (yang baru)
    if ($request->filled('filter_kode_dept')) {
        $query->where('karyawan.kode_dept', $request->filter_kode_dept);
    }

    $password = Hash::make('12345');
    $karyawan = $query->paginate(2)->appends($request->all());
    $departemen = DB::table('departemen')->get();

    return view('karyawan.index', compact('karyawan', 'departemen'));
}


    public function store(Request $request)
    {
        try {
            $password = Hash::make('12345'); // <-- tambahkan ini

            $data = [
                'nik' => $request->nik,
                'nama_lengkap' => $request->nama_lengkap,
                'jabatan' => $request->jabatan,
                'no_hp' => $request->no_hp,
                'kode_dept' => $request->kode_dept,
                'password' => $password
            ];

            $simpan = DB::table('karyawan')->insert($data);

            if ($simpan) {
                return redirect()->back()->with(['success' => 'Data Berhasil Disimpan']);
            } else {
                return redirect()->back()->with(['error' => 'Gagal menyimpan data']);
            }
        } catch (\Exception $e) {
            return redirect()->back()->with(['error' => 'Terjadi kesalahan: ' . $e->getMessage()]);
        }
    }
    public function edit($nik)
    {
        $departemen = DB::table('departemen')->get();
        $karyawan = DB::table('karyawan')->where('nik', $nik)->first();

        return view('karyawan.edit', compact('karyawan', 'departemen'));
    }
    
    public function update(Request $request, $nik)
    {
        $request->validate([
            'nama_lengkap' => 'required',
            'jabatan' => 'required',
            'kode_dept' => 'required'
        ]);

        Karyawan::where('nik', $nik)->update([
            'nama_lengkap' => $request->nama_lengkap,
            'jabatan'      => $request->jabatan,
            'kode_dept'    => $request->kode_dept
        ]);

        return redirect('/karyawan')->with('success', 'Data karyawan berhasil diupdate');
    }


    }
