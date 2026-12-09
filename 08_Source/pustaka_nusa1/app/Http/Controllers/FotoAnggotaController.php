<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoAnggotaController extends Controller
{
    public function show(Request $request, Anggota $anggota)
    {
        $user = $request->user();

        abort_unless($anggota->foto_kartu, 404);

        abort_unless(
            $user->adalah('ADMIN', 'KEPALA')
            || (
                $anggota->id_user !== null
                && (int) $anggota->id_user === (int) $user->id
            ),
            403
        );

        abort_unless(
            Storage::disk('local')->exists($anggota->foto_kartu),
            404
        );

        return response()->file(
            Storage::disk('local')->path($anggota->foto_kartu),
            [
                'Cache-Control' => 'private, max-age=3600',
            ]
        );
    }
}