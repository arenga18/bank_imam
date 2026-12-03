<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Layanan pemantauan Multi-BSI (Opsi B: 1 BSU terikat ke 1 BSI Induk via cms_users.bsi_id)
 * serta utilitas salin daftar harga acuan antar-BSI.
 */
class PantauBsiService
{
    public function idPrivBsi()
    {
        static $id = null;
        if ($id === null) {
            $id = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');
        }
        return $id;
    }

    public function adalahAkunBsi($id)
    {
        $id = (int) $id;
        return $id > 0 && $this->idPrivBsi() > 0
            && DB::table('cms_users')
                ->where('id', $id)
                ->where('id_cms_privileges', $this->idPrivBsi())
                ->exists();
    }

    /**
     * Agregasi data halaman Pantau BSI untuk Super Admin.
     *
     * @return array [bsi => [...], bsu => [...], ringkas => [...], hargaTanpaBsi => int]
     */
    public function pantau()
    {
        $privBsi = $this->idPrivBsi();

        $kelQuery = DB::table('kelurahans');
        if (Schema::hasColumn('kelurahans', 'deleted_at')) {
            $kelQuery->whereNull('deleted_at');
        }
        $kelurahan = $kelQuery->orderBy('nama_kelurahan')->get(['id', 'nama_kelurahan'])->keyBy('id');

        $bsiRows = $privBsi > 0
            ? DB::table('cms_users')
                ->where('id_cms_privileges', $privBsi)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'status', 'no_whatsapp'])
            : collect();
        $bsiById = $bsiRows->keyBy('id');

        $bsuRows = DB::table('cms_users')
            ->where('id_cms_privileges', 4)
            ->orderBy('name')
            ->get(['id', 'name', 'status', 'kelurahan_id', 'bsi_id']);

        // Sumber harga aktual yang terhubung pada tiap BSU (dari sampah.bsi_harga_id -> bsi_harga.bsi_id).
        $sumberPerBsu = [];
        $bsuPakaiPerBsi = [];
        $pakaiRows = DB::table('sampah as s')
            ->join('bsi_harga as b', 'b.id', '=', 's.bsi_harga_id')
            ->groupBy('s.admin_id', 'b.bsi_id')
            ->select('s.admin_id', 'b.bsi_id', DB::raw('COUNT(*) as n'))
            ->get();

        foreach ($pakaiRows as $p) {
            $pemilikId = $p->bsi_id === null ? null : (int) $p->bsi_id;
            $sumberPerBsu[(int) $p->admin_id][] = [
                'bsi_id' => $pemilikId,
                'n' => (int) $p->n,
            ];
            if ($pemilikId !== null) {
                $bsuPakaiPerBsi[$pemilikId][(int) $p->admin_id] = true;
            }
        }

        // Statistik harga acuan per BSI.
        $hargaStatRows = DB::table('bsi_harga')
            ->groupBy('bsi_id')
            ->select(
                'bsi_id',
                DB::raw('COUNT(*) as jml'),
                DB::raw('SUM(is_active) as aktif'),
                DB::raw('MAX(updated_at) as terakhir')
            )
            ->get();

        $hargaStat = [];
        $hargaTanpaBsi = 0;
        foreach ($hargaStatRows as $h) {
            if ($h->bsi_id === null) {
                $hargaTanpaBsi = (int) $h->jml;
            } else {
                $hargaStat[(int) $h->bsi_id] = $h;
            }
        }

        // Klasifikasi tiap BSU.
        $bsu = [];
        $jmlBsuPerBsi = [];
        $ringkas = [
            'bsi_total' => count($bsiRows),
            'bsi_aktif' => 0,
            'bsu' => count($bsuRows),
            'ok' => 0,
            'tanpa_bsi' => 0,
            'bsi_nonaktif' => 0,
            'tanpa_kelurahan' => 0,
            'sumber_beda' => 0,
        ];

        foreach ($bsuRows as $u) {
            $bsi = ($u->bsi_id && isset($bsiById[$u->bsi_id])) ? $bsiById[$u->bsi_id] : null;
            $kel = ($u->kelurahan_id && isset($kelurahan[$u->kelurahan_id])) ? $kelurahan[$u->kelurahan_id] : null;

            $harapan = $bsi ? (int) $bsi->id : null;
            $daftarSumber = [];
            $beda = false;
            foreach (($sumberPerBsu[(int) $u->id] ?? []) as $s) {
                if ($s['bsi_id'] === null) {
                    $namaSumber = 'Tanpa BSI (data lama)';
                } elseif (isset($bsiById[$s['bsi_id']])) {
                    $namaSumber = $bsiById[$s['bsi_id']]->name;
                } else {
                    $namaSumber = 'BSI #' . $s['bsi_id'] . ' (tidak ditemukan)';
                }
                $daftarSumber[] = [
                    'bsi_id' => $s['bsi_id'],
                    'nama' => $namaSumber,
                    'n' => $s['n'],
                ];
                if ($s['bsi_id'] !== $harapan) {
                    $beda = true;
                }
            }

            if (!$bsi) {
                $kondisi = 'tanpa_bsi';
            } elseif ($bsi->status === 'Inactive') {
                $kondisi = 'bsi_nonaktif';
            } elseif ($beda) {
                $kondisi = 'sumber_beda';
            } elseif (!$kel) {
                $kondisi = 'tanpa_kelurahan';
            } else {
                $kondisi = 'ok';
            }

            $ringkas[$kondisi]++;
            if ($bsi) {
                $jmlBsuPerBsi[(int) $bsi->id] = ($jmlBsuPerBsi[(int) $bsi->id] ?? 0) + 1;
            }

            $bsu[] = (object) [
                'id' => (int) $u->id,
                'name' => $u->name,
                'aktif' => $u->status !== 'Inactive',
                'kelurahan_id' => $u->kelurahan_id ? (int) $u->kelurahan_id : null,
                'kelurahan' => $kel ? $kel->nama_kelurahan : null,
                'bsi_id' => $bsi ? (int) $bsi->id : null,
                'bsi_nama' => $bsi ? $bsi->name : null,
                'bsi_aktif' => $bsi ? $bsi->status !== 'Inactive' : null,
                'sumber' => $daftarSumber,
                'kondisi' => $kondisi,
            ];
        }

        // Susun ringkasan per akun BSI.
        $bsi = [];
        foreach ($bsiRows as $b) {
            $aktif = $b->status !== 'Inactive';
            if ($aktif) {
                $ringkas['bsi_aktif']++;
            }
            $h = $hargaStat[(int) $b->id] ?? null;
            $bsi[] = (object) [
                'id' => (int) $b->id,
                'name' => $b->name,
                'email' => $b->email,
                'aktif' => $aktif,
                'wa' => $b->no_whatsapp,
                'jml_bsu' => (int) ($jmlBsuPerBsi[(int) $b->id] ?? 0),
                'jml_bsu_pakai' => isset($bsuPakaiPerBsi[(int) $b->id]) ? count($bsuPakaiPerBsi[(int) $b->id]) : 0,
                'jml_harga' => $h ? (int) $h->jml : 0,
                'jml_harga_aktif' => $h ? (int) $h->aktif : 0,
                'harga_terakhir' => $h ? $h->terakhir : null,
            ];
        }

        return [
            'bsi' => $bsi,
            'bsu' => $bsu,
            'ringkas' => $ringkas,
            'hargaTanpaBsi' => $hargaTanpaBsi,
        ];
    }

    /**
     * Menyalin daftar harga acuan (jenis, kategori, deskripsi, foto, harga, poin, status) dari satu BSI ke BSI lain.
     * Jenis yang namanya sudah ada di BSI tujuan (case-insensitive) dilewati.
     *
     * @return array [disalin, dilewati]
     */
    public function salinHarga($dariBsiId, $keBsiId, $oleh = null)
    {
        $dariBsiId = (int) $dariBsiId;
        $keBsiId = (int) $keBsiId;

        if (!$this->adalahAkunBsi($dariBsiId)) {
            throw new InvalidArgumentException('BSI sumber tidak ditemukan.');
        }
        if (!$this->adalahAkunBsi($keBsiId)) {
            throw new InvalidArgumentException('BSI tujuan tidak ditemukan.');
        }
        if ($dariBsiId === $keBsiId) {
            throw new InvalidArgumentException('BSI sumber dan BSI tujuan tidak boleh sama.');
        }

        $hargaSvc = app(HargaService::class);

        return DB::transaction(function () use ($dariBsiId, $keBsiId, $oleh, $hargaSvc) {
            $sudah = [];
            foreach (DB::table('bsi_harga')->where('bsi_id', $keBsiId)->pluck('nama') as $n) {
                $sudah[KatalogHargaService::kunci($n)] = true;
            }

            $sumber = DB::table('bsi_harga')->where('bsi_id', $dariBsiId)->orderBy('id')->get();
            if ($sumber->isEmpty()) {
                throw new InvalidArgumentException('BSI sumber belum memiliki daftar harga acuan.');
            }

            $hasil = ['disalin' => 0, 'dilewati' => 0];
            foreach ($sumber as $r) {
                $k = KatalogHargaService::kunci($r->nama);
                if (isset($sudah[$k])) {
                    $hasil['dilewati']++;
                    continue;
                }
                $id = DB::table('bsi_harga')->insertGetId([
                    'bsi_id' => $keBsiId,
                    'nama' => $r->nama,
                    'kategori' => $r->kategori,
                    'deskripsi' => $r->deskripsi,
                    'image' => $r->image,
                    'satuan' => $r->satuan ?: 'kg',
                    'harga' => (int) $r->harga,
                    'poin_per_kg' => (int) $r->poin_per_kg,
                    'is_active' => (int) $r->is_active,
                    'updated_by' => $oleh,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $hargaSvc->catatHargaAwalBsi($id, (int) $r->harga, $oleh);
                $sudah[$k] = true;
                $hasil['disalin']++;
            }

            return $hasil;
        });
    }
}

